<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class EnvironmentService
{
    /**
     * Resolve device coordinates via IP geolocation when not set yet.
     */
    public function detectLocationIfUnset(Device $device, ?string $clientIp): void
    {
        if ($device->latitude !== null && $device->longitude !== null) {
            return;
        }

        $throttleKey = 'mbx_geo_attempt_'.$device->id;
        if (Cache::has($throttleKey)) {
            return;
        }
        Cache::put($throttleKey, true, now()->addMinutes(5));

        $isPrivate = ! $clientIp || ! filter_var(
            $clientIp,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        $endpoint = $isPrivate
            ? 'http://ip-api.com/json/?fields=status,city,regionName,lat,lon'
            : "http://ip-api.com/json/{$clientIp}?fields=status,city,regionName,lat,lon";

        try {
            $response = Http::timeout(3)->get($endpoint);
            if (! $response->ok()) {
                return;
            }
            $data = $response->json();
            if (($data['status'] ?? null) !== 'success') {
                return;
            }
            $lat = $data['lat'] ?? null;
            $lon = $data['lon'] ?? null;
            if (! is_numeric($lat) || ! is_numeric($lon)) {
                return;
            }

            $city = trim((string) ($data['city'] ?? $data['regionName'] ?? 'Local Area'));
            $device->forceFill([
                'location_name' => mb_substr($city !== '' ? $city : 'Local Area', 0, 80),
                'latitude' => round((float) $lat, 6),
                'longitude' => round((float) $lon, 6),
            ])->save();
        } catch (Throwable) {
            // Leave location unset if geolocation provider is unreachable.
        }
    }

    /**
     * Return cached temperature & PM2.5/AQI for the device's configured coordinates.
     *
     * @return array{
     *   location: ?string,
     *   latitude: ?float,
     *   longitude: ?float,
     *   temp_c: ?float,
     *   pm25: ?float,
     *   aqi: ?int,
     *   updated_at: ?string
     * }
     */
    public function getEnvironmentForDevice(Device $device, bool $forceRefresh = false): array
    {
        if ($device->latitude === null || $device->longitude === null) {
            return $this->formatPayload($device);
        }

        $latKey = number_format((float) $device->latitude, 2, '.', '');
        $lonKey = number_format((float) $device->longitude, 2, '.', '');
        $cacheKey = "mbx_env_{$latKey}_{$lonKey}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $env = Cache::get($cacheKey);

        if ($env === null) {
            $env = $this->fetchFromOpenMeteo((float) $device->latitude, (float) $device->longitude);
            if ($env !== null) {
                Cache::put($cacheKey, $env, now()->addMinutes(10));
            }
        }

        if (is_array($env)) {
            $shouldSave = $forceRefresh
                || $device->env_updated_at === null
                || $device->env_updated_at->lt(now()->subMinutes(10))
                || $device->env_temperature_c !== $env['temp_c']
                || $device->env_pm25 !== $env['pm25']
                || $device->env_us_aqi !== $env['aqi'];

            if ($shouldSave) {
                $device->forceFill([
                    'env_temperature_c' => $env['temp_c'],
                    'env_pm25' => $env['pm25'],
                    'env_us_aqi' => $env['aqi'],
                    'env_updated_at' => now(),
                ])->save();
            }
        }

        return $this->formatPayload($device);
    }

    /**
     * @return ?array{temp_c: ?float, pm25: ?float, aqi: ?int}
     */
    private function fetchFromOpenMeteo(float $lat, float $lon): ?array
    {
        $tempC = null;
        $pm25 = null;
        $aqi = null;

        try {
            $weatherRes = Http::timeout(4)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => 'temperature_2m',
                'timezone' => 'Asia/Bangkok',
            ]);
            if ($weatherRes->ok()) {
                $val = $weatherRes->json('current.temperature_2m');
                if (is_numeric($val)) {
                    $tempC = round((float) $val, 1);
                }
            }
        } catch (Throwable) {
        }

        try {
            $airRes = Http::timeout(4)->get('https://air-quality-api.open-meteo.com/v1/air-quality', [
                'latitude' => $lat,
                'longitude' => $lon,
                'current' => 'pm2_5,us_aqi',
                'timezone' => 'Asia/Bangkok',
            ]);
            if ($airRes->ok()) {
                $pmVal = $airRes->json('current.pm2_5');
                $aqiVal = $airRes->json('current.us_aqi');
                if (is_numeric($pmVal)) {
                    $pm25 = round((float) $pmVal, 1);
                }
                if (is_numeric($aqiVal)) {
                    $aqi = (int) round((float) $aqiVal);
                }
            }
        } catch (Throwable) {
        }

        if ($tempC === null && $pm25 === null && $aqi === null) {
            return null;
        }

        return [
            'temp_c' => $tempC,
            'pm25' => $pm25,
            'aqi' => $aqi,
        ];
    }

    /**
     * @return array{
     *   location: ?string,
     *   latitude: ?float,
     *   longitude: ?float,
     *   temp_c: ?float,
     *   pm25: ?float,
     *   aqi: ?int,
     *   updated_at: ?string
     * }
     */
    private function formatPayload(Device $device): array
    {
        return [
            'location' => $device->location_name,
            'latitude' => $device->latitude,
            'longitude' => $device->longitude,
            'temp_c' => $device->env_temperature_c,
            'pm25' => $device->env_pm25,
            'aqi' => $device->env_us_aqi,
            'updated_at' => $device->env_updated_at?->toIso8601String(),
        ];
    }
}
