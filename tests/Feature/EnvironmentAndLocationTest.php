<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EnvironmentAndLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_poll_auto_detects_location_and_caches_open_meteo_data(): void
    {
        Cache::flush();

        Http::fake([
            'http://ip-api.com/*' => Http::response([
                'status' => 'success',
                'city' => 'Bangkok',
                'lat' => 13.7563,
                'lon' => 100.5018,
            ]),
            'https://api.open-meteo.com/*' => Http::response([
                'current' => ['temperature_2m' => 32.4],
            ]),
            'https://air-quality-api.open-meteo.com/*' => Http::response([
                'current' => ['pm2_5' => 26.8, 'us_aqi' => 82],
            ]),
        ]);

        $user = User::factory()->create();
        [$plainToken, $tokenHash] = Device::issueToken();
        $device = Device::create([
            'user_id' => $user->id,
            'device_uid' => 'MBX-ENV-01',
            'name' => 'Box A',
            'is_virtual' => false,
            'api_token_hash' => $tokenHash,
        ]);

        $headers = ['Authorization' => 'Bearer '.$plainToken];

        $this->getJson('/api/v1/device/poll', $headers)
            ->assertOk()
            ->assertJsonPath('environment.location', 'Bangkok')
            ->assertJsonPath('environment.temp_c', 32.4)
            ->assertJsonPath('environment.pm25', 26.8)
            ->assertJsonPath('environment.aqi', 82);

        // Second poll should use cached data without calling external APIs again
        $this->getJson('/api/v1/device/poll', $headers)->assertOk();

        Http::assertSentCount(3);
        $this->assertSame('Bangkok', $device->fresh()->location_name);
    }

    public function test_user_can_update_device_location_and_failed_api_does_not_fake_values(): void
    {
        Cache::flush();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([], 500),
            'https://air-quality-api.open-meteo.com/*' => Http::response([], 500),
        ]);

        $user = User::factory()->create();
        [, $tokenHash] = Device::issueToken();
        $device = Device::create([
            'user_id' => $user->id,
            'device_uid' => 'MBX-ENV-02',
            'name' => 'Box B',
            'is_virtual' => false,
            'api_token_hash' => $tokenHash,
        ]);

        $this->actingAs($user)
            ->post('/devices/location', [
                'location_name' => 'Chiang Mai',
                'latitude' => 18.7883,
                'longitude' => 98.9853,
            ])
            ->assertRedirect('/dashboard');

        $fresh = $device->fresh();
        $this->assertSame('Chiang Mai', $fresh->location_name);
        $this->assertNull($fresh->env_temperature_c);
        $this->assertNull($fresh->env_pm25);
        $this->assertNull($fresh->env_us_aqi);
    }
}
