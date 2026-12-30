@extends('layouts.app')

@section('title', 'Missing Box Admin — จัดการเวอร์ชัน Firmware & OTA Logs')

@section('content')
<div class="min-h-screen flex flex-col pb-14">
    <!-- Top Bar -->
    <header class="sticky top-0 z-30 bg-[#FFFBF4]/90 backdrop-blur-md border-b-2 border-ink">
        <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 flex-wrap">
                <a href="{{ route('dashboard') }}"
                   class="keycap-btn rounded-xl bg-white hover:bg-[#FFF7D6] px-3 py-1.5 text-xs font-extrabold text-ink inline-flex items-center gap-1">
                    <span>←</span>
                    <span>กลับหน้าจัดการกล่อง</span>
                </a>
                <div>
                    <div class="font-extrabold text-base leading-none text-ink">🛠 Firmware Release & OTA Admin</div>
                    <div class="text-[11px] font-medium text-ink/60 mt-0.5">จัดการเวอร์ชัน Firmware ผ่าน Git + ดูประวัติการอัปเดตของกล่องทั้งหมด</div>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @if ($activeRelease)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#D3F9E8] border-2 border-ink px-3 py-1 text-xs font-extrabold text-ink shadow-[0_2px_0_#1E1B2E]">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#06D6A0] border border-ink"></span>
                        OTA Active: v{{ $activeRelease['version'] }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF3C4] border-2 border-ink px-3 py-1 text-xs font-extrabold text-ink shadow-[0_2px_0_#1E1B2E]">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] border border-ink"></span>
                        OTA Paused
                    </span>
                @endif
            </div>
        </div>
    </header>

    <main class="max-w-6xl w-full mx-auto px-4 pt-7 space-y-6">
        @if (session('status_message'))
            <div class="pop-card-soft rounded-2xl bg-[#D3F9E8] px-4 py-3.5 flex items-center gap-3 text-sm font-bold text-ink">
                <span class="w-7 h-7 rounded-xl bg-[#06D6A0] border-2 border-ink flex items-center justify-center text-white shrink-0">✓</span>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="pop-card-soft rounded-2xl bg-[#FFE5EA] px-4 py-3.5 text-sm font-bold text-[#B81D3A] space-y-1">
                @foreach ($errors->all() as $error)
                    <div>! {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <!-- Top Grid: Active OTA Banner + Connected Physical Boxes -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left (5 cols): Active OTA Release Card -->
            <div class="lg:col-span-5 pop-card rounded-3xl overflow-hidden bg-white">
                <div class="{{ $activeRelease ? 'bg-[#D3F9E8]' : 'bg-[#FFF3C4]' }} border-b-2 border-ink px-5 py-4 flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-ink/60">เวอร์ชันที่ปล่อยอัปเดตตอนนี้</div>
                        <div class="text-2xl font-extrabold text-ink font-mono mt-0.5">
                            {{ $activeRelease ? 'v'.$activeRelease['version'] : 'หยุดปล่อยชั่วคราว' }}
                        </div>
                    </div>
                    <span class="text-2xl">📡</span>
                </div>
                <div class="p-5 space-y-4">
                    @if ($activeRelease)
                        <div class="rounded-2xl bg-[#FFFBF4] border-2 border-ink p-3.5 space-y-2 text-xs">
                            <div class="flex justify-between gap-2">
                                <span class="text-ink/60 font-bold shrink-0">ไฟล์ไบนารี:</span>
                                <span class="font-mono font-extrabold text-ink break-all text-right">{{ $activeRelease['file'] }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink/60 font-bold">ขนาดไฟล์:</span>
                                <span class="font-mono font-bold text-ink">{{ number_format($activeRelease['size'] / 1024, 1) }} KB</span>
                            </div>
                            @if (! empty($activeRelease['sha256']))
                                <div class="flex justify-between gap-2">
                                    <span class="text-ink/60 font-bold shrink-0">SHA-256:</span>
                                    <span class="font-mono font-bold text-ink break-all text-right">{{ $activeRelease['sha256'] }}...</span>
                                </div>
                            @endif
                            @if (! empty($activeRelease['notes']))
                                <div class="pt-1.5 border-t border-ink/10 text-ink/80 font-medium">
                                    {{ $activeRelease['notes'] }}
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <a href="{{ url('/api/v1/firmware/download?version='.$activeRelease['version']) }}"
                               class="keycap-btn rounded-xl bg-[#E4E1FF] hover:bg-[#D2CCFF] px-3.5 py-2 text-xs font-extrabold text-ink">
                                ⬇ ดาวน์โหลด .bin
                            </a>
                            <form method="POST" action="{{ route('admin.firmware.activate') }}">
                                @csrf
                                <input type="hidden" name="version" value="">
                                <button type="submit"
                                        class="keycap-btn rounded-xl bg-[#FFE8EC] hover:bg-[#FFD6DF] px-3.5 py-2 text-xs font-extrabold text-[#B81D3A]">
                                    ⏸ หยุดปล่อย OTA ชั่วคราว
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-2xl bg-[#FFFBF4] border-2 border-dashed border-ink/30 p-4 text-xs text-ink/75 font-medium">
                            ขณะนี้ระบบ OTA ถูกหยุดชั่วคราว กล่อง ESP32 จะไม่ดาวน์โหลดเฟิร์มแวร์ใหม่จนกว่าจะกดเปิดใช้งานเวอร์ชันด้านล่าง
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right (7 cols): Physical ESP32 Devices Fleet -->
            <div class="lg:col-span-7 pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#E4E1FF] border-b-2 border-ink px-5 py-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-extrabold text-ink">สถานะเครื่อง Missing Box จริง ({{ $devices->count() }} เครื่อง)</h2>
                        <p class="text-xs font-medium text-ink/70">ตรวจสอบออนไลน์และเวอร์ชันเฟิร์มแวร์ของแต่ละกล่อง</p>
                    </div>
                </div>
                <div class="p-5 overflow-x-auto">
                    @if ($devices->isEmpty())
                        <div class="text-xs font-bold text-ink/60 py-6 text-center">ยังไม่มีเครื่อง ESP32 ลงทะเบียนในฐานข้อมูล</div>
                    @else
                        <table class="w-full min-w-[460px] text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b-2 border-ink/15 text-ink/60 whitespace-nowrap">
                                    <th class="py-2 pr-3 font-extrabold">กล่อง / UID</th>
                                    <th class="py-2 pr-3 font-extrabold">เจ้าของ</th>
                                    <th class="py-2 pr-3 font-extrabold">เวอร์ชัน</th>
                                    <th class="py-2 font-extrabold">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ink/10">
                                @foreach ($devices as $dev)
                                    @php
                                        $online = $dev->isOnline();
                                        $devFw = $dev->firmware_version;
                                        $isUpToDate = $activeRelease && $devFw === $activeRelease['version'];
                                    @endphp
                                    <tr>
                                        <td class="py-2.5 pr-3">
                                            <div class="font-extrabold text-ink">{{ $dev->name }}</div>
                                            <div class="font-mono text-[11px] text-ink/55">{{ $dev->device_uid }}</div>
                                        </td>
                                        <td class="py-2.5 pr-3 font-semibold text-ink/80">
                                            {{ $dev->user?->name ?? 'ยังไม่ผูกผู้ใช้' }}
                                            @if ($dev->box_code)
                                                <span class="font-mono text-[11px] text-ink/50">({{ $dev->box_code }})</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 pr-3 font-mono font-bold">
                                            @if ($devFw)
                                                <span class="px-2 py-0.5 rounded-lg border border-ink {{ $isUpToDate ? 'bg-[#D3F9E8]' : 'bg-[#FFF3C4]' }}">
                                                    v{{ $devFw }}
                                                </span>
                                            @else
                                                <span class="text-ink/45">ยังไม่รายงาน</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border border-ink text-[11px] font-bold {{ $online ? 'bg-[#D3F9E8]' : 'bg-white text-ink/55' }}">
                                                <span class="w-2 h-2 rounded-full {{ $online ? 'bg-[#06D6A0]' : 'bg-slate-400' }}"></span>
                                                {{ $online ? 'ออนไลน์' : ($dev->last_seen_at?->diffForHumans() ?? 'ออฟไลน์') }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>

        <!-- Middle Section: Release Versions List & Update Logs -->
        <div class="pop-card rounded-3xl overflow-hidden bg-white">
            <div class="bg-[#FFF7D6] border-b-2 border-ink px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-ink">รายการ Firmware Versions & Update Logs</h2>
                    <p class="text-xs font-medium text-ink/70">ข้อมูลจากไฟล์ <code class="font-mono bg-white px-1.5 py-0.5 rounded border border-ink/20">firmware-releases/releases.json</code> บน Git</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-white border-2 border-ink text-xs font-extrabold text-ink">
                    ทั้งหมด {{ count($releases) }} เวอร์ชัน
                </span>
            </div>

            <div class="p-4 sm:p-6 space-y-4">
                @forelse ($releases as $rel)
                    <div class="rounded-2xl border-2 border-ink p-4 sm:p-5 {{ $rel['is_active'] ? 'bg-[#F0FDF7]' : 'bg-[#FFFBF4]' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-lg font-extrabold text-ink">v{{ $rel['version'] }}</span>
                                    @if ($rel['is_active'])
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#06D6A0] border border-ink text-[11px] font-extrabold text-white">ACTIVE OTA</span>
                                    @endif
                                    @if ($rel['released_at'])
                                        <span class="text-xs font-mono font-semibold text-ink/55">{{ $rel['released_at'] }}</span>
                                    @endif
                                    @if ($rel['file_exists'])
                                        <span class="px-2 py-0.5 rounded-lg bg-white border border-ink/30 font-mono text-[11px] font-bold text-ink/75">
                                            {{ $rel['file'] }} ({{ number_format($rel['size'] / 1024, 1) }} KB)
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-lg bg-white border border-ink/20 text-[11px] font-bold text-ink/50">
                                            ไม่มีไฟล์ .bin (Archive Changelog)
                                        </span>
                                    @endif
                                </div>
                                @if ($rel['notes'])
                                    <p class="text-sm font-bold text-ink/85">{{ $rel['notes'] }}</p>
                                @endif
                            </div>

                            @if ($rel['file_exists'])
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ url('/api/v1/firmware/download?version='.$rel['version']) }}"
                                       class="keycap-btn rounded-xl bg-white hover:bg-[#FFF7D6] px-3 py-1.5 text-xs font-extrabold text-ink">
                                        ⬇ .bin
                                    </a>
                                    @if (! $rel['is_active'])
                                        <form method="POST" action="{{ route('admin.firmware.activate') }}">
                                            @csrf
                                            <input type="hidden" name="version" value="{{ $rel['version'] }}">
                                            <button type="submit"
                                                    class="keycap-btn rounded-xl bg-[#06D6A0] hover:bg-[#05C090] px-3.5 py-1.5 text-xs font-extrabold text-ink">
                                                เปิดใช้เวอร์ชันนี้
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if (! empty($rel['changelog']))
                            <ul class="mt-3 pt-3 border-t border-dashed border-ink/15 space-y-1 text-xs font-medium text-ink/80 list-disc list-inside">
                                @foreach ($rel['changelog'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <div class="text-sm font-bold text-ink/60 text-center py-6">ยังไม่มีรายการ release ใน firmware-releases/releases.json</div>
                @endforelse
            </div>
        </div>

        <!-- Bottom Grid: OTA Download & Update History Logs + Git Release Workflow -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#FFE8EC] border-b-2 border-ink px-5 py-4">
                    <h3 class="text-base font-extrabold text-ink">ประวัติการโหลดและอัปเดตของเครื่อง (OTA Logs)</h3>
                </div>
                <div class="p-5">
                    @if ($logs->isEmpty())
                        <div class="rounded-2xl border-2 border-dashed border-ink/20 bg-[#FFFBF4] py-6 px-4 text-center text-xs font-bold text-ink/60">
                            ยังไม่มีประวัติการดาวน์โหลดหรืออัปเดต OTA
                        </div>
                    @else
                        <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                            @foreach ($logs as $log)
                                <div class="rounded-xl bg-[#FFFBF4] border border-ink/25 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full border border-ink font-extrabold {{ $log->event === 'reported_update' ? 'bg-[#D3F9E8]' : 'bg-[#E4E1FF]' }}">
                                            {{ $log->event === 'reported_update' ? 'อัปเดตสำเร็จ' : 'ดาวน์โหลด .bin' }}
                                        </span>
                                        <span class="font-bold text-ink">
                                            {{ $log->device?->name ?? ($log->device_uid ?: 'Unknown Device') }}
                                        </span>
                                        <span class="font-mono text-ink/75">
                                            @if ($log->from_version)
                                                v{{ $log->from_version }} →
                                            @endif
                                            <strong>v{{ $log->to_version }}</strong>
                                        </span>
                                    </div>
                                    <div class="font-mono text-[11px] text-ink/55">
                                        {{ $log->created_at?->timezone('Asia/Bangkok')->format('d/m H:i:s') }}
                                        @if ($log->ip_address)
                                            · {{ $log->ip_address }}
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5 pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#C7F0FF] border-b-2 border-ink px-5 py-4">
                    <h3 class="text-base font-extrabold text-ink">วิธีปล่อยเวอร์ชันใหม่ผ่าน Git</h3>
                </div>
                <div class="p-5 space-y-3 text-xs font-medium text-ink/85">
                    <div class="rounded-xl bg-[#FFFBF4] border border-ink/25 p-3 space-y-1">
                        <div class="font-extrabold text-ink">1. แก้เลข <code class="font-mono">kFirmwareVersion</code> & คอมไพล์</div>
                        <div class="text-ink/70">ปรับเลขเวอร์ชันใน <code class="font-mono">dashboard.ino</code> แล้วคอมไพล์ด้วย <code class="font-mono">min_spiffs</code></div>
                    </div>
                    <div class="rounded-xl bg-[#FFFBF4] border border-ink/25 p-3 space-y-1">
                        <div class="font-extrabold text-ink">2. ใส่ไฟล์ลง <code class="font-mono">firmware-releases/</code></div>
                        <div class="text-ink/70">วางไฟล์ <code class="font-mono">missingbox-X.Y.Z.bin</code> และเพิ่มบันทึกใน <code class="font-mono">releases.json</code> พร้อมตั้ง <code class="font-mono">"active": true</code></div>
                    </div>
                    <div class="rounded-xl bg-[#FFFBF4] border border-ink/25 p-3 space-y-1">
                        <div class="font-extrabold text-ink">3. Git Push & Deploy</div>
                        <div class="text-ink/70"><code class="font-mono">git push origin master</code> แล้วรัน <code class="font-mono">./deploy.sh</code> บนเซิร์ฟเวอร์ กล่องจะอัปเดตเองอัตโนมัติครับ!</div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection
