<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\HeartMessage;
use App\Models\IssuedCode;
use App\Services\EnvironmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DevicePortalController extends Controller
{
    /**
     * Match a logged-in User with a physical ESP32 machine using its unique 6-character code.
     */
    public function claimDevice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string', 'size:6', 'alpha_num'],
            'box_name' => ['nullable', 'string', 'max:80'],
        ], [
            'pairing_code.size' => 'รหัสเครื่องต้องเป็นตัวอักษรภาษาอังกฤษตัวใหญ่และตัวเลข 6 หลัก',
            'pairing_code.alpha_num' => 'รหัสเครื่องต้องเป็นตัวอักษรภาษาอังกฤษและตัวเลขเท่านั้น',
        ]);

        $user = $request->user();
        $code = strtoupper(trim($validated['pairing_code']));

        if ($existingOwned = $user->box()) {
            return redirect()->route('dashboard')->withErrors([
                'device' => "บัญชีนี้จับคู่กับ Box {$existingOwned->box_code} อยู่แล้ว กรุณายกเลิกเครื่องเดิมก่อน",
            ]);
        }

        $target = Device::query()
            ->where('pairing_code', $code)
            ->where('is_virtual', false)
            ->whereNull('user_id')
            ->first();

        if (! $target) {
            return redirect()->route('dashboard')->withErrors([
                'device' => "ไม่พบรหัสเครื่อง {$code} หรือรหัสนี้ถูกใช้จับคู่ไปแล้ว (กรุณาให้เครื่องต่ออินเทอร์เน็ตแล้วดูรหัส 6 หลักบนหน้าจอ)",
            ]);
        }

        $customName = trim((string) ($validated['box_name'] ?? ''));
        $boxCode = Device::generateUniqueCode(6, 'box_pair', $target->device_uid, $user->id);

        DB::transaction(function () use ($target, $user, $customName, $boxCode, $code): void {
            IssuedCode::query()
                ->where('code', $code)
                ->update([
                    'user_id' => $user->id,
                    'used_at' => now(),
                ]);

            $target->update([
                'user_id' => $user->id,
                'name' => $customName !== '' ? $customName : "Box ของ {$user->name}",
                'pairing_code' => null,
                'box_code' => $boxCode,
                'paired_device_id' => null,
            ]);
        });

        return redirect()
            ->route('dashboard')
            ->with('status_message', "เชื่อมต่อ User ↔ เครื่องสำเร็จ! รหัส Box ของคุณคือ {$boxCode}");
    }

    /**
     * Unmatch current User from their hardware device (clears token so ESP32 re-registers a new 6-char code).
     */
    public function unclaimDevice(Request $request): RedirectResponse
    {
        $user = $request->user();
        $myBox = $user->devices()->where('is_virtual', false)->firstOrFail();

        DB::transaction(function () use ($myBox): void {
            $partner = $myBox->pairedDevice;
            if ($partner) {
                $partner->update(['paired_device_id' => null]);
                if ($partner->is_virtual) {
                    $partner->delete();
                }
            }

            $myBox->update([
                'user_id' => null,
                'paired_device_id' => null,
                'pairing_code' => null,
                'box_code' => null,
                'api_token_hash' => null,
            ]);
        });

        return redirect()
            ->route('dashboard')
            ->with('status_message', 'ยกเลิกการจับคู่ User ↔ เครื่องแล้ว (เมื่อเครื่องต่อเน็ตจะขอรหัส 6 หลักใหม่ทันที)');
    }

    /**
     * Match this user's Box with another user's Box using their secret 6-character Box Code.
     */
    public function pairBox(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partner_box_code' => ['required', 'string', 'size:6', 'alpha_num'],
        ], [
            'partner_box_code.size' => 'รหัส Box คู่จับคู่ต้องมี 6 หลัก',
            'partner_box_code.alpha_num' => 'รหัส Box ต้องเป็นตัวอักษรภาษาอังกฤษและตัวเลขเท่านั้น',
        ]);

        $user = $request->user();
        $myBox = $user->box();
        if (! $myBox) {
            return redirect()->route('dashboard')->withErrors([
                'pair' => 'กรุณาจับคู่ User กับเครื่องก่อน จึงจะจับคู่ Box ↔ Box ได้',
            ]);
        }

        if ($myBox->paired_device_id !== null) {
            return redirect()->route('dashboard')->withErrors([
                'pair' => 'Box ของคุณจับคู่กับกล่องอื่นอยู่แล้ว กรุณายกเลิกคู่เดิมก่อน',
            ]);
        }

        $code = strtoupper(trim($validated['partner_box_code']));
        $partnerBox = Device::query()
            ->where('box_code', $code)
            ->where('is_virtual', false)
            ->whereNotNull('user_id')
            ->first();

        if (! $partnerBox) {
            return redirect()->route('dashboard')->withErrors([
                'pair' => "ไม่พบ Box รหัส {$code} ที่พร้อมจับคู่",
            ]);
        }

        if ($partnerBox->id === $myBox->id) {
            return redirect()->route('dashboard')->withErrors([
                'pair' => 'ไม่สามารถจับคู่ Box กับรหัสของตัวเองได้',
            ]);
        }

        if ($partnerBox->paired_device_id !== null) {
            return redirect()->route('dashboard')->withErrors([
                'pair' => "Box รหัส {$code} ถูกจับคู่กับกล่องอื่นอยู่แล้ว",
            ]);
        }

        DB::transaction(function () use ($myBox, $partnerBox): void {
            $myBox->update(['paired_device_id' => $partnerBox->id]);
            $partnerBox->update(['paired_device_id' => $myBox->id]);
        });

        $partnerOwner = $partnerBox->user?->name ?? 'Partner';

        return redirect()
            ->route('dashboard')
            ->with('status_message', "จับคู่ Box ↔ Box สำเร็จ: {$myBox->box_code} ↔ {$partnerBox->box_code} ({$partnerOwner})");
    }

    /**
     * Unpair Box <-> Box link cleanly.
     */
    public function unpairBox(Request $request): RedirectResponse
    {
        $user = $request->user();
        $myBox = $user->devices()->where('is_virtual', false)->firstOrFail();

        DB::transaction(function () use ($myBox): void {
            $partner = $myBox->pairedDevice;
            $myBox->update(['paired_device_id' => null]);
            if ($partner) {
                $partner->update(['paired_device_id' => null]);
                if ($partner->is_virtual) {
                    $partner->delete();
                }
            }
        });

        return redirect()
            ->route('dashboard')
            ->with('status_message', 'ยกเลิกการจับคู่ Box ↔ Box แล้ว');
    }

    /**
     * Update the affectionate nickname / Box name shown on the partner's running-dogs speech bubble.
     */
    public function renameBox(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'box_name' => ['required', 'string', 'max:40'],
        ], [
            'box_name.required' => 'กรุณากรอกชื่อเรียกหรือชื่อแทนตัวเอง',
            'box_name.max' => 'ชื่อควรสั้นกระชับไม่เกิน 40 ตัวอักษร เพื่อแสดงบนบอลลูนหัวหมาได้สวยพอดี',
        ]);

        $myBox = $request->user()->devices()->where('is_virtual', false)->firstOrFail();
        $cleanName = trim($validated['box_name']);
        $myBox->update(['name' => $cleanName]);

        return redirect()
            ->route('dashboard')
            ->with('status_message', "เปลี่ยนชื่อแทนตัวเองเป็น \"{$cleanName}\" แล้ว (เวลาคุณกดปุ่ม น้องหมาจะวิ่งไปบอกว่า \"{$cleanName} คิดถึง... ♥\")");
    }

    /**
     * Send a heart message from this user's Box to its paired partner Box via web portal.
     */
    public function sendFromBox(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:120'],
            'kind' => ['nullable', 'string', 'in:missing,power_missing'],
        ]);

        $myBox = $request->user()->box();
        if (! $myBox || ! $myBox->paired_device_id) {
            return redirect()->route('dashboard')->withErrors([
                'pair' => 'กรุณาจับคู่ Box ↔ Box ก่อนส่งข้อความ',
            ]);
        }

        $kind = $validated['kind'] ?? null;
        $rawText = trim((string) ($validated['message'] ?? ''));
        if (! $kind) {
            $kind = (str_contains($rawText, '♥♥♥') || str_contains($rawText, 'มากก'))
                ? HeartMessage::KIND_POWER_MISSING
                : HeartMessage::KIND_MISSING;
        }
        $defaultMsg = ($kind === HeartMessage::KIND_POWER_MISSING)
            ? "{$myBox->name} คิดถึงมากกก!! ♥♥♥"
            : "{$myBox->name} คิดถึงนะ ♥";

        $finalText = $rawText !== '' ? $rawText : $defaultMsg;

        HeartMessage::create([
            'event_id' => 'web-'.Str::uuid(),
            'sender_device_id' => $myBox->id,
            'recipient_device_id' => $myBox->paired_device_id,
            'message_text' => $finalText,
            'kind' => $kind,
            'status' => HeartMessage::STATUS_QUEUED,
        ]);

        $kindLabel = $kind === HeartMessage::KIND_POWER_MISSING ? '⚡ Power Missing' : '♥ Missing';

        return redirect()
            ->route('dashboard')
            ->with('status_message', "ส่ง {$kindLabel}: \"{$finalText}\" จาก {$myBox->name} ไปยัง {$myBox->pairedDevice->name} แล้ว ♥");
    }

    /**
     * Update physical device settings (Gold Alert, Language, Timezones, Screen Rotation) for 2-way sync.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ui_lang' => ['required', 'string', 'in:th,en'],
            'disp_rot' => ['required', 'integer', 'in:1,3'],
            'tz1_idx' => ['required', 'integer', 'between:0,11'],
            'tz2_idx' => ['required', 'integer', 'between:-1,11'],
            'gold_alert_enabled' => ['nullable', 'boolean'],
            'gold_alert_side' => ['required', 'integer', 'in:0,1'],
            'gold_alert_dir' => ['required', 'integer', 'in:0,1'],
            'gold_alert_base' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'gold_alert_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $physical = $request->user()->devices()->where('is_virtual', false)->firstOrFail();

        $nextSettings = [
            'ui_lang' => $validated['ui_lang'],
            'disp_rot' => (int) $validated['disp_rot'],
            'tz1_idx' => (int) $validated['tz1_idx'],
            'tz2_idx' => (int) $validated['tz2_idx'],
            'gold_alert_enabled' => (bool) $request->boolean('gold_alert_enabled', false),
            'gold_alert_side' => (int) $validated['gold_alert_side'],
            'gold_alert_dir' => (int) $validated['gold_alert_dir'],
            'gold_alert_base' => max(0, (int) ($validated['gold_alert_base'] ?? 0)),
            'gold_alert_pct' => round((float) ($validated['gold_alert_pct'] ?? 0.0), 2),
        ];

        $nextVersion = ((int) ($physical->settings_version ?? 0)) + 1;
        $physical->forceFill([
            'settings' => $nextSettings,
            'settings_version' => $nextVersion,
        ])->save();

        return redirect()
            ->route('dashboard')
            ->with('status_message', 'บันทึกการตั้งค่าแล้ว เครื่อง Missing Box จะซิงก์ค่าใหม่ให้อัตโนมัติภายในไม่กี่วินาที');
    }

    public function setupTestPair(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'device_uid' => ['required', 'string', 'max:64', 'alpha_dash'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = $request->user();

        if ($user->devices()->where('is_virtual', false)->exists()) {
            return redirect()->route('dashboard')->withErrors([
                'device' => 'คุณมีอุปกรณ์ทดสอบที่จับคู่ไว้แล้ว',
            ]);
        }

        [$plainToken, $tokenHash] = Device::issueToken();
        $boxCode = Device::generateUniqueCode();

        DB::transaction(function () use ($user, $validated, $tokenHash, $boxCode): void {
            $physical = Device::create([
                'user_id' => $user->id,
                'device_uid' => strtoupper($validated['device_uid']),
                'box_code' => $boxCode,
                'name' => $validated['device_name'] ?: 'Missing Box A (ESP32)',
                'is_virtual' => false,
                'api_token_hash' => $tokenHash,
            ]);

            $virtual = Device::create([
                'user_id' => $user->id,
                'device_uid' => 'VIRTUAL-B-'.$user->id.'-'.Str::upper(Str::random(4)),
                'name' => 'Virtual Box B',
                'is_virtual' => true,
                'paired_device_id' => $physical->id,
            ]);

            $physical->update(['paired_device_id' => $virtual->id]);
        });

        return redirect()
            ->route('dashboard')
            ->with('issued_token', $plainToken)
            ->with('status_message', 'สร้างคู่ทดสอบ Missing Box A ↔ Virtual Box B เรียบร้อยแล้ว');
    }

    public function rotateToken(Request $request): RedirectResponse
    {
        $physical = $request->user()->devices()->where('is_virtual', false)->firstOrFail();
        [$plainToken, $tokenHash] = Device::issueToken();

        $physical->update(['api_token_hash' => $tokenHash]);

        return redirect()
            ->route('dashboard')
            ->with('issued_token', $plainToken)
            ->with('status_message', 'ออก Device Token ใหม่เรียบร้อยแล้ว');
    }

    public function sendFromVirtual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $virtual = $user->devices()->where('is_virtual', true)->first();

        if (! $virtual || ! $virtual->paired_device_id) {
            return redirect()->route('dashboard')->withErrors([
                'device' => 'กรุณาสร้างคู่ทดสอบก่อนส่งข้อความ',
            ]);
        }

        HeartMessage::create([
            'event_id' => 'vbox-'.Str::uuid(),
            'sender_device_id' => $virtual->id,
            'recipient_device_id' => $virtual->paired_device_id,
            'message_text' => $validated['message'] ?: 'A little hug, from far away.',
            'status' => HeartMessage::STATUS_QUEUED,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status_message', 'ส่ง ♥ จาก Virtual Box B เข้าคิวไปยัง ESP32 แล้ว');
    }

    public function markReadOnVirtual(Request $request, HeartMessage $heartMessage): RedirectResponse
    {
        $userDeviceIds = $request->user()->devices()->pluck('id');
        if ($userDeviceIds->isEmpty()) {
            abort(404);
        }
        abort_unless($userDeviceIds->contains($heartMessage->recipient_device_id), 403);

        $heartMessage->update([
            'status' => HeartMessage::STATUS_READ,
            'delivered_at' => $heartMessage->delivered_at ?? now(),
            'read_at' => now(),
        ]);

        return redirect()->route('dashboard');
    }

    public function updateLocation(Request $request, EnvironmentService $environmentService): RedirectResponse
    {
        $validated = $request->validate([
            'location_name' => ['required', 'string', 'max:80'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $physical = $request->user()->devices()->where('is_virtual', false)->firstOrFail();

        $physical->forceFill([
            'location_name' => trim($validated['location_name']),
            'latitude' => round((float) $validated['latitude'], 6),
            'longitude' => round((float) $validated['longitude'], 6),
            'env_temperature_c' => null,
            'env_pm25' => null,
            'env_us_aqi' => null,
            'env_updated_at' => null,
        ])->save();

        $environmentService->getEnvironmentForDevice($physical, forceRefresh: true);

        return redirect()
            ->route('dashboard')
            ->with('status_message', 'อัปเดตพื้นที่เป็น '.$physical->location_name.' และดึงค่าฝุ่น/อุณหภูมิใหม่แล้ว');
    }
}
