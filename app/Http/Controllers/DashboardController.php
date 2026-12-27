<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\HeartMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('socialAccounts');
        [$myBox, $partnerDevice, $messages, $todayCount, $totalCount] = $this->loadWorkspaceState($user->id);
        $rawPair = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('pair', '')));

        return view('dashboard', [
            'user' => $user,
            'connectedProviders' => $user->socialAccounts->pluck('provider')->all(),
            'physicalDevice' => $myBox,
            'partnerDevice' => $partnerDevice,
            'virtualPartner' => $partnerDevice && $partnerDevice->is_virtual ? $partnerDevice : null,
            'messages' => $messages,
            'todayCount' => $todayCount,
            'totalCount' => $totalCount,
            'deviceSettings' => $myBox?->resolvedSettings(),
            'settingsVersion' => (int) ($myBox?->settings_version ?? 0),
            'prefillPairCode' => strlen($rawPair) === 6 ? $rawPair : '',
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        [$myBox, $partnerDevice, $messages, $todayCount, $totalCount] = $this->loadWorkspaceState($request->user()->id);

        return response()->json([
            'claimed' => $myBox !== null,
            'sync_status' => $myBox !== null ? 'green' : 'red',
            'box_code' => $myBox?->box_code,
            'paired' => $partnerDevice !== null,
            'partner_box_code' => $partnerDevice?->box_code,
            'physical_online' => $myBox?->isOnline() ?? false,
            'physical_last_seen' => $myBox?->last_seen_at?->diffForHumans(),
            'partner_online' => $partnerDevice && ! $partnerDevice->is_virtual ? $partnerDevice->isOnline() : null,
            'partner_last_seen' => $partnerDevice && ! $partnerDevice->is_virtual ? $partnerDevice->last_seen_at?->diffForHumans() : null,
            'environment' => $myBox ? [
                'location' => $myBox->location_name,
                'latitude' => $myBox->latitude,
                'longitude' => $myBox->longitude,
                'temp_c' => $myBox->env_temperature_c,
                'pm25' => $myBox->env_pm25,
                'aqi' => $myBox->env_us_aqi,
                'updated_at' => $myBox->env_updated_at?->diffForHumans(),
            ] : null,
            'settings' => $myBox?->resolvedSettings(),
            'settings_version' => (int) ($myBox?->settings_version ?? 0),
            'today_count' => $todayCount,
            'total_count' => $totalCount,
            'messages' => $messages->map(fn (HeartMessage $msg) => [
                'id' => $msg->id,
                'event_id' => $msg->event_id,
                'from_name' => $msg->senderDevice->name,
                'from_virtual' => $msg->senderDevice->is_virtual,
                'to_name' => $msg->recipientDevice->name,
                'to_virtual' => $msg->recipientDevice->is_virtual,
                'can_mark_read' => $myBox !== null && $msg->recipient_device_id === $myBox->id && $msg->status !== HeartMessage::STATUS_READ,
                'text' => $msg->message_text,
                'kind' => $msg->kind ?: HeartMessage::KIND_MISSING,
                'status' => $msg->status,
                'sent_date' => $msg->created_at?->timezone('Asia/Bangkok')->format('d/m'),
                'created_at' => $msg->created_at?->timezone('Asia/Bangkok')->format('H:i:s'),
                'sent_hm' => $msg->created_at?->timezone('Asia/Bangkok')->format('H:i'),
                'delivered_at' => $msg->delivered_at?->timezone('Asia/Bangkok')->format('H:i:s'),
                'delivered_hm' => $msg->delivered_at?->timezone('Asia/Bangkok')->format('H:i'),
                'read_at' => $msg->read_at?->timezone('Asia/Bangkok')->format('H:i:s'),
                'read_hm' => $msg->read_at?->timezone('Asia/Bangkok')->format('H:i'),
            ])->values(),
        ]);
    }

    /**
     * @return array{0: ?Device, 1: ?Device, 2: Collection<int, HeartMessage>, 3: int, 4: int}
     */
    private function loadWorkspaceState(int $userId): array
    {
        $devices = Device::query()
            ->with('pairedDevice.user')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        $myBox = $devices->firstWhere('is_virtual', false);
        $partnerDevice = $myBox?->pairedDevice;

        if ($devices->isEmpty()) {
            return [null, null, collect(), 0, 0];
        }

        $deviceIds = $devices->pluck('id');
        $baseQuery = HeartMessage::query()
            ->where(function ($query) use ($deviceIds) {
                $query->whereIn('sender_device_id', $deviceIds)
                    ->orWhereIn('recipient_device_id', $deviceIds);
            });

        $totalCount = (clone $baseQuery)->count();
        $bkkStartUtc = Carbon::now('Asia/Bangkok')->startOfDay()->timezone('UTC');
        $todayCount = (clone $baseQuery)->where('created_at', '>=', $bkkStartUtc)->count();

        $messages = (clone $baseQuery)
            ->with(['senderDevice', 'recipientDevice'])
            ->latest('id')
            ->limit(30)
            ->get();

        return [$myBox, $partnerDevice, $messages, $todayCount, $totalCount];
    }
}
