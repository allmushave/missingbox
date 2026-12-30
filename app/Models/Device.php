<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'device_uid',
    'pairing_code',
    'box_code',
    'name',
    'is_virtual',
    'api_token_hash',
    'paired_device_id',
    'last_seen_at',
    'location_name',
    'latitude',
    'longitude',
    'env_temperature_c',
    'env_pm25',
    'env_us_aqi',
    'env_updated_at',
    'settings',
    'settings_version',
    'firmware_version',
])]
#[Hidden(['api_token_hash'])]
class Device extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_virtual' => 'boolean',
            'last_seen_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'env_temperature_c' => 'float',
            'env_pm25' => 'float',
            'env_us_aqi' => 'integer',
            'env_updated_at' => 'datetime',
            'settings' => 'array',
            'settings_version' => 'integer',
        ];
    }

    /**
     * Return merged device settings with defaults.
     *
     * @return array<string, mixed>
     */
    public function resolvedSettings(): array
    {
        $defaults = [
            'ui_lang' => 'th',
            'disp_rot' => 1,
            'tz1_idx' => 0,
            'tz2_idx' => -1,
            'gold_alert_enabled' => false,
            'gold_alert_side' => 0,
            'gold_alert_dir' => 0,
            'gold_alert_base' => 0,
            'gold_alert_pct' => 0.0,
        ];

        $raw = is_array($this->settings) ? $this->settings : [];
        $merged = array_merge($defaults, $raw);

        return [
            'ui_lang' => ($merged['ui_lang'] === 'en') ? 'en' : 'th',
            'disp_rot' => ((int) $merged['disp_rot'] === 3) ? 3 : 1,
            'tz1_idx' => max(0, min(11, (int) $merged['tz1_idx'])),
            'tz2_idx' => max(-1, min(11, (int) $merged['tz2_idx'])),
            'gold_alert_enabled' => (bool) $merged['gold_alert_enabled'],
            'gold_alert_side' => ((int) $merged['gold_alert_side'] === 1) ? 1 : 0,
            'gold_alert_dir' => ((int) $merged['gold_alert_dir'] === 1) ? 1 : 0,
            'gold_alert_base' => max(0, (int) $merged['gold_alert_base']),
            'gold_alert_pct' => max(0.0, min(100.0, (float) $merged['gold_alert_pct'])),
        ];
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Generate a fresh per-device bearer token and return [plain, hash].
     *
     * @return array{0: string, 1: string}
     */
    public static function issueToken(): array
    {
        $plain = 'mbx_'.Str::random(40);

        return [$plain, self::hashToken($plain)];
    }

    /**
     * Generate a permanently unique 6-character mixed uppercase letter + digit code
     * and persist it in issued_codes so it can never be duplicated across history.
     */
    public static function generateUniqueCode(
        int $length = 6,
        string $purpose = 'device_claim',
        ?string $deviceUid = null,
        ?int $userId = null,
    ): string {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $all = $letters.$digits;

        do {
            $chars = [];
            // Guarantee mix of uppercase letters and digits
            $chars[] = $letters[random_int(0, strlen($letters) - 1)];
            $chars[] = $letters[random_int(0, strlen($letters) - 1)];
            $chars[] = $digits[random_int(0, strlen($digits) - 1)];
            $chars[] = $digits[random_int(0, strlen($digits) - 1)];
            while (count($chars) < $length) {
                $chars[] = $all[random_int(0, strlen($all) - 1)];
            }
            shuffle($chars);
            $code = implode('', $chars);

            $existsInDevices = self::query()
                ->where('pairing_code', $code)
                ->orWhere('box_code', $code)
                ->exists();
            $existsInHistory = IssuedCode::query()
                ->where('code', $code)
                ->exists();
        } while ($existsInDevices || $existsInHistory);

        IssuedCode::create([
            'code' => $code,
            'purpose' => $purpose,
            'device_uid' => $deviceUid,
            'user_id' => $userId,
        ]);

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pairedDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'paired_device_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(HeartMessage::class, 'sender_device_id');
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(HeartMessage::class, 'recipient_device_id');
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subSeconds(15));
    }

    public function isBox(): bool
    {
        return ! $this->is_virtual && $this->user_id !== null;
    }
}
