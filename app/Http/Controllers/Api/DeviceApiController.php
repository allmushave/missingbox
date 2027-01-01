<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\FirmwareUpdateLog;
use App\Models\HeartMessage;
use App\Services\EnvironmentService;
use App\Services\FirmwareReleaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceApiController extends Controller
{
    /**
     * Unclaimed ESP32 calls this endpoint over Wi-Fi to obtain a unique 6-character claim code & device token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_uid' => ['required', 'string', 'max:64', 'alpha_dash'],
            'device_name' => ['nullable', 'string', 'max:80'],
            'refresh_code' => ['nullable', 'boolean'],
        ]);

        $uid = strtoupper(trim($validated['device_uid']));
        $refreshCode = (bool) ($validated['refresh_code'] ?? false);
        $existing = Device::query()->where('device_uid', $uid)->first();

        if ($existing && $existing->user_id !== null) {
            return response()->json([
                'ok' => false,
                'claimed' => true,
                'sync_status' => 'green',
                'message' => 'Device is already matched to a user. Unclaim on portal first.',
            ], 409);
        }

        [$plainToken, $tokenHash] = Device::issueToken();

        $device = DB::transaction(function () use ($existing, $uid, $validated, $tokenHash, $refreshCode): Device {
            $code = ($existing && $existing->pairing_code && ! $refreshCode)
                ? $existing->pairing_code
                : Device::generateUniqueCode(6, 'device_claim', $uid);

            if ($existing) {
                $existing->update([
                    'pairing_code' => $code,
                    'box_code' => null,
                    'api_token_hash' => $tokenHash,
                    'last_seen_at' => now(),
                ]);

                return $existing->fresh();
            }

            return Device::create([
                'user_id' => null,
                'device_uid' => $uid,
                'pairing_code' => $code,
                'box_code' => null,
                'name' => trim((string) ($validated['device_name'] ?? '')) ?: "Missing Box ({$code})",
                'is_virtual' => false,
                'api_token_hash' => $tokenHash,
                'last_seen_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'claimed' => false,
            'sync_status' => 'red',
            'device_uid' => $device->device_uid,
            'pairing_code' => $device->pairing_code,
            'device_token' => $plainToken,
        ], $existing ? 200 : 201);
    }

    /**
     * Called when user taps the Red Sync icon on the ESP32 Sync Status screen
     * to request/display the 6-character pairing code in the center of the screen.
     */
    public function requestCode(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $refresh = (bool) $request->boolean('refresh', false);

        if ($device->user_id !== null) {
            $device->forceFill(['last_seen_at' => now()])->save();
            $device->loadMissing(['user', 'pairedDevice.user']);

            return response()->json([
                'ok' => true,
                'claimed' => true,
                'sync_status' => 'green',
                'device_uid' => $device->device_uid,
                'box_code' => $device->box_code,
                'owner_name' => $device->user?->name,
                'paired' => $device->pairedDevice !== null,
            ]);
        }

        $code = ($device->pairing_code && ! $refresh)
            ? $device->pairing_code
            : Device::generateUniqueCode(6, 'device_claim', $device->device_uid);

        $device->update([
            'pairing_code' => $code,
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'claimed' => false,
            'sync_status' => 'red',
            'device_uid' => $device->device_uid,
            'pairing_code' => $code,
        ]);
    }

    public function poll(Request $request, EnvironmentService $environmentService, FirmwareReleaseService $firmwareService): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $reportedFw = substr(trim((string) ($request->query('fw') ?: $request->header('X-Firmware-Version', ''))), 0, 24);
        if ($reportedFw !== '' && $reportedFw !== $device->firmware_version) {
            if ($device->firmware_version !== null && $device->firmware_version !== '') {
                FirmwareUpdateLog::create([
                    'device_id' => $device->id,
                    'device_uid' => $device->device_uid,
                    'from_version' => $device->firmware_version,
                    'to_version' => $reportedFw,
                    'event' => 'reported_update',
                    'ip_address' => $request->ip(),
                ]);
            }
            $device->firmware_version = $reportedFw;
        }
        $device->forceFill(['last_seen_at' => now()])->save();
        $device->loadMissing(['user', 'pairedDevice.user']);

        $environmentService->detectLocationIfUnset($device, $request->ip());
        $environment = $environmentService->getEnvironmentForDevice($device);

        $pending = null;
        $latestReadAck = null;
        if ($device->user_id !== null) {
            $pending = HeartMessage::query()
                ->with('senderDevice.user')
                ->where('recipient_device_id', $device->id)
                ->whereIn('status', [HeartMessage::STATUS_QUEUED, HeartMessage::STATUS_DELIVERED])
                ->latest('id')
                ->first();

            if ($pending && $pending->status === HeartMessage::STATUS_QUEUED) {
                $pending->update([
                    'status' => HeartMessage::STATUS_DELIVERED,
                    'delivered_at' => now(),
                ]);
            }

            $latestRead = HeartMessage::query()
                ->with('recipientDevice.user')
                ->where('sender_device_id', $device->id)
                ->where('status', HeartMessage::STATUS_READ)
                ->whereNotNull('read_at')
                ->where('read_at', '>=', now()->subMinutes(15))
                ->latest('read_at')
                ->first();

            if ($latestRead) {
                $ackBy = $latestRead->recipientDevice?->name
                    ?: ($latestRead->recipientDevice?->user?->name ?? 'Partner');
                $latestReadAck = [
                    'event_id' => $latestRead->event_id,
                    'by' => $ackBy,
                    'read_at' => $latestRead->read_at?->timestamp,
                ];
            }
        }

        $fw = $firmwareService->activeRelease();

        return response()->json([
            'server_time' => now()->timestamp,
            'device_uid' => $device->device_uid,
            'claimed' => $device->user_id !== null,
            'pairing_code' => $device->pairing_code,
            'box_code' => $device->box_code,
            'box_name' => $device->name,
            'owner_name' => $device->user?->name,
            'paired' => $device->pairedDevice !== null,
            'partner_name' => $device->pairedDevice?->name,
            'partner_owner' => $device->pairedDevice?->user?->name,
            'partner_box_code' => $device->pairedDevice?->box_code,
            'environment' => $environment,
            'settings_version' => (int) ($device->settings_version ?? 0),
            'settings' => $device->resolvedSettings(),
            'firmware' => $fw ? [
                'version' => $fw['version'],
                'url' => url('/api/v1/firmware/download'),
                'size' => $fw['size'],
                'notes' => $fw['notes'],
            ] : null,
            'pending_message' => $pending ? [
                'event_id' => $pending->event_id,
                'from' => $pending->senderDevice->name,
                'from_owner' => $pending->senderDevice->user?->name,
                'text' => $pending->message_text,
                'kind' => $pending->kind ?: HeartMessage::KIND_MISSING,
                'status' => $pending->status,
            ] : null,
            'latest_read_ack' => $latestReadAck,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $device->forceFill(['last_seen_at' => now()])->save();

        $validated = $request->validate([
            'event_id' => ['required', 'string', 'max:64'],
            'message' => ['nullable', 'string', 'max:120'],
            'kind' => ['nullable', 'string', 'in:missing,power_missing'],
        ]);

        if (! $device->user_id) {
            return response()->json(['message' => 'Device is not matched to a user yet.'], 422);
        }

        if (! $device->paired_device_id) {
            return response()->json(['message' => 'Device is not paired yet.'], 422);
        }

        $existing = HeartMessage::query()
            ->where('event_id', $validated['event_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'ok' => true,
                'deduplicated' => true,
                'event_id' => $existing->event_id,
                'status' => $existing->status,
            ]);
        }

        $kind = $validated['kind'] ?? HeartMessage::KIND_MISSING;
        $message = HeartMessage::create([
            'event_id' => $validated['event_id'],
            'sender_device_id' => $device->id,
            'recipient_device_id' => $device->paired_device_id,
            'message_text' => $validated['message'] ?: 'A little hug, from far away.',
            'kind' => $kind,
            'status' => HeartMessage::STATUS_QUEUED,
        ]);

        return response()->json([
            'ok' => true,
            'deduplicated' => false,
            'event_id' => $message->event_id,
            'kind' => $message->kind,
            'status' => $message->status,
        ], 201);
    }

    public function ack(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $device->forceFill(['last_seen_at' => now()])->save();

        $validated = $request->validate([
            'event_id' => ['required', 'string', 'max:64'],
        ]);

        $message = HeartMessage::query()
            ->where('recipient_device_id', $device->id)
            ->where('event_id', $validated['event_id'])
            ->first();

        if (! $message) {
            return response()->json(['message' => 'Message not found for this device.'], 404);
        }

        if ($message->status !== HeartMessage::STATUS_READ) {
            $ackAt = now();
            $message->update([
                'status' => HeartMessage::STATUS_READ,
                'delivered_at' => $message->delivered_at ?? $ackAt,
                'read_at' => $ackAt,
            ]);
        } else {
            $ackAt = now();
        }

        HeartMessage::query()
            ->where('recipient_device_id', $device->id)
            ->where('id', '<', $message->id)
            ->whereIn('status', [HeartMessage::STATUS_QUEUED, HeartMessage::STATUS_DELIVERED])
            ->whereNull('delivered_at')
            ->update([
                'delivered_at' => $ackAt,
            ]);

        HeartMessage::query()
            ->where('recipient_device_id', $device->id)
            ->where('id', '<', $message->id)
            ->whereIn('status', [HeartMessage::STATUS_QUEUED, HeartMessage::STATUS_DELIVERED])
            ->update([
                'status' => HeartMessage::STATUS_READ,
                'read_at' => $ackAt,
            ]);

        return response()->json([
            'ok' => true,
            'event_id' => $message->event_id,
            'status' => $message->status,
        ]);
    }

    /**
     * Push settings modified directly on the ESP32 touchscreen back to backend storage.
     */
    public function syncSettings(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        $device->forceFill(['last_seen_at' => now()])->save();

        $validated = $request->validate([
            'ui_lang' => ['nullable', 'string', 'in:th,en'],
            'disp_rot' => ['nullable', 'integer', 'in:1,3'],
            'tz1_idx' => ['nullable', 'integer', 'between:0,11'],
            'tz2_idx' => ['nullable', 'integer', 'between:-1,11'],
            'gold_alert_enabled' => ['nullable', 'boolean'],
            'gold_alert_side' => ['nullable', 'integer', 'in:0,1'],
            'gold_alert_dir' => ['nullable', 'integer', 'in:0,1'],
            'gold_alert_base' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'gold_alert_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $merged = array_merge($device->resolvedSettings(), array_filter(
            $validated,
            fn ($v) => $v !== null,
        ));
        $merged['gold_alert_enabled'] = (bool) ($merged['gold_alert_enabled'] ?? false);
        $merged['gold_alert_pct'] = round((float) ($merged['gold_alert_pct'] ?? 0.0), 2);

        $nextVersion = ((int) ($device->settings_version ?? 0)) + 1;
        $device->forceFill([
            'settings' => $merged,
            'settings_version' => $nextVersion,
        ])->save();

        return response()->json([
            'ok' => true,
            'settings_version' => $nextVersion,
            'settings' => $device->resolvedSettings(),
        ]);
    }

    /**
     * Allow the physical ESP32 device to unlink itself from its owner/partner box cleanly.
     */
    public function unclaim(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        DB::transaction(function () use ($device): void {
            $partner = $device->pairedDevice;
            if ($partner) {
                $partner->update(['paired_device_id' => null]);
                if ($partner->is_virtual) {
                    $partner->delete();
                }
            }

            $device->update([
                'user_id' => null,
                'paired_device_id' => null,
                'pairing_code' => null,
                'box_code' => null,
                'api_token_hash' => null,
                'last_seen_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'claimed' => false,
            'sync_status' => 'red',
        ]);
    }

    public function downloadFirmware(Request $request, FirmwareReleaseService $firmwareService)
    {
        $fw = $firmwareService->resolveDownload($request->query('version'));
        if (! $fw) {
            return response()->json(['message' => 'No firmware release available.'], 404);
        }

        $uid = strtoupper(trim((string) $request->query('uid', '')));
        $device = $uid !== '' ? Device::query()->where('device_uid', $uid)->first() : null;

        FirmwareUpdateLog::create([
            'device_id' => $device?->id,
            'device_uid' => $uid !== '' ? $uid : null,
            'from_version' => $device?->firmware_version,
            'to_version' => $fw['version'],
            'event' => 'download',
            'ip_address' => $request->ip(),
        ]);

        return response()->file($fw['path'], [
            'Content-Type' => 'application/octet-stream',
            'X-Firmware-Version' => $fw['version'],
        ]);
    }
}
