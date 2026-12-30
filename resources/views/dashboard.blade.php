@extends('layouts.app')

@section('title', 'Missing Box — จัดการกล่องของคุณ')

@section('content')
<div class="min-h-screen flex flex-col pb-12">
    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-30 bg-[#FFFBF4]/90 backdrop-blur-md border-b-2 border-ink">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 flex-wrap">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-[#FFD166] border-2 border-ink shadow-[0_2px_0_#1E1B2E] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 28 28" fill="none">
                            <rect x="3" y="6" width="22" height="17" rx="4" fill="#FFFDF7" stroke="#1E1B2E" stroke-width="2"/>
                            <path d="M14 19 C14 19 9 15.2 9 12 C9 10.3 10.3 9 12 9 C13 9 13.7 9.5 14 10.3 C14.3 9.5 15 9 16 9 C17.7 9 19 10.3 19 12 C19 15.2 14 19 14 19 Z" fill="#FF5470" stroke="#1E1B2E" stroke-width="1.6"/>
                        </svg>
                    </div>
                    <div>
                        <div class="font-extrabold text-base leading-none tracking-tight text-ink">Missing Box</div>
                        <div class="text-[11px] font-medium text-ink/60 mt-0.5">สตูดิโอตั้งค่ากล่องคู่รัก</div>
                    </div>
                </div>

                <!-- Live Sync Status Pill (Matches Hardware Header Icon: Green vs Red) -->
                @if ($physicalDevice)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#D3F9E8] border-2 border-ink px-3 py-1 text-xs font-bold text-ink shadow-[0_2px_0_#1E1B2E]">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#06D6A0] border border-ink"></span>
                        ซิงก์เครื่องแล้ว
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFE0E6] border-2 border-ink px-3 py-1 text-xs font-bold text-[#B81D3A] shadow-[0_2px_0_#1E1B2E]">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FF5470] animate-ping"></span>
                        ยังไม่ซิงก์เครื่อง
                    </span>
                @endif

                @if ($physicalDevice)
                    @if ($partnerDevice && ! $partnerDevice->is_virtual)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E4E1FF] border-2 border-ink px-3 py-1 text-xs font-bold text-ink shadow-[0_2px_0_#1E1B2E]">
                            <span>💌</span>
                            <span>คู่กับ {{ $partnerDevice->user?->name ?? $partnerDevice->name }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FFF3C4] border-2 border-ink px-3 py-1 text-xs font-bold text-ink shadow-[0_2px_0_#1E1B2E]">
                            <span>⏳</span>
                            <span>รอเชื่อมกล่องอีกฝั่ง</span>
                        </span>
                    @endif
                @endif
            </div>

            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2 rounded-full bg-white border-2 border-ink px-3 py-1">
                    <span class="w-6 h-6 rounded-full bg-[#C7D2FE] border border-ink flex items-center justify-center text-xs font-extrabold text-ink">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </span>
                    <div class="pr-1">
                        <div class="text-xs font-bold leading-none text-ink">{{ $user->name }}</div>
                        <div class="text-[10px] text-ink/60 leading-tight">{{ $user->email ?? 'บัญชี LINE' }}</div>
                    </div>
                </div>
                @if ($user->isAdmin())
                    <a href="{{ route('admin.firmware.index') }}"
                       class="keycap-btn rounded-xl bg-[#E4E1FF] hover:bg-[#D2CCFF] px-3 py-1.5 text-xs font-extrabold text-ink inline-flex items-center gap-1">
                        <span>🛠</span>
                        <span class="hidden sm:inline">Firmware Admin</span>
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="keycap-btn rounded-xl bg-white hover:bg-[#FFE5EA] px-3 py-1.5 text-xs font-bold text-ink">
                        ออกจากระบบ
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl w-full mx-auto px-4 pt-7 space-y-6">
        <!-- Toast / Flash Alerts -->
        @if (session('status_message'))
            <div class="pop-card-soft rounded-2xl bg-[#D3F9E8] px-4 py-3.5 flex items-center gap-3 text-sm font-bold text-ink">
                <span class="w-7 h-7 rounded-xl bg-[#06D6A0] border-2 border-ink flex items-center justify-center text-white shrink-0">✓</span>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="pop-card-soft rounded-2xl bg-[#FFE5EA] px-4 py-3.5 text-sm font-bold text-[#B81D3A] space-y-1">
                @foreach ($errors->all() as $error)
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-[#FF5470] text-white text-xs flex items-center justify-center shrink-0">!</span>
                        <span>{{ $error }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Two-Stage Journey Progress Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="rounded-2xl border-2 border-ink px-4 py-3 flex items-center gap-3 {{ $physicalDevice ? 'bg-[#D3F9E8]' : 'bg-[#FFD166] shadow-[0_4px_0_#1E1B2E]' }}">
                <div class="w-8 h-8 rounded-xl border-2 border-ink flex items-center justify-center font-extrabold text-sm shrink-0 {{ $physicalDevice ? 'bg-[#06D6A0] text-white' : 'bg-white text-ink' }}">
                    {{ $physicalDevice ? '✓' : '1' }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs md:text-sm font-extrabold truncate text-ink">ผูกบัญชีเข้ากับตัวเครื่อง</div>
                    <div class="text-[11px] font-medium text-ink/70 truncate">
                        {{ $physicalDevice ? 'เชื่อมต่อเป็น '.$physicalDevice->name.' เรียบร้อย' : 'กรอกรหัส 6 หลักจากหน้าจอเครื่อง' }}
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border-2 border-ink px-4 py-3 flex items-center gap-3 {{ ($partnerDevice && ! $partnerDevice->is_virtual) ? 'bg-[#D3F9E8]' : ($physicalDevice ? 'bg-[#E4E1FF] shadow-[0_4px_0_#1E1B2E]' : 'bg-white/70 opacity-75') }}">
                <div class="w-8 h-8 rounded-xl border-2 border-ink flex items-center justify-center font-extrabold text-sm shrink-0 {{ ($partnerDevice && ! $partnerDevice->is_virtual) ? 'bg-[#06D6A0] text-white' : 'bg-white text-ink' }}">
                    {{ ($partnerDevice && ! $partnerDevice->is_virtual) ? '✓' : '2' }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs md:text-sm font-extrabold truncate text-ink">จับคู่กล่องสองฝั่งเข้าด้วยกัน</div>
                    <div class="text-[11px] font-medium text-ink/70 truncate">
                        @if ($partnerDevice && ! $partnerDevice->is_virtual)
                            เชื่อมต่อกับ {{ $partnerDevice->name }} แล้ว
                        @elseif ($physicalDevice)
                            แลกรหัส Box 6 หลักกับคู่ของคุณ
                        @else
                            ทำต่อหลังผูกเครื่องเสร็จ
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if (! $physicalDevice)
            <!-- STAGE 1: Unsynced — Colorful Tactile Claim Card + Illustrated Hardware Screen Guide -->
            <div class="pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#FFE8EC] border-b-2 border-ink px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FF5470] border-2 border-ink flex items-center justify-center text-white shadow-[0_2px_0_#1E1B2E] shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M5.5 9A7 7 0 0118 6.7L19 9M18.5 15A7 7 0 016 17.3L5 15"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-lg md:text-xl font-extrabold text-ink">กรอกรหัส 6 หลักจากหน้าจอเครื่องของคุณ</h2>
                            <p class="text-xs font-medium text-ink/70">เมื่อซิงก์สำเร็จ ไอคอนบนมุมขวาบนของเครื่องจะเปลี่ยนเป็นสีเขียวทันที</p>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6 md:p-8 grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-center">
                    <!-- Left: Tactile 6-Keycap Input Form + QR Scanner -->
                    <form id="claim-form" method="POST" action="{{ route('devices.claim') }}" class="lg:col-span-7 space-y-5">
                        @csrf
                        <input type="hidden" id="pairing_code" name="pairing_code" value="">

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-ink">
                                รหัสเครื่อง 6 หลัก <span class="text-xs font-medium text-ink/55">(สแกน QR หรือกรอกเอง)</span>
                            </span>
                            <button type="button" id="open-qr-scan-btn"
                                    class="keycap-btn w-full sm:w-auto inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#FFD166] hover:bg-[#FFC43D] px-3.5 py-2 text-xs font-extrabold text-ink">
                                <span>📷</span>
                                <span>สแกน QR Code จากหน้าจอกล่อง</span>
                            </button>
                        </div>

                        <div>
                            <div class="grid grid-cols-6 gap-1.5 sm:gap-2.5 max-w-sm" data-code-group="pairing_code">
                                @for ($i = 0; $i < 6; $i++)
                                    <input type="text" inputmode="text" maxlength="1" autocomplete="off"
                                           aria-label="รหัสหลักที่ {{ $i + 1 }}"
                                           class="keycap-slot w-full h-12 sm:h-14 rounded-xl sm:rounded-2xl bg-[#FFFBF4] text-center font-mono text-lg sm:text-2xl font-extrabold uppercase text-ink"
                                           placeholder="•">
                                @endfor
                            </div>
                            <p class="text-xs text-ink/55 mt-2">สแกน QR จากหน้าจอกล่องเพื่อเชื่อมต่ออัตโนมัติ หรือพิมพ์/วางรหัส 6 หลัก</p>
                        </div>

                        <div>
                            <label for="box_name" class="block text-sm font-extrabold text-ink mb-1.5">ตั้งชื่อเรียกกล่องของคุณ</label>
                            <input id="box_name" name="box_name" type="text" value="กล่องของ {{ $user->name }}"
                                   class="w-full max-w-md rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-semibold text-ink focus:bg-[#FFF7D6] focus:outline-none">
                        </div>

                        <button type="submit"
                                class="keycap-btn w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#06D6A0] hover:bg-[#05C090] px-6 py-3.5 text-sm font-extrabold text-ink">
                            <span>ซิงก์บัญชีเข้ากับเครื่องนี้</span>
                            <span>→</span>
                        </button>
                    </form>

                    <!-- Right: Visual Mini Hardware Screen Guide -->
                    <div class="lg:col-span-5 rounded-3xl bg-[#FFF7D6] border-2 border-ink p-5 space-y-4">
                        <div class="text-xs font-extrabold text-ink flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-lg bg-[#FFD166] border border-ink">วิธีดู QR / รหัสบนตัวเครื่อง</span>
                        </div>

                        <!-- Mini Illustrated Missing Box Screen with QR -->
                        <div class="rounded-2xl bg-[#251F3A] border-2 border-ink p-3.5 text-white shadow-inner space-y-3">
                            <div class="flex items-center justify-between border-b border-white/15 pb-2">
                                <span class="text-[11px] font-mono font-bold text-[#FFD166]">♥ MISSING BOX</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-[#FF5470] text-[10px] font-bold text-white ring-2 ring-[#FFD166]">↻ กดตรงนี้</span>
                                    <span class="w-4 h-4 rounded bg-emerald-500/30 border border-emerald-400 inline-block"></span>
                                </div>
                            </div>
                            <div class="rounded-xl bg-[#1A1529] border border-[#FFD166] p-3 flex items-center gap-3">
                                <div class="w-16 h-16 rounded-lg bg-white p-1.5 grid grid-cols-3 gap-0.5 shrink-0">
                                    <span class="bg-ink rounded-[1px]"></span><span class="bg-white"></span><span class="bg-ink rounded-[1px]"></span>
                                    <span class="bg-white"></span><span class="bg-ink rounded-[1px]"></span><span class="bg-white"></span>
                                    <span class="bg-ink rounded-[1px]"></span><span class="bg-white"></span><span class="bg-ink rounded-[1px]"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-[10px] text-sky-300 font-medium">สแกน QR หรือกรอกรหัส</div>
                                    <div class="font-mono text-xl font-extrabold tracking-widest text-[#FFD166]">A7K9P2</div>
                                </div>
                            </div>
                        </div>

                        <ul class="space-y-1.5 text-xs font-medium text-ink/80">
                            <li class="flex items-start gap-2">
                                <span class="font-extrabold text-[#FF5470]">1.</span>
                                <span>ต่อ Wi-Fi ที่ตัวเครื่องให้ขึ้นขีดสัญญาณสีเขียว</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="font-extrabold text-[#FF5470]">2.</span>
                                <span>แตะไอคอน <strong>Sync สีแดง</strong> บนหน้าจอ เครื่องจะสร้าง <strong>QR Code</strong> ให้อัตโนมัติ</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="font-extrabold text-[#FF5470]">3.</span>
                                <span>กดปุ่ม <strong>สแกน QR Code</strong> ด้านซ้ายเพื่อผูกบัญชีทันที</span>
                            </li>
                        </ul>
                    </div>

                    <!-- QR Camera Scanner Modal -->
                    <div id="qr-scanner-modal" class="hidden fixed inset-0 z-50 bg-ink/70 backdrop-blur-sm flex items-center justify-center p-4">
                        <div class="pop-card rounded-3xl bg-white max-w-md w-full max-h-[90vh] overflow-y-auto">
                            <div class="bg-[#FFD166] border-b-2 border-ink px-5 py-3.5 flex items-center justify-between">
                                <div class="font-extrabold text-sm text-ink flex items-center gap-2">
                                    <span>📷</span>
                                    <span>ส่องกล้องไปที่ QR Code บนหน้าจอกล่อง</span>
                                </div>
                                <button type="button" id="close-qr-scan-btn"
                                        class="rounded-xl bg-white border-2 border-ink px-2.5 py-1 text-xs font-extrabold text-ink hover:bg-[#FFE8EC] shrink-0">
                                    ปิด ✕
                                </button>
                            </div>
                            <div class="p-4 sm:p-5 space-y-3">
                                <div id="qr-reader" class="w-full rounded-2xl overflow-hidden border-2 border-ink bg-black min-h-[240px]"></div>
                                <div id="qr-scan-status" class="text-xs font-bold text-center text-ink/75">กำลังเปิดกล้อง...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- CLAIMED WORKSPACE: My Box Ticket + Partner Box / Postcard Composer -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Left (5 cols): My Box Gadget Ticket -->
                <div class="lg:col-span-5 pop-card rounded-3xl overflow-hidden bg-white">
                    <div class="bg-[#FFD166] border-b-2 border-ink px-5 py-4 flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold text-ink/70">กล่องประจำตัวของคุณ</div>
                            <h3 class="text-lg font-extrabold text-ink leading-tight">{{ $physicalDevice->name }}</h3>
                        </div>
                        <span id="device-status-badge"
                              class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-ink text-xs font-extrabold {{ $physicalDevice->isOnline() ? 'bg-[#D3F9E8] text-ink' : 'bg-white text-ink/60' }}">
                            <span id="device-status-dot" class="w-2 h-2 rounded-full {{ $physicalDevice->isOnline() ? 'bg-[#06D6A0]' : 'bg-slate-400' }}"></span>
                            <span id="device-status-text">{{ $physicalDevice->isOnline() ? 'ออนไลน์' : 'ออฟไลน์' }}</span>
                        </span>
                    </div>

                    <div class="p-5 space-y-4">
                        @if ($physicalDevice->box_code)
                            <div class="rounded-2xl bg-[#FFFBF4] border-2 border-ink p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-ink/75">รหัสประจำกล่อง (Box Code)</span>
                                    <button type="button" id="copy-box-btn" onclick="copyBoxCode('{{ $physicalDevice->box_code }}')"
                                            class="keycap-btn rounded-xl bg-[#FFE8EC] hover:bg-[#FFD5DD] px-3 py-1 text-xs font-extrabold text-ink">
                                        คัดลอกรหัส
                                    </button>
                                </div>
                                <div class="grid grid-cols-6 gap-1.5 max-w-[270px] mx-auto py-1">
                                    @foreach (str_split($physicalDevice->box_code) as $ch)
                                        <span class="w-full h-11 rounded-xl bg-white border-2 border-ink shadow-[0_2px_0_#1E1B2E] flex items-center justify-center font-mono text-lg font-extrabold text-ink">{{ $ch }}</span>
                                    @endforeach
                                </div>
                                <p class="text-[11px] text-center text-ink/60">ส่งรหัส 6 หลักนี้ให้คู่ของคุณใช้กรอกเชื่อมกล่องเข้าหากัน</p>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('devices.rename') }}" class="rounded-2xl bg-[#F6F0FF] border-2 border-ink p-3.5 space-y-2">
                            @csrf
                            <label for="rename_box_input" class="block text-xs font-extrabold text-ink">
                                🐶 ชื่อแทนตัวเองบนบอลลูนหัวหมา <span class="font-medium text-ink/60">(เช่น เค้า, บี๋, พี่เจ)</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <input id="rename_box_input" name="box_name" type="text" maxlength="40" value="{{ $physicalDevice->name }}"
                                       class="flex-1 min-w-0 rounded-xl bg-white border-2 border-ink px-3 py-1.5 text-xs font-bold text-ink focus:bg-[#FFF7D6] focus:outline-none"
                                       placeholder="เช่น เค้า, บี๋, เตง">
                                <button type="submit"
                                        class="keycap-btn rounded-xl bg-[#E4D4FF] hover:bg-[#D5BEFF] px-3 py-1.5 text-xs font-extrabold text-ink shrink-0">
                                    บันทึกชื่อ
                                </button>
                            </div>
                        </form>

                        <div class="flex items-center justify-between text-xs font-medium text-ink/70 px-1">
                            <span>สัญญาณล่าสุดจากตัวเครื่อง</span>
                            <span id="device-last-seen" class="font-bold text-ink">{{ $physicalDevice->last_seen_at?->diffForHumans() ?? 'กำลังรอเชื่อมต่อ...' }}</span>
                        </div>

                        <!-- Tucked Danger Action so users never click Unclaim accidentally -->
                        <details class="pt-3 border-t-2 border-dashed border-ink/15 text-xs">
                            <summary class="cursor-pointer font-bold text-ink/55 hover:text-ink select-none">
                                จัดการการเชื่อมต่อเครื่อง
                            </summary>
                            <div class="mt-3 rounded-2xl bg-[#FFF5F7] border border-[#FF5470]/40 p-3.5 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-ink/75">ต้องการย้ายไปผูกกับเครื่องอื่น?</span>
                                <form method="POST" action="{{ route('devices.unclaim') }}" onsubmit="return confirm('ยืนยันยกเลิกซิงก์เครื่องนี้หรือไม่?')">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-xl border-2 border-ink bg-white hover:bg-[#FF5470] hover:text-white px-3 py-1.5 font-bold text-[#B81D3A] transition">
                                        ยกเลิกซิงก์เครื่อง
                                    </button>
                                </form>
                            </div>
                        </details>
                    </div>
                </div>

                <!-- Right (7 cols): Partner Box Pairing OR Love Note Postcard Composer -->
                <div class="lg:col-span-7">
                    @if ($partnerDevice && ! $partnerDevice->is_virtual)
                        <div class="pop-card rounded-3xl overflow-hidden bg-white">
                            <div class="bg-[#E4E1FF] border-b-2 border-ink px-4 sm:px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-2xl bg-[#FF5470] border-2 border-ink flex items-center justify-center text-white text-lg shadow-[0_2px_0_#1E1B2E] shrink-0">
                                        💌
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-bold text-ink/70 truncate">เชื่อมต่อคู่กับ ({{ $partnerDevice->box_code }})</div>
                                        <h3 class="text-lg font-extrabold text-ink leading-tight truncate">
                                            {{ $partnerDevice->name }} · {{ $partnerDevice->user?->name }}
                                        </h3>
                                    </div>
                                </div>

                                <span id="partner-status-badge"
                                      class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-ink text-xs font-extrabold shrink-0 {{ $partnerDevice->isOnline() ? 'bg-[#D3F9E8] text-ink' : 'bg-white text-ink/60' }}">
                                    <span id="partner-status-dot" class="w-2 h-2 rounded-full {{ $partnerDevice->isOnline() ? 'bg-[#06D6A0]' : 'bg-slate-400' }}"></span>
                                    <span id="partner-status-text">{{ $partnerDevice->isOnline() ? 'ออนไลน์' : 'ออฟไลน์' }}</span>
                                </span>
                            </div>

                            <div class="p-4 sm:p-6 space-y-4">
                                <div>
                                    <div class="text-xs font-extrabold text-ink mb-2">เลือกคำอ้อนด่วน หรือพิมพ์ข้อความพิเศษให้น้องหมาคาบจดหมายวิ่งไปบอกแฟน (รองรับภาษาไทย + อังกฤษ)</div>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" onclick="pickNote('{{ addslashes($physicalDevice->name) }} คิดถึงนะ ♥')" class="rounded-full bg-[#FFE8EC] hover:bg-[#FFD1DA] border-2 border-ink px-3 py-1 text-xs font-bold text-ink transition">💗 คิดถึงนะ ♥</button>
                                        <button type="button" onclick="pickNote('{{ addslashes($physicalDevice->name) }} คิดถึงมากกก!! ♥♥♥')" class="rounded-full bg-[#F3E4FF] hover:bg-[#E5CCFF] border-2 border-ink px-3 py-1 text-xs font-bold text-ink transition">⚡ คอมโบคิดถึงมากกก!! ♥♥♥</button>
                                        <button type="button" onclick="pickNote('{{ addslashes($physicalDevice->name) }} ส่งกอดดด! ♥')" class="rounded-full bg-[#D3F9E8] hover:bg-[#B2F2D6] border-2 border-ink px-3 py-1 text-xs font-bold text-ink transition">🤗 ส่งกอดดด!</button>
                                        <button type="button" onclick="pickNote('เหนื่อยมั้ย {{ addslashes($physicalDevice->name) }}คิดถึง ♥')" class="rounded-full bg-[#FFF3C4] hover:bg-[#FFE68C] border-2 border-ink px-3 py-1 text-xs font-bold text-ink transition">☀️ เหนื่อยมั้ย คิดถึงนะ</button>
                                        <button type="button" onclick="pickNote('เลิกงานเจอกันนะ ♥')" class="rounded-full bg-[#E4E1FF] hover:bg-[#D0CBFF] border-2 border-ink px-3 py-1 text-xs font-bold text-ink transition">🏠 เลิกงานเจอกันนะ</button>
                                    </div>
                                </div>

                                <form method="POST" action="{{ route('devices.box-send') }}" class="space-y-3">
                                    @csrf
                                    <div class="space-y-2.5">
                                        <input id="love-note-input" name="message" type="text" maxlength="120" value="{{ $physicalDevice->name }} คิดถึงนะ ♥"
                                               class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-3 text-sm font-semibold text-ink focus:bg-[#FFF7D6] focus:outline-none"
                                               placeholder="พิมพ์ข้อความสั้นๆ ภาษาไทยหรืออังกฤษให้น้องหมาวิ่งไปบอก...">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <button type="submit" name="kind" value="missing"
                                                    class="keycap-btn w-full inline-flex items-center justify-center gap-1.5 rounded-2xl bg-[#FF5470] hover:bg-[#FF3D5E] px-4 py-3 text-sm font-extrabold text-white">
                                                ♥ ส่ง Missing
                                            </button>
                                            <button type="submit" name="kind" value="power_missing"
                                                    class="keycap-btn w-full inline-flex items-center justify-center gap-1.5 rounded-2xl bg-[#6C5CE7] hover:bg-[#5B4BC4] px-4 py-3 text-sm font-extrabold text-white">
                                                ⚡ Power Missing
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <div class="pt-3 border-t-2 border-dashed border-ink/15 flex flex-wrap items-center justify-between gap-2 text-xs text-ink/65">
                                    <span>ติดต่อล่าสุดของอีกฝ่าย: <strong id="partner-last-seen" class="text-ink">{{ $partnerDevice->last_seen_at?->diffForHumans() ?? 'รอสัญญาณ...' }}</strong></span>
                                    <form method="POST" action="{{ route('devices.unpair-box') }}" onsubmit="return confirm('ต้องการยกเลิกการจับคู่ระหว่างกล่องทั้งสองหรือไม่?')">
                                        @csrf
                                        <button type="submit" class="font-bold text-[#B81D3A] hover:underline">
                                            ยกเลิกคู่กล่องนี้
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Not Paired Yet: Enter Partner's 6-Char Box Code -->
                        <div class="pop-card rounded-3xl overflow-hidden bg-white">
                            <div class="bg-[#E4E1FF] border-b-2 border-ink px-4 sm:px-6 py-4">
                                <div class="text-[11px] font-bold text-ink/70">ขั้นตอนที่ 2 — จับคู่กล่องเข้าหากัน</div>
                                <h3 class="text-lg font-extrabold text-ink">กรอกรหัส Box 6 หลักของคู่ของคุณ</h3>
                            </div>

                            <form method="POST" action="{{ route('devices.pair-box') }}" class="p-4 sm:p-6 space-y-5">
                                @csrf
                                <input type="hidden" id="partner_box_code" name="partner_box_code" value="">

                                <p class="text-sm text-ink/75 leading-relaxed">
                                    ให้อีกฝ่ายผูกบัญชีเข้ากับเครื่องของเขาก่อน จากนั้นนำ <strong>รหัสประจำกล่อง (Box Code) 6 หลัก</strong> ของเขามากรอกด้านล่าง เมื่อเชื่อมกันแล้วจะกดปุ่มสวิตช์ส่งหัวใจหากันได้ทันที
                                </p>

                                <div class="grid grid-cols-6 gap-1.5 sm:gap-2.5 max-w-sm" data-code-group="partner_box_code">
                                    @for ($i = 0; $i < 6; $i++)
                                        <input type="text" inputmode="text" maxlength="1" autocomplete="off"
                                               aria-label="รหัสกล่องคู่หลักที่ {{ $i + 1 }}"
                                               class="keycap-slot w-full h-12 sm:h-14 rounded-xl sm:rounded-2xl bg-[#FFFBF4] text-center font-mono text-lg sm:text-2xl font-extrabold uppercase text-ink"
                                               placeholder="•">
                                    @endfor
                                </div>

                                <button type="submit"
                                        class="keycap-btn w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-[#6C5CE7] hover:bg-[#5B4BC4] px-6 py-3 text-sm font-extrabold text-white">
                                    <span>เชื่อมกล่องทั้งสองเข้าด้วยกัน</span>
                                    <span>💞</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Colorful Weather & Air Quality Card (Clean Presets up front, Raw Coordinates neatly tucked!) -->
            <div class="pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#D9F4FF] border-b-2 border-ink px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-[#FFD166] border-2 border-ink flex items-center justify-center text-xl shadow-[0_2px_0_#1E1B2E]">🌤️</span>
                        <div>
                            <div class="text-[11px] font-bold text-ink/65">สภาพอากาศและฝุ่นบนหน้าจอเครื่อง</div>
                            <h3 class="text-base md:text-lg font-extrabold text-ink">
                                พื้นที่ปัจจุบัน: <span id="env-location-name" class="underline decoration-[#FF5470] decoration-2 underline-offset-4">{{ $physicalDevice->location_name ?? 'ตรวจจับอัตโนมัติตามสัญญาณเน็ต' }}</span>
                            </h3>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="rounded-2xl bg-[#FFF3C4] border-2 border-ink px-3.5 py-1.5 text-xs font-bold">
                            🌡️ <span id="env-temp" class="font-extrabold">{{ $physicalDevice->env_temperature_c !== null ? number_format($physicalDevice->env_temperature_c, 1).' °C' : '--' }}</span>
                        </div>
                        <div class="rounded-2xl bg-[#D3F9E8] border-2 border-ink px-3.5 py-1.5 text-xs font-bold">
                            🍃 PM2.5 <span id="env-pm25" class="font-extrabold">{{ $physicalDevice->env_pm25 !== null ? number_format($physicalDevice->env_pm25, 1) : '--' }}</span>
                        </div>
                        <div class="rounded-2xl bg-[#E4E1FF] border-2 border-ink px-3.5 py-1.5 text-xs font-bold">
                            AQI <span id="env-aqi" class="font-extrabold">{{ $physicalDevice->env_us_aqi ?? '--' }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-4 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-ink/70 mr-1">เปลี่ยนจังหวัดด่วน:</span>
                        <button type="button" onclick="applyPreset('Bangkok', 13.7563, 100.5018)" class="rounded-full bg-[#FFFBF4] hover:bg-[#FFD166] border-2 border-ink px-3.5 py-1 text-xs font-bold text-ink transition">กรุงเทพฯ</button>
                        <button type="button" onclick="applyPreset('Chiang Mai', 18.7883, 98.9853)" class="rounded-full bg-[#FFFBF4] hover:bg-[#FFD166] border-2 border-ink px-3.5 py-1 text-xs font-bold text-ink transition">เชียงใหม่</button>
                        <button type="button" onclick="applyPreset('Phuket', 7.8804, 98.3923)" class="rounded-full bg-[#FFFBF4] hover:bg-[#FFD166] border-2 border-ink px-3.5 py-1 text-xs font-bold text-ink transition">ภูเก็ต</button>
                        <button type="button" onclick="applyPreset('Khon Kaen', 16.4419, 102.8359)" class="rounded-full bg-[#FFFBF4] hover:bg-[#FFD166] border-2 border-ink px-3.5 py-1 text-xs font-bold text-ink transition">ขอนแก่น</button>
                        <button type="button" onclick="applyPreset('Chonburi', 13.3611, 100.9847)" class="rounded-full bg-[#FFFBF4] hover:bg-[#FFD166] border-2 border-ink px-3.5 py-1 text-xs font-bold text-ink transition">ชลบุรี</button>
                        <button type="button" onclick="useBrowserGps()" class="keycap-btn rounded-full bg-[#06D6A0] hover:bg-[#05C090] px-3.5 py-1 text-xs font-extrabold text-ink">📍 ใช้พิกัดปัจจุบัน (GPS)</button>
                    </div>

                    <details class="text-xs">
                        <summary class="cursor-pointer font-bold text-ink/60 hover:text-ink select-none">
                            กำหนดชื่อพื้นที่หรือพิกัดละติจูด/ลองจิจูดด้วยตัวเอง
                        </summary>
                        <form id="location-form" method="POST" action="{{ route('devices.location') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end mt-3 pt-3 border-t-2 border-dashed border-ink/15">
                            @csrf
                            <div>
                                <label for="location_name" class="block text-xs font-bold text-ink mb-1">ชื่อพื้นที่ (ภาษาอังกฤษสำหรับจอ)</label>
                                <input id="location_name" name="location_name" type="text" required value="{{ old('location_name', $physicalDevice->location_name ?? 'Bangkok') }}"
                                       class="w-full rounded-xl bg-[#FFFBF4] border-2 border-ink px-3 py-2 text-xs font-semibold text-ink">
                            </div>
                            <div>
                                <label for="latitude" class="block text-xs font-bold text-ink mb-1">ละติจูด (Latitude)</label>
                                <input id="latitude" name="latitude" type="number" step="0.000001" required value="{{ old('latitude', $physicalDevice->latitude ?? 13.7563) }}"
                                       class="w-full rounded-xl bg-[#FFFBF4] border-2 border-ink px-3 py-2 text-xs font-mono text-ink">
                            </div>
                            <div>
                                <label for="longitude" class="block text-xs font-bold text-ink mb-1">ลองจิจูด (Longitude)</label>
                                <input id="longitude" name="longitude" type="number" step="0.000001" required value="{{ old('longitude', $physicalDevice->longitude ?? 100.5018) }}"
                                       class="w-full rounded-xl bg-[#FFFBF4] border-2 border-ink px-3 py-2 text-xs font-mono text-ink">
                            </div>
                            <button type="submit" class="keycap-btn rounded-xl bg-[#FFD166] px-4 py-2 text-xs font-extrabold text-ink">
                                บันทึกพื้นที่
                            </button>
                        </form>
                    </details>
                </div>
            </div>

            <!-- Device Settings & Gold Alert Remote Control (2-way Sync with ESP32!) -->
            @php
                $s = $deviceSettings ?? [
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
                $tzPresets = [
                    0 => 'BKK+7 (Bangkok)',
                    1 => 'TYO+9 (Tokyo)',
                    2 => 'SIN+8 (SG / HK)',
                    3 => 'DXB+4 (Dubai)',
                    4 => 'IND+5.5 (India)',
                    5 => 'PAR+1 (Paris)',
                    6 => 'LON+0 (London)',
                    7 => 'NYC-5 (New York)',
                    8 => 'LAX-8 (Los Angeles)',
                    9 => 'SYD+10 (Sydney)',
                    10 => 'ICN+9 (Seoul)',
                    11 => 'UTC+0 (UTC)',
                ];
            @endphp
            <div class="pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#FFE8EC] border-b-2 border-ink px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-2xl bg-[#FFD166] border-2 border-ink flex items-center justify-center text-xl shadow-[0_2px_0_#1E1B2E] shrink-0">⚙️</span>
                        <div>
                            <div class="text-[11px] font-bold text-ink/65">ซิงก์อัตโนมัติ 2 ทางระหว่างหน้าเว็บกับตัวเครื่อง Missing Box</div>
                            <h3 class="text-base md:text-lg font-extrabold text-ink">ตั้งค่าแจ้งเตือนราคาทอง · ภาษา · เวลา · หน้าจอ</h3>
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white border-2 border-ink text-xs font-extrabold text-ink">
                        ซิงก์เวอร์ชัน #<span id="settings-version-badge">{{ $settingsVersion ?? 0 }}</span>
                    </span>
                </div>

                <form method="POST" action="{{ route('devices.settings') }}" class="p-4 sm:p-6 space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Gold Alert Box (7 cols) -->
                        <div class="lg:col-span-7 rounded-2xl bg-[#FFF7D6] border-2 border-ink p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-sm font-extrabold text-ink flex items-center gap-2">
                                    <span>🪙 แจ้งเตือนราคาทอง HSH 96.5%</span>
                                </div>
                                <label class="inline-flex items-center gap-2 cursor-pointer rounded-full bg-white border-2 border-ink px-3 py-1 text-xs font-extrabold">
                                    <input type="checkbox" id="gold_alert_enabled" name="gold_alert_enabled" value="1"
                                           {{ !empty($s['gold_alert_enabled']) ? 'checked' : '' }}
                                           class="w-4 h-4 accent-[#FF5470]">
                                    <span>เปิดกระพริบแจ้งเตือน</span>
                                </label>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <div>
                                    <label for="gold_alert_side" class="block text-[11px] font-bold text-ink/75 mb-1">ราคาอ้างอิง</label>
                                    <select id="gold_alert_side" name="gold_alert_side" onchange="updateGoldPreview()"
                                            class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-bold text-ink">
                                        <option value="0" {{ (int) $s['gold_alert_side'] === 0 ? 'selected' : '' }}>ขายออก (SELL)</option>
                                        <option value="1" {{ (int) $s['gold_alert_side'] === 1 ? 'selected' : '' }}>รับซื้อ (BUY)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="gold_alert_dir" class="block text-[11px] font-bold text-ink/75 mb-1">เงื่อนไข</label>
                                    <select id="gold_alert_dir" name="gold_alert_dir" onchange="updateGoldPreview()"
                                            class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-bold text-ink">
                                        <option value="0" {{ (int) $s['gold_alert_dir'] === 0 ? 'selected' : '' }}>ขึ้นแตะ (>= +)</option>
                                        <option value="1" {{ (int) $s['gold_alert_dir'] === 1 ? 'selected' : '' }}>ลงแตะ (<= -)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="gold_alert_base" class="block text-[11px] font-bold text-ink/75 mb-1">ราคาตั้งต้น (บาท)</label>
                                    <input id="gold_alert_base" name="gold_alert_base" type="number" min="0" max="500000" step="50"
                                           value="{{ (int) ($s['gold_alert_base'] ?: 55000) }}" oninput="updateGoldPreview()"
                                           class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-mono font-bold text-ink">
                                </div>
                                <div>
                                    <label for="gold_alert_pct" class="block text-[11px] font-bold text-ink/75 mb-1">ขยับ (%)</label>
                                    <input id="gold_alert_pct" name="gold_alert_pct" type="number" min="0" max="100" step="0.1"
                                           value="{{ number_format((float) $s['gold_alert_pct'], 1, '.', '') }}" oninput="updateGoldPreview()"
                                           class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-mono font-bold text-ink">
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-white/80 rounded-xl border border-ink/25 px-3 py-2">
                                <span class="text-ink/75">เมื่อถึงเป้าหมาย LED และกรอบจอเครื่องจะกระพริบเตือนทันที</span>
                                <span class="font-extrabold text-[#B81D3A]">เป้าหมาย: <span id="gold-target-preview">--</span> บาท</span>
                            </div>
                        </div>

                        <!-- Display, Language & Timezones (5 cols) -->
                        <div class="lg:col-span-5 rounded-2xl bg-[#F6F0FF] border-2 border-ink p-4 space-y-3">
                            <div class="text-sm font-extrabold text-ink">🖥️ หน้าจอ · ภาษา · โซนเวลา</div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="ui_lang" class="block text-[11px] font-bold text-ink/75 mb-1">ภาษาบนจอ</label>
                                    <select id="ui_lang" name="ui_lang"
                                            class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-bold text-ink">
                                        <option value="th" {{ $s['ui_lang'] === 'th' ? 'selected' : '' }}>🇹🇭 ภาษาไทย (TH)</option>
                                        <option value="en" {{ $s['ui_lang'] === 'en' ? 'selected' : '' }}>🇬🇧 English (EN)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="disp_rot" class="block text-[11px] font-bold text-ink/75 mb-1">การวางจอ</label>
                                    <select id="disp_rot" name="disp_rot"
                                            class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-bold text-ink">
                                        <option value="1" {{ (int) $s['disp_rot'] === 1 ? 'selected' : '' }}>ปกติ (0°)</option>
                                        <option value="3" {{ (int) $s['disp_rot'] === 3 ? 'selected' : '' }}>กลับหัว (180°)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="tz1_idx" class="block text-[11px] font-bold text-ink/75 mb-1">เวลาหลัก (Clock 1)</label>
                                    <select id="tz1_idx" name="tz1_idx"
                                            class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-bold text-ink">
                                        @foreach ($tzPresets as $idx => $label)
                                            <option value="{{ $idx }}" {{ (int) $s['tz1_idx'] === $idx ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="tz2_idx" class="block text-[11px] font-bold text-ink/75 mb-1">เวลารอง (Clock 2)</label>
                                    <select id="tz2_idx" name="tz2_idx"
                                            class="w-full rounded-xl bg-white border-2 border-ink px-2.5 py-2 text-xs font-bold text-ink">
                                        <option value="-1" {{ (int) $s['tz2_idx'] === -1 ? 'selected' : '' }}>ปิด (OFF)</option>
                                        @foreach ($tzPresets as $idx => $label)
                                            <option value="{{ $idx }}" {{ (int) $s['tz2_idx'] === $idx ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs text-ink/60">แก้บนหน้าจอเครื่องโดยตรงก็ซิงก์กลับมาที่เว็บนี้เช่นกัน</span>
                        <button type="submit"
                                class="keycap-btn w-full sm:w-auto text-center rounded-2xl bg-[#06D6A0] hover:bg-[#05C090] px-5 py-2.5 text-sm font-extrabold text-ink">
                            บันทึกและซิงก์ไปยังตัวเครื่อง ✓
                        </button>
                    </div>
                </form>
            </div>

            <!-- Postcard Timeline (Recent Heart Messages with Exact Send/Receive Timestamps) -->
            <div class="pop-card rounded-3xl overflow-hidden bg-white">
                <div class="bg-[#FFF3C4] border-b-2 border-ink px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="text-lg">📮</span>
                        <h3 class="text-base font-extrabold text-ink">ประวัติการส่ง-รับความคิดถึง (เวลาไทย)</h3>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-extrabold">
                        <span class="px-2.5 py-1 rounded-full bg-white border-2 border-ink text-ink">
                            วันนี้ <span id="history-today-count">{{ $todayCount ?? 0 }}</span> ครั้ง
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-[#FFE8EC] border-2 border-ink text-ink">
                            ทั้งหมด <span id="history-total-count">{{ $totalCount ?? 0 }}</span> ครั้ง
                        </span>
                    </div>
                </div>

                <div id="messages-feed" class="p-4 sm:p-5 space-y-2.5">
                    @forelse ($messages as $msg)
                        @php
                            $isPower = ($msg->kind ?? 'missing') === 'power_missing';
                            $kindBadge = $isPower ? '⚡ Power Missing' : '♥ Missing';
                            $kindCls = $isPower ? 'bg-[#E4E1FF] text-[#4C1D95]' : 'bg-[#FFE8EC] text-[#B81D3A]';
                            $sentStr = $msg->created_at?->timezone('Asia/Bangkok')->format('d/m H:i');
                            $recvStr = $msg->read_at?->timezone('Asia/Bangkok')->format('H:i');
                            $delivStr = $msg->delivered_at?->timezone('Asia/Bangkok')->format('H:i');
                            $statusLabel = $msg->status === 'read'
                                ? 'รับแล้ว '.($recvStr ?: '').' ✓'
                                : ($msg->status === 'delivered' ? 'ถึงหน้าจอ '.($delivStr ?: '').' · รอกดรับ...' : 'กำลังส่ง...');
                            $statusCls = $msg->status === 'read'
                                ? 'bg-[#D3F9E8] text-ink'
                                : ($msg->status === 'delivered' ? 'bg-[#FFF3C4] text-ink' : 'bg-[#FFE8EC] text-[#B81D3A]');
                        @endphp
                        <div class="rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl {{ $isPower ? 'bg-[#E4E1FF]' : 'bg-[#FFE8EC]' }} border-2 border-ink flex items-center justify-center text-base shrink-0">
                                    {{ $isPower ? '⚡' : '💌' }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs font-extrabold text-ink">
                                        <span class="px-2 py-0.5 rounded-full border border-ink/40 {{ $kindCls }}">{{ $kindBadge }}</span>
                                        <span>{{ $msg->senderDevice->name }} <span class="text-[#FF5470]">→</span> {{ $msg->recipientDevice->name }}</span>
                                        <span class="font-mono font-semibold text-ink/55">ส่ง {{ $sentStr }}</span>
                                    </div>
                                    <div class="text-sm font-medium text-ink/85 break-words mt-0.5">{{ $msg->message_text }}</div>
                                </div>
                            </div>

                            <span class="px-3 py-1 rounded-full border-2 border-ink text-xs font-extrabold shrink-0 {{ $statusCls }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                    @empty
                        <div class="rounded-2xl border-2 border-dashed border-ink/20 bg-[#FFFBF4] py-8 px-4 text-center space-y-1">
                            <div class="text-2xl">💌</div>
                            <div class="text-sm font-bold text-ink">ยังไม่มีโปสการ์ดในสมุดบันทึก</div>
                            <div class="text-xs text-ink/60">ลองกดสวิตช์บนตัวเครื่อง Missing Box หรือส่งข้อความจากด้านบนดูสิ!</div>
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    </main>
</div>

@if (! $physicalDevice)
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
@endif
<script>
    const initialClaimed = {{ $physicalDevice ? 'true' : 'false' }};
    const initialPaired = {{ ($partnerDevice && ! $partnerDevice->is_virtual) ? 'true' : 'false' }};
    const prefillPairCode = @json($prefillPairCode ?? '');

    // Interactive 6-slot mechanical keycap inputs
    document.querySelectorAll('[data-code-group]').forEach(group => {
        const targetId = group.getAttribute('data-code-group');
        const hiddenInput = document.getElementById(targetId);
        const slots = Array.from(group.querySelectorAll('input'));

        function syncHidden() {
            if (hiddenInput) {
                hiddenInput.value = slots.map(s => s.value).join('').toUpperCase();
            }
        }

        slots.forEach((slot, idx) => {
            slot.addEventListener('input', e => {
                const clean = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                e.target.value = clean.slice(-1);
                syncHidden();
                if (e.target.value && idx < slots.length - 1) {
                    slots[idx + 1].focus();
                    slots[idx + 1].select();
                }
            });

            slot.addEventListener('keydown', e => {
                if (e.key === 'Backspace' && !slot.value && idx > 0) {
                    slots[idx - 1].focus();
                    slots[idx - 1].value = '';
                    syncHidden();
                } else if (e.key === 'ArrowLeft' && idx > 0) {
                    slots[idx - 1].focus();
                } else if (e.key === 'ArrowRight' && idx < slots.length - 1) {
                    slots[idx + 1].focus();
                }
            });

            slot.addEventListener('paste', e => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData)
                    .getData('text')
                    .toUpperCase()
                    .replace(/[^A-Z0-9]/g, '')
                    .slice(0, slots.length);
                pasted.split('').forEach((ch, offset) => {
                    if (slots[offset]) slots[offset].value = ch;
                });
                syncHidden();
                const focusIdx = Math.min(pasted.length, slots.length - 1);
                if (slots[focusIdx]) slots[focusIdx].focus();
            });
        });
    });

    function fillPairingSlots(code) {
        const clean = String(code || '').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 6);
        const group = document.querySelector('[data-code-group="pairing_code"]');
        const hidden = document.getElementById('pairing_code');
        if (!group || !hidden) return false;
        const slots = Array.from(group.querySelectorAll('input'));
        slots.forEach((s, i) => { s.value = clean[i] || ''; });
        hidden.value = clean;
        return clean.length === 6;
    }

    function extractPairCode(rawText) {
        const text = String(rawText || '').trim();
        try {
            const u = new URL(text);
            const param = u.searchParams.get('pair') || u.searchParams.get('code') || '';
            const c = param.toUpperCase().replace(/[^A-Z0-9]/g, '');
            if (/^[A-Z0-9]{6}$/.test(c)) return c;
        } catch (e) {}
        const match = text.toUpperCase().match(/\b([A-Z0-9]{6})\b/);
        return match ? match[1] : '';
    }

    if (prefillPairCode && !initialClaimed) {
        fillPairingSlots(prefillPairCode);
    }

    (function initQrScanner() {
        const openBtn = document.getElementById('open-qr-scan-btn');
        const closeBtn = document.getElementById('close-qr-scan-btn');
        const modal = document.getElementById('qr-scanner-modal');
        const statusEl = document.getElementById('qr-scan-status');
        const claimForm = document.getElementById('claim-form');
        if (!openBtn || !modal) return;

        let html5Qr = null;
        let scanning = false;

        async function stopScanner() {
            if (html5Qr && scanning) {
                try {
                    await html5Qr.stop();
                    await html5Qr.clear();
                } catch (e) {}
            }
            scanning = false;
            modal.classList.add('hidden');
        }

        async function onScanSuccess(decodedText) {
            const code = extractPairCode(decodedText);
            if (!code) {
                if (statusEl) statusEl.textContent = 'ไม่พบรหัส 6 หลักใน QR นี้ ลองส่องใหม่อีกครั้ง';
                return;
            }
            if (statusEl) statusEl.textContent = `พบรหัส ${code} กำลังเชื่อมต่อ...`;
            await stopScanner();
            if (fillPairingSlots(code) && claimForm) {
                claimForm.submit();
            }
        }

        openBtn.addEventListener('click', async () => {
            modal.classList.remove('hidden');
            if (typeof Html5Qrcode === 'undefined') {
                if (statusEl) statusEl.textContent = 'โหลดตัวสแกน QR ไม่สำเร็จ กรุณาเช็กอินเทอร์เน็ตหรือกรอกรหัส 6 หลัก';
                return;
            }
            if (statusEl) statusEl.textContent = 'กำลังเปิดกล้อง...';
            html5Qr = new Html5Qrcode('qr-reader');
            const qrBoxSize = Math.min(220, Math.max(160, Math.floor(window.innerWidth * 0.6)));
            const cfg = { fps: 10, qrbox: { width: qrBoxSize, height: qrBoxSize } };
            try {
                await html5Qr.start({ facingMode: 'environment' }, cfg, onScanSuccess, () => {});
                scanning = true;
                if (statusEl) statusEl.textContent = 'ส่องกล้องให้ QR Code อยู่ภายในกรอบ';
            } catch (err) {
                try {
                    const cams = await Html5Qrcode.getCameras();
                    if (cams && cams.length) {
                        await html5Qr.start(cams[0].id, cfg, onScanSuccess, () => {});
                        scanning = true;
                        if (statusEl) statusEl.textContent = 'ส่องกล้องให้ QR Code อยู่ภายในกรอบ';
                        return;
                    }
                } catch (e2) {}
                if (statusEl) statusEl.textContent = 'ไม่สามารถเปิดกล้องได้ กรุณาอนุญาตการใช้กล้องหรือกรอกรหัส 6 หลักแทน';
            }
        });

        if (closeBtn) closeBtn.addEventListener('click', stopScanner);
        modal.addEventListener('click', e => {
            if (e.target === modal) stopScanner();
        });
    })();

    function copyBoxCode(code) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(code).then(() => {
            const btn = document.getElementById('copy-box-btn');
            if (!btn) return;
            const prev = btn.textContent;
            btn.textContent = 'คัดลอกแล้ว ✓';
            btn.classList.replace('bg-[#FFE8EC]', 'bg-[#D3F9E8]');
            setTimeout(() => {
                btn.textContent = prev;
                btn.classList.replace('bg-[#D3F9E8]', 'bg-[#FFE8EC]');
            }, 1800);
        });
    }

    function pickNote(text) {
        const inp = document.getElementById('love-note-input');
        if (inp) {
            inp.value = text;
            inp.focus();
        }
    }

    function applyPreset(name, lat, lon) {
        const f = document.getElementById('location-form');
        if (!f) return;
        document.getElementById('location_name').value = name;
        document.getElementById('latitude').value = lat;
        document.getElementById('longitude').value = lon;
        f.submit();
    }

    function useBrowserGps() {
        if (!navigator.geolocation) {
            alert('เบราว์เซอร์นี้ไม่รองรับการระบุตำแหน่ง GPS');
            return;
        }
        navigator.geolocation.getCurrentPosition(pos => {
            document.getElementById('location_name').value = 'My Area (GPS)';
            document.getElementById('latitude').value = pos.coords.latitude.toFixed(6);
            document.getElementById('longitude').value = pos.coords.longitude.toFixed(6);
            document.getElementById('location-form').submit();
        }, () => {
            alert('ไม่สามารถเข้าถึงตำแหน่ง GPS ของเบราว์เซอร์ได้');
        });
    }

    function statusMeta(msg) {
        if (msg.status === 'read') {
            return { label: `รับแล้ว ${msg.read_hm || ''} ✓`.trim(), cls: 'bg-[#D3F9E8] text-ink' };
        }
        if (msg.status === 'delivered') {
            return { label: `ถึงหน้าจอ ${msg.delivered_hm || ''} · รอกดรับ...`, cls: 'bg-[#FFF3C4] text-ink' };
        }
        return { label: 'กำลังส่ง...', cls: 'bg-[#FFE8EC] text-[#B81D3A]' };
    }

    function updateGoldPreview() {
        const baseEl = document.getElementById('gold_alert_base');
        const pctEl = document.getElementById('gold_alert_pct');
        const dirEl = document.getElementById('gold_alert_dir');
        const outEl = document.getElementById('gold-target-preview');
        if (!baseEl || !pctEl || !dirEl || !outEl) return;
        const base = Number(baseEl.value || 0);
        const pct = Number(pctEl.value || 0);
        const dir = Number(dirEl.value || 0);
        if (base <= 0) {
            outEl.textContent = '--';
            return;
        }
        const mult = dir === 0 ? (1 + pct / 100) : (1 - pct / 100);
        const tgt = Math.max(1, Math.round(base * mult));
        outEl.textContent = tgt.toLocaleString('en-US');
    }
    updateGoldPreview();

    async function refreshState() {
        try {
            const res = await fetch('{{ route('dashboard.state') }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();

            if (Boolean(data.claimed) !== initialClaimed || Boolean(data.paired) !== initialPaired) {
                window.location.reload();
                return;
            }

            if (!initialClaimed) return;

            const badge = document.getElementById('device-status-badge');
            const dot = document.getElementById('device-status-dot');
            const txt = document.getElementById('device-status-text');
            const seen = document.getElementById('device-last-seen');
            if (badge && dot && txt) {
                txt.textContent = data.physical_online ? 'ออนไลน์' : 'ออฟไลน์';
                badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-ink text-xs font-extrabold ' +
                    (data.physical_online ? 'bg-[#D3F9E8] text-ink' : 'bg-white text-ink/60');
                dot.className = 'w-2 h-2 rounded-full ' + (data.physical_online ? 'bg-[#06D6A0]' : 'bg-slate-400');
            }
            if (seen) seen.textContent = data.physical_last_seen || 'กำลังรอเชื่อมต่อ...';

            const pBadge = document.getElementById('partner-status-badge');
            const pDot = document.getElementById('partner-status-dot');
            const pTxt = document.getElementById('partner-status-text');
            const pSeen = document.getElementById('partner-last-seen');
            if (pBadge && pDot && pTxt && data.partner_online !== null) {
                pTxt.textContent = data.partner_online ? 'ออนไลน์' : 'ออฟไลน์';
                pBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-ink text-xs font-extrabold ' +
                    (data.partner_online ? 'bg-[#D3F9E8] text-ink' : 'bg-white text-ink/60');
                pDot.className = 'w-2 h-2 rounded-full ' + (data.partner_online ? 'bg-[#06D6A0]' : 'bg-slate-400');
            }
            if (pSeen) pSeen.textContent = data.partner_last_seen || 'รอสัญญาณ...';

            if (data.environment) {
                const locEl = document.getElementById('env-location-name');
                const tEl = document.getElementById('env-temp');
                const pEl = document.getElementById('env-pm25');
                const aEl = document.getElementById('env-aqi');
                if (locEl) locEl.textContent = data.environment.location || 'ตรวจจับอัตโนมัติตามสัญญาณเน็ต';
                if (tEl) tEl.textContent = data.environment.temp_c !== null ? `${Number(data.environment.temp_c).toFixed(1)} °C` : '--';
                if (pEl) pEl.textContent = data.environment.pm25 !== null ? `${Number(data.environment.pm25).toFixed(1)}` : '--';
                if (aEl) aEl.textContent = data.environment.aqi !== null ? data.environment.aqi : '--';
            }

            const verEl = document.getElementById('settings-version-badge');
            if (verEl && typeof data.settings_version === 'number') {
                verEl.textContent = data.settings_version;
            }
            const tCntEl = document.getElementById('history-today-count');
            const totCntEl = document.getElementById('history-total-count');
            if (tCntEl && typeof data.today_count === 'number') tCntEl.textContent = data.today_count;
            if (totCntEl && typeof data.total_count === 'number') totCntEl.textContent = data.total_count;

            const feed = document.getElementById('messages-feed');
            if (!feed) return;
            if (!data.messages.length) {
                feed.innerHTML = `
                    <div class="rounded-2xl border-2 border-dashed border-ink/20 bg-[#FFFBF4] py-8 px-4 text-center space-y-1">
                        <div class="text-2xl">💌</div>
                        <div class="text-sm font-bold text-ink">ยังไม่มีโปสการ์ดในสมุดบันทึก</div>
                        <div class="text-xs text-ink/60">ลองกดสวิตช์บนตัวเครื่อง Missing Box หรือส่งข้อความจากด้านบนดูสิ!</div>
                    </div>
                `;
                return;
            }

            feed.innerHTML = data.messages.map(msg => {
                const st = statusMeta(msg);
                const isPower = msg.kind === 'power_missing';
                const kindBadge = isPower ? '⚡ Power Missing' : '♥ Missing';
                const kindCls = isPower ? 'bg-[#E4E1FF] text-[#4C1D95]' : 'bg-[#FFE8EC] text-[#B81D3A]';
                const sentLabel = `${msg.sent_date ? msg.sent_date + ' ' : ''}${msg.sent_hm || (msg.created_at || '').slice(0, 5)}`;
                return `
                    <div class="rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl ${isPower ? 'bg-[#E4E1FF]' : 'bg-[#FFE8EC]'} border-2 border-ink flex items-center justify-center text-base shrink-0">${isPower ? '⚡' : '💌'}</span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5 text-xs font-extrabold text-ink">
                                    <span class="px-2 py-0.5 rounded-full border border-ink/40 ${kindCls}">${kindBadge}</span>
                                    <span>${escapeHtml(msg.from_name)} <span class="text-[#FF5470]">→</span> ${escapeHtml(msg.to_name)}</span>
                                    <span class="font-mono font-semibold text-ink/55">ส่ง ${escapeHtml(sentLabel)}</span>
                                </div>
                                <div class="text-sm font-medium text-ink/85 break-words mt-0.5">${escapeHtml(msg.text)}</div>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full border-2 border-ink text-xs font-extrabold shrink-0 ${st.cls}">
                            ${escapeHtml(st.label)}
                        </span>
                    </div>
                `;
            }).join('');
        } catch (e) {}
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    setInterval(refreshState, 2500);
</script>
@endsection
