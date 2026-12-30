<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\FirmwareUpdateLog;
use App\Services\FirmwareReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminFirmwareController extends Controller
{
    public function index(Request $request, FirmwareReleaseService $firmwareService): View
    {
        abort_unless($request->user()?->isAdmin(), 403, 'คุณไม่มีสิทธิ์เข้าถึงหน้าผู้ดูแลระบบเฟิร์มแวร์');

        $releases = $firmwareService->allReleases();
        $activeRelease = $firmwareService->activeRelease();

        $devices = Device::query()
            ->with('user')
            ->where('is_virtual', false)
            ->orderBy('id')
            ->get();

        $logs = FirmwareUpdateLog::query()
            ->with('device')
            ->latest('id')
            ->limit(30)
            ->get();

        return view('admin.firmware', [
            'user' => $request->user(),
            'releases' => $releases,
            'activeRelease' => $activeRelease,
            'devices' => $devices,
            'logs' => $logs,
        ]);
    }

    public function activate(Request $request, FirmwareReleaseService $firmwareService): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403, 'คุณไม่มีสิทธิ์เปลี่ยนเวอร์ชัน OTA');

        $version = trim((string) $request->input('version', ''));
        if ($version === '') {
            $firmwareService->setActiveVersion(null);

            return back()->with('status_message', 'หยุดปล่อยอัปเดต OTA อัตโนมัติชั่วคราวแล้ว');
        }

        $target = $firmwareService->resolveDownload($version);
        if (! $target) {
            return back()->withErrors(['version' => "ไม่พบไฟล์เฟิร์มแวร์สำหรับเวอร์ชัน {$version}"]);
        }

        $firmwareService->setActiveVersion($version);

        return back()->with('status_message', "เปิดใช้งาน OTA เวอร์ชัน v{$version} แล้ว กล่องที่ออนไลน์จะดึงอัปเดตอัตโนมัติ");
    }
}
