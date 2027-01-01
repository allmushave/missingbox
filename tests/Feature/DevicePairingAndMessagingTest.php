<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\HeartMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevicePairingAndMessagingTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_api_requires_valid_bearer_token(): void
    {
        $this->getJson('/api/v1/device/poll')->assertUnauthorized();
        $this->getJson('/api/v1/device/poll', ['Authorization' => 'Bearer invalid-token'])
            ->assertUnauthorized();
    }

    public function test_user_can_create_test_pair_and_simulate_virtual_to_esp32_heart_flow(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/devices/setup-test-pair', [
            'device_uid' => 'MBX-B4A64AA73F94',
            'device_name' => 'Missing Box A',
        ]);

        $response->assertRedirect('/dashboard');
        $plainToken = session('issued_token');
        $this->assertNotEmpty($plainToken);

        $physical = Device::where('device_uid', 'MBX-B4A64AA73F94')->firstOrFail();
        $virtual = Device::where('is_virtual', true)->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($virtual->id, $physical->paired_device_id);
        $this->assertSame($physical->id, $virtual->paired_device_id);

        // Virtual Box B sends a heart message
        $this->actingAs($user)->post('/devices/virtual-send', [
            'message' => 'Thinking of you!',
        ])->assertRedirect('/dashboard');

        $msg = HeartMessage::firstOrFail();
        $this->assertSame(HeartMessage::STATUS_QUEUED, $msg->status);

        // ESP32 polls and receives the message (queued -> delivered)
        $headers = ['Authorization' => 'Bearer '.$plainToken];
        $this->getJson('/api/v1/device/poll', $headers)
            ->assertOk()
            ->assertJsonPath('paired', true)
            ->assertJsonPath('pending_message.event_id', $msg->event_id)
            ->assertJsonPath('pending_message.text', 'Thinking of you!')
            ->assertJsonPath('pending_message.status', 'delivered');

        // ESP32 acknowledges reading the message (delivered -> read)
        $this->postJson('/api/v1/device/ack', ['event_id' => $msg->event_id], $headers)
            ->assertOk()
            ->assertJsonPath('status', 'read');

        // Subsequent poll has no pending message
        $this->getJson('/api/v1/device/poll', $headers)
            ->assertOk()
            ->assertJsonPath('pending_message', null);
    }

    public function test_esp32_send_deduplicates_event_id_and_virtual_can_mark_read(): void
    {
        $user = User::factory()->create();
        [$plainToken, $tokenHash] = Device::issueToken();

        $physical = Device::create([
            'user_id' => $user->id,
            'device_uid' => 'MBX-TEST-01',
            'name' => 'Box A',
            'is_virtual' => false,
            'api_token_hash' => $tokenHash,
        ]);
        $virtual = Device::create([
            'user_id' => $user->id,
            'device_uid' => 'VIRTUAL-TEST-01',
            'name' => 'Virtual Box B',
            'is_virtual' => true,
            'paired_device_id' => $physical->id,
        ]);
        $physical->update(['paired_device_id' => $virtual->id]);

        $headers = ['Authorization' => 'Bearer '.$plainToken];

        $this->postJson('/api/v1/device/send', [
            'event_id' => 'evt-mx-001',
            'message' => 'Pressed MX!',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('deduplicated', false);

        // Duplicate send with same event_id must not create a second record
        $this->postJson('/api/v1/device/send', [
            'event_id' => 'evt-mx-001',
            'message' => 'Pressed MX!',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('deduplicated', true);

        $this->assertSame(1, HeartMessage::count());
        $msg = HeartMessage::firstOrFail();

        // Another user cannot mark it read
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->post('/devices/messages/'.$msg->id.'/read')
            ->assertStatus(404);

        // Owner marks it read on Virtual Box B
        $this->actingAs($user)
            ->post('/devices/messages/'.$msg->id.'/read')
            ->assertRedirect('/dashboard');

        $this->assertSame(HeartMessage::STATUS_READ, $msg->fresh()->status);
    }

    public function test_seeder_creates_two_mockup_users_and_two_stage_user_device_then_box_to_box_matching(): void
    {
        $this->seed();

        $user1 = User::where('email', 'user1@hotmail.com')->firstOrFail();
        $user2 = User::where('email', 'user2@hotmail.com')->firstOrFail();

        $this->post('/login', ['email' => 'user1@hotmail.com', 'password' => '1234567'])
            ->assertRedirect('/dashboard');
        $this->post('/logout');

        $this->post('/login', ['email' => 'user2@hotmail.com', 'password' => '1234567'])
            ->assertRedirect('/dashboard');
        $this->post('/logout');

        // Step A: Online ESP32 #1 calls server /register -> receives unique 6-char uppercase+digit code & token
        $reg1 = $this->postJson('/api/v1/device/register', [
            'device_uid' => 'MBX-B4A64AA73F94',
        ])->assertCreated();

        $code1 = $reg1->json('pairing_code');
        $token1 = $reg1->json('device_token');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $code1);
        $this->assertNotEmpty($token1);

        // ESP32 #2 registers -> receives a DIFFERENT unique 6-char code
        $reg2 = $this->postJson('/api/v1/device/register', [
            'device_uid' => 'MBX-48AFF370E51C',
        ])->assertCreated();

        $code2 = $reg2->json('pairing_code');
        $token2 = $reg2->json('device_token');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $code2);
        $this->assertNotSame($code1, $code2);

        // Tapping Red Sync icon on ESP32 calls /api/v1/device/request-code -> returns 6-char code & sync_status=red
        $this->postJson('/api/v1/device/request-code', [], ['Authorization' => 'Bearer '.$token1])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('claimed', false)
            ->assertJsonPath('sync_status', 'red')
            ->assertJsonPath('pairing_code', $code1);

        // Web dashboard must NOT expose hardware UIDs or legacy MBX-TEST-01 before claiming
        $this->actingAs($user1)->get('/dashboard')
            ->assertOk()
            ->assertSee('ยังไม่ซิงก์เครื่อง')
            ->assertDontSee('MBX-B4A64AA73F94')
            ->assertDontSee('MBX-48AFF370E51C')
            ->assertDontSee('MBX-TEST-01')
            ->assertDontSee($code2);

        // Unclaimed device cannot send heart messages yet
        $this->postJson('/api/v1/device/send', [
            'event_id' => 'unclaimed-001',
        ], ['Authorization' => 'Bearer '.$token1])->assertStatus(422);

        // Stage 1: User 1 logs in and enters 6-char code1 -> becomes User 1's Box
        $this->actingAs($user1)->post('/devices/claim', [
            'pairing_code' => $code1,
            'box_name' => 'Box 1',
        ])->assertRedirect('/dashboard');

        // Claiming clears single-use pairing_code and generates a unique 6-char box_code
        $box1 = $user1->fresh()->box();
        $this->assertNotNull($box1);
        $this->assertNull($box1->pairing_code);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $box1->box_code);

        // Reusing code1 must fail
        $this->actingAs($user2)->from('/dashboard')->post('/devices/claim', [
            'pairing_code' => $code1,
        ])->assertSessionHasErrors('device');

        // Already-claimed hardware cannot re-register over API
        $this->postJson('/api/v1/device/register', [
            'device_uid' => 'MBX-B4A64AA73F94',
        ])->assertStatus(409);

        // User 2 claims hardware #2 using code2 -> becomes User 2's Box
        $this->actingAs($user2)->post('/devices/claim', [
            'pairing_code' => $code2,
            'box_name' => 'Box 2',
        ])->assertRedirect('/dashboard');
        $this->actingAs($user2)->get('/dashboard')->assertOk();

        $box2 = $user2->fresh()->box();
        $this->assertNotNull($box2);
        $this->assertNotSame($box1->box_code, $box2->box_code);

        // Stage 2: Box <-> Box matching via partner's 6-char Box Code (never showing partner list on web)
        $this->actingAs($user1)->get('/dashboard')
            ->assertOk()
            ->assertSee($box1->box_code)
            ->assertDontSee($box2->box_code);

        $this->actingAs($user1)->post('/devices/pair-box', [
            'partner_box_code' => $box2->box_code,
        ])->assertRedirect('/dashboard');

        $this->assertSame($box2->id, $box1->fresh()->paired_device_id);
        $this->assertSame($box1->id, $box2->fresh()->paired_device_id);

        // End-to-end messaging between real Box 1 and real Box 2
        $h1 = ['Authorization' => 'Bearer '.$token1];
        $h2 = ['Authorization' => 'Bearer '.$token2];

        $this->postJson('/api/v1/device/send', [
            'event_id' => 'box1-to-box2-001',
            'message' => 'Miss you from User 1!',
        ], $h1)->assertCreated();

        $this->getJson('/api/v1/device/poll', $h2)
            ->assertOk()
            ->assertJsonPath('claimed', true)
            ->assertJsonPath('paired', true)
            ->assertJsonPath('partner_name', 'Box 1')
            ->assertJsonPath('partner_owner', 'User 1')
            ->assertJsonPath('partner_box_code', $box1->box_code)
            ->assertJsonPath('pending_message.event_id', 'box1-to-box2-001')
            ->assertJsonPath('pending_message.from', 'Box 1')
            ->assertJsonPath('pending_message.status', 'delivered');

        $this->postJson('/api/v1/device/ack', ['event_id' => 'box1-to-box2-001'], $h2)
            ->assertOk()
            ->assertJsonPath('status', 'read');

        // Unclaiming Box 1 unpairs Box 2 and clears token so Box 1 can register fresh 6-char code
        $this->actingAs($user1)->post('/devices/unclaim')->assertRedirect('/dashboard');
        $this->assertNull($user1->fresh()->box());
        $this->assertNull($box2->fresh()->paired_device_id);
        $this->getJson('/api/v1/device/poll', $h1)->assertUnauthorized();

        $reg1New = $this->postJson('/api/v1/device/register', [
            'device_uid' => 'MBX-B4A64AA73F94',
        ])->assertOk();
        $this->assertNotSame($code1, $reg1New->json('pairing_code'));
        $this->assertDatabaseHas('issued_codes', ['code' => $code1]);
        $this->assertDatabaseHas('issued_codes', ['code' => $box1->box_code]);
        $this->assertDatabaseHas('issued_codes', ['code' => $reg1New->json('pairing_code')]);
    }

    public function test_missing_and_power_missing_kinds_ack_timestamps_and_history_counts(): void
    {
        $u1 = User::factory()->create(['name' => 'สามี']);
        $u2 = User::factory()->create(['name' => 'ภรรยา']);
        [$tok1, $hash1] = Device::issueToken();
        [$tok2, $hash2] = Device::issueToken();

        $box1 = Device::create([
            'user_id' => $u1->id,
            'device_uid' => 'MBX-BOX-01',
            'box_code' => 'AA11BB',
            'name' => 'เค้า',
            'is_virtual' => false,
            'api_token_hash' => $hash1,
        ]);
        $box2 = Device::create([
            'user_id' => $u2->id,
            'device_uid' => 'MBX-BOX-02',
            'box_code' => 'CC22DD',
            'name' => 'ที่รัก',
            'is_virtual' => false,
            'api_token_hash' => $hash2,
            'paired_device_id' => $box1->id,
        ]);
        $box1->update(['paired_device_id' => $box2->id]);

        $h1 = ['Authorization' => 'Bearer '.$tok1];
        $h2 = ['Authorization' => 'Bearer '.$tok2];

        // 1-press Missing
        $this->postJson('/api/v1/device/send', [
            'event_id' => 'evt-miss-1',
            'kind' => 'missing',
            'message' => 'เค้า คิดถึงนะ ♥',
        ], $h1)
            ->assertCreated()
            ->assertJsonPath('kind', 'missing');

        $this->getJson('/api/v1/device/poll', $h2)
            ->assertOk()
            ->assertJsonPath('pending_message.event_id', 'evt-miss-1')
            ->assertJsonPath('pending_message.kind', 'missing')
            ->assertJsonPath('pending_message.status', 'delivered');

        $this->postJson('/api/v1/device/ack', ['event_id' => 'evt-miss-1'], $h2)
            ->assertOk()
            ->assertJsonPath('status', 'read');

        // Sender sees latest_read_ack on next poll
        $this->getJson('/api/v1/device/poll', $h1)
            ->assertOk()
            ->assertJsonPath('latest_read_ack.event_id', 'evt-miss-1')
            ->assertJsonPath('latest_read_ack.by', 'ที่รัก');

        // 2-press double click Power Missing
        $this->postJson('/api/v1/device/send', [
            'event_id' => 'evt-pwr-2',
            'kind' => 'power_missing',
            'message' => 'เค้า คิดถึงมากกก!! ♥♥♥',
        ], $h1)
            ->assertCreated()
            ->assertJsonPath('kind', 'power_missing');

        $this->getJson('/api/v1/device/poll', $h2)
            ->assertOk()
            ->assertJsonPath('pending_message.event_id', 'evt-pwr-2')
            ->assertJsonPath('pending_message.kind', 'power_missing');

        // Dashboard state returns full timestamps, kinds, and counts
        $stateRes = $this->actingAs($u1)->getJson('/dashboard/state')->assertOk();
        $stateRes->assertJsonPath('today_count', 2)
            ->assertJsonPath('total_count', 2)
            ->assertJsonPath('messages.0.event_id', 'evt-pwr-2')
            ->assertJsonPath('messages.0.kind', 'power_missing')
            ->assertJsonPath('messages.1.event_id', 'evt-miss-1')
            ->assertJsonPath('messages.1.kind', 'missing');
        $this->assertNotEmpty($stateRes->json('messages.1.created_at'));
        $this->assertNotEmpty($stateRes->json('messages.1.read_at'));
    }

    public function test_two_way_device_settings_sync_between_web_and_esp32(): void
    {
        $user = User::factory()->create();
        [$tok, $hash] = Device::issueToken();
        $box = Device::create([
            'user_id' => $user->id,
            'device_uid' => 'MBX-SET-01',
            'box_code' => 'SET999',
            'name' => 'Box Settings',
            'is_virtual' => false,
            'api_token_hash' => $hash,
        ]);

        // 1. Web updates gold alert + language + timezone + rotation -> increments settings_version
        $this->actingAs($user)->post('/devices/settings', [
            'ui_lang' => 'en',
            'disp_rot' => 3,
            'tz1_idx' => 0,
            'tz2_idx' => 1,
            'gold_alert_enabled' => '1',
            'gold_alert_side' => 1,
            'gold_alert_dir' => 0,
            'gold_alert_base' => 56000,
            'gold_alert_pct' => 1.5,
        ])->assertRedirect('/dashboard');

        $headers = ['Authorization' => 'Bearer '.$tok];
        $this->getJson('/api/v1/device/poll', $headers)
            ->assertOk()
            ->assertJsonPath('settings_version', 1)
            ->assertJsonPath('settings.ui_lang', 'en')
            ->assertJsonPath('settings.disp_rot', 3)
            ->assertJsonPath('settings.tz2_idx', 1)
            ->assertJsonPath('settings.gold_alert_enabled', true)
            ->assertJsonPath('settings.gold_alert_side', 1)
            ->assertJsonPath('settings.gold_alert_base', 56000);

        // 2. ESP32 pushes settings back -> increments settings_version to 2 & reflects in /dashboard/state
        $this->postJson('/api/v1/device/settings', [
            'ui_lang' => 'th',
            'disp_rot' => 1,
            'tz1_idx' => 0,
            'tz2_idx' => -1,
            'gold_alert_enabled' => true,
            'gold_alert_side' => 0,
            'gold_alert_dir' => 1,
            'gold_alert_base' => 54000,
            'gold_alert_pct' => 2.0,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('settings_version', 2)
            ->assertJsonPath('settings.ui_lang', 'th')
            ->assertJsonPath('settings.gold_alert_dir', 1)
            ->assertJsonPath('settings.gold_alert_base', 54000);

        $this->actingAs($user)->getJson('/dashboard/state')
            ->assertOk()
            ->assertJsonPath('settings_version', 2)
            ->assertJsonPath('settings.ui_lang', 'th')
            ->assertJsonPath('settings.gold_alert_base', 54000);
    }

    public function test_device_can_unsync_itself_via_api_and_re_register_fresh_code(): void
    {
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();
        [$tok1, $hash1] = Device::issueToken();
        [$tok2, $hash2] = Device::issueToken();

        $box1 = Device::create([
            'user_id' => $u1->id,
            'device_uid' => 'MBX-SELF-UNSYNC-1',
            'box_code' => 'UNS111',
            'name' => 'Box 1',
            'is_virtual' => false,
            'api_token_hash' => $hash1,
        ]);
        $box2 = Device::create([
            'user_id' => $u2->id,
            'device_uid' => 'MBX-SELF-UNSYNC-2',
            'box_code' => 'UNS222',
            'name' => 'Box 2',
            'is_virtual' => false,
            'api_token_hash' => $hash2,
            'paired_device_id' => $box1->id,
        ]);
        $box1->update(['paired_device_id' => $box2->id]);

        $h1 = ['Authorization' => 'Bearer '.$tok1];
        $this->postJson('/api/v1/device/unclaim', [], $h1)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('claimed', false)
            ->assertJsonPath('sync_status', 'red');

        $box1->refresh();
        $box2->refresh();
        $this->assertNull($box1->user_id);
        $this->assertNull($box1->box_code);
        $this->assertNull($box1->paired_device_id);
        $this->assertNull($box2->paired_device_id);

        // Old token is invalidated
        $this->getJson('/api/v1/device/poll', $h1)->assertUnauthorized();

        // Device can immediately register for a brand-new unique 6-char pairing code
        $reg = $this->postJson('/api/v1/device/register', [
            'device_uid' => 'MBX-SELF-UNSYNC-1',
        ])->assertOk();
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $reg->json('pairing_code'));
    }

    public function test_dashboard_prefills_pairing_code_from_pair_query_parameter(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard?pair=4qe9h3')
            ->assertOk()
            ->assertSee('4QE9H3')
            ->assertSee('open-qr-scan-btn');
    }

    public function test_ota_firmware_metadata_in_poll_and_binary_download(): void
    {
        [$tok, $hash] = Device::issueToken();
        $dev = Device::create([
            'device_uid' => 'MBX-OTA-TEST',
            'name' => 'OTA Box',
            'is_virtual' => false,
            'api_token_hash' => $hash,
        ]);

        $fwDir = storage_path('app/firmware');
        $manifestPath = $fwDir.'/latest.json';
        $activeOverridePath = $fwDir.'/active_version.txt';
        $binPath = $fwDir.'/test_ota_dummy.bin';
        $hadManifest = is_file($manifestPath);
        $prevManifest = $hadManifest ? file_get_contents($manifestPath) : null;
        $hadOverride = is_file($activeOverridePath);
        $prevOverride = $hadOverride ? file_get_contents($activeOverridePath) : null;

        try {
            if ($hadManifest) {
                unlink($manifestPath);
            }
            if ($hadOverride) {
                unlink($activeOverridePath);
            }
            if (! is_dir($fwDir)) {
                mkdir($fwDir, 0775, true);
            }

            // 1. Pausing OTA returns null in poll
            file_put_contents($activeOverridePath, '__PAUSED__');
            $headers = ['Authorization' => 'Bearer '.$tok];
            $this->getJson('/api/v1/device/poll?fw=3.6.0', $headers)
                ->assertOk()
                ->assertJsonPath('firmware', null);
            $this->assertSame('3.6.0', $dev->fresh()->firmware_version);

            // 2. Git-tracked active release appears when unpaused, and ?fw=3.7.0 records update log
            unlink($activeOverridePath);
            $expectedActive = app(\App\Services\FirmwareReleaseService::class)->activeRelease()['version'];
            $this->getJson('/api/v1/device/poll?fw=3.7.0', $headers)
                ->assertOk()
                ->assertJsonPath('firmware.version', $expectedActive);
            $this->assertDatabaseHas('firmware_update_logs', [
                'device_id' => $dev->id,
                'from_version' => '3.6.0',
                'to_version' => '3.7.0',
                'event' => 'reported_update',
            ]);

            // 3. Binary download streams & creates download log
            $dl = $this->get('/api/v1/firmware/download?version=3.7.0&uid=MBX-OTA-TEST');
            $dl->assertOk();
            $this->assertSame('3.7.0', $dl->headers->get('X-Firmware-Version'));
            $this->assertDatabaseHas('firmware_update_logs', [
                'device_id' => $dev->id,
                'to_version' => '3.7.0',
                'event' => 'download',
            ]);

            // 4. Legacy hot-drop manifest override still works
            $payload = str_repeat("ESP32_FIRMWARE_TEST_", 8);
            file_put_contents($binPath, $payload);
            file_put_contents($manifestPath, json_encode([
                'version' => '9.9.9',
                'file' => 'test_ota_dummy.bin',
                'notes' => 'Test OTA build',
            ]));

            $this->getJson('/api/v1/device/poll', $headers)
                ->assertOk()
                ->assertJsonPath('firmware.version', '9.9.9')
                ->assertJsonPath('firmware.size', strlen($payload))
                ->assertJsonPath('firmware.notes', 'Test OTA build');
        } finally {
            if (is_file($binPath)) {
                unlink($binPath);
            }
            if ($hadManifest && $prevManifest !== null) {
                file_put_contents($manifestPath, $prevManifest);
            } elseif (is_file($manifestPath)) {
                unlink($manifestPath);
            }
            if ($hadOverride && $prevOverride !== null) {
                file_put_contents($activeOverridePath, $prevOverride);
            } elseif (is_file($activeOverridePath)) {
                unlink($activeOverridePath);
            }
        }
    }

    public function test_admin_firmware_page_shows_versions_and_blocks_non_admin(): void
    {
        // Even user ID=1 or user1@hotmail.com is NOT admin by default until explicitly granted via Artisan
        $admin = \App\Models\User::factory()->create([
            'email' => 'user1@hotmail.com',
        ]);
        $other = \App\Models\User::factory()->create([
            'email' => 'guest@example.com',
        ]);

        $activeOverridePath = storage_path('app/firmware/active_version.txt');
        $hadOverride = is_file($activeOverridePath);
        $prevOverride = $hadOverride ? file_get_contents($activeOverridePath) : null;

        try {
            $this->actingAs($admin)
                ->get('/admin/firmware')
                ->assertForbidden();

            $this->actingAs($other)
                ->get('/admin/firmware')
                ->assertForbidden();

            $this->artisan('user:make-admin', ['email' => 'user1@hotmail.com'])
                ->assertExitCode(0);
            $this->assertTrue($admin->fresh()->isAdmin());

            $this->actingAs($admin->fresh())
                ->get('/admin/firmware')
                ->assertOk()
                ->assertSee('v3.7.0')
                ->assertSee('มะเหนือ&มินนี่')
                ->assertSee('v3.6.0');

            // Admin can pause and re-activate 3.7.0
            $this->actingAs($admin->fresh())
                ->post('/admin/firmware/activate', ['version' => ''])
                ->assertRedirect();
            $this->assertSame('__PAUSED__', trim((string) file_get_contents($activeOverridePath)));

            $this->actingAs($admin->fresh())
                ->post('/admin/firmware/activate', ['version' => '3.7.0'])
                ->assertRedirect();
            $this->assertSame('3.7.0', trim((string) file_get_contents($activeOverridePath)));

            $this->artisan('user:make-admin', ['email' => 'user1@hotmail.com', '--revoke' => true])
                ->assertExitCode(0);
            $this->assertFalse($admin->fresh()->isAdmin());

            $this->actingAs($admin->fresh())
                ->get('/admin/firmware')
                ->assertForbidden();
        } finally {
            if ($hadOverride && $prevOverride !== null) {
                file_put_contents($activeOverridePath, $prevOverride);
            } elseif (is_file($activeOverridePath)) {
                unlink($activeOverridePath);
            }
        }
    }

    public function test_latest_custom_web_message_takes_priority_over_older_unread_preset_and_ack_clears_queue(): void
    {
        $userA = User::factory()->create(['name' => 'Natzup']);
        $userB = User::factory()->create(['name' => 'Manow']);

        [$tokA, $hashA] = Device::issueToken();
        [$tokB, $hashB] = Device::issueToken();

        $boxA = Device::create([
            'user_id' => $userA->id,
            'device_uid' => 'MBX-BOX-A',
            'box_code' => 'AAAAAA',
            'name' => 'Natzup',
            'is_virtual' => false,
            'api_token_hash' => $hashA,
        ]);

        $boxB = Device::create([
            'user_id' => $userB->id,
            'device_uid' => 'MBX-BOX-B',
            'box_code' => 'BBBBBB',
            'name' => 'Manow',
            'is_virtual' => false,
            'api_token_hash' => $hashB,
            'paired_device_id' => $boxA->id,
        ]);
        $boxA->update(['paired_device_id' => $boxB->id]);

        // 1. Older unread preset message still waiting while partner box was offline
        $olderMsg = HeartMessage::create([
            'event_id' => 'old-preset-1',
            'sender_device_id' => $boxA->id,
            'recipient_device_id' => $boxB->id,
            'message_text' => 'Natzup คิดถึงนะ ♥',
            'kind' => HeartMessage::KIND_MISSING,
            'status' => HeartMessage::STATUS_QUEUED,
        ]);

        // 2. User types a custom message on the web portal and clicks Send
        $this->actingAs($userA)
            ->post(route('devices.box-send'), [
                'message' => 'กลับบ้านกี่โมง เค้าคิดถึง',
                'kind' => HeartMessage::KIND_MISSING,
            ])
            ->assertRedirect(route('dashboard'));

        $newerMsg = HeartMessage::where('event_id', '!=', $olderMsg->event_id)->latest('id')->firstOrFail();
        $this->assertSame('กลับบ้านกี่โมง เค้าคิดถึง', $newerMsg->message_text);

        // 3. Partner box polls and receives the latest custom message instead of getting stuck on the old preset
        $headersB = ['Authorization' => 'Bearer '.$tokB];
        $this->getJson('/api/v1/device/poll', $headersB)
            ->assertOk()
            ->assertJsonPath('pending_message.event_id', $newerMsg->event_id)
            ->assertJsonPath('pending_message.text', 'กลับบ้านกี่โมง เค้าคิดถึง');

        // 4. Partner box acknowledges the latest message -> older unread messages are cleared too
        $this->postJson('/api/v1/device/ack', ['event_id' => $newerMsg->event_id], $headersB)
            ->assertOk()
            ->assertJsonPath('status', HeartMessage::STATUS_READ);

        $this->assertSame(HeartMessage::STATUS_READ, $olderMsg->fresh()->status);

        $this->getJson('/api/v1/device/poll', $headersB)
            ->assertOk()
            ->assertJsonPath('pending_message', null);
    }
}
