@extends('layouts.app')

@section('title', 'เข้าสู่ระบบ — Missing Box')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-6 sm:py-10">
    <div class="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <!-- Left Colorful Brand Story Card -->
        <div class="order-2 lg:order-1 lg:col-span-6 pop-card rounded-3xl bg-[#FFE8EC] p-5 sm:p-7 md:p-8 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-[#FFD166] border-2 border-ink opacity-80"></div>
            <div class="absolute -left-6 -bottom-8 w-28 h-28 rounded-full bg-[#A8F5DC] border-2 border-ink opacity-80"></div>

            <div class="relative z-10 space-y-4">
                <div class="inline-flex items-center gap-2 rounded-full bg-white border-2 border-ink px-3.5 py-1 text-xs font-bold shadow-[0_2px_0_#1E1B2E]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#FF5470]"></span>
                    <span>Missing Box Desk Companion</span>
                </div>

                <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold leading-tight tracking-tight text-ink">
                    ส่งความคิดถึงข้ามโต๊ะ<br>
                    <span class="inline-block bg-[#FFD166] px-2.5 py-0.5 rounded-xl border-2 border-ink mt-1">ด้วยการกดปุ่มเดียว</span>
                </h1>

                <p class="text-sm md:text-base text-ink/75 leading-relaxed">
                    เชื่อมกล่องตั้งโต๊ะของคุณเข้ากับคนพิเศษ เมื่อกดสวิตช์บนตัวเครื่อง ซองจดหมายจะเด้งขึ้นบนหน้าจอของอีกฝ่ายทันที พร้อมดูเวลา สภาพอากาศ และราคาทองคำในที่เดียว
                </p>
            </div>

            <!-- Hand-crafted SVG Illustration of the Physical Missing Box Pair -->
            <div class="relative z-10 my-6 flex items-center justify-center">
                <svg class="w-full max-w-[300px] drop-shadow-[0_6px_0_rgba(30,27,46,0.18)]" viewBox="0 0 320 150" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Box Left (Sunny/Mint) -->
                    <rect x="28" y="20" width="22" height="12" rx="4" fill="#FF5470" stroke="#1E1B2E" stroke-width="2.5"/>
                    <rect x="33" y="32" width="12" height="6" fill="#1E1B2E"/>
                    <rect x="14" y="36" width="108" height="92" rx="18" fill="#FFD166" stroke="#1E1B2E" stroke-width="3"/>
                    <rect x="26" y="50" width="84" height="58" rx="10" fill="#FFFDF7" stroke="#1E1B2E" stroke-width="2.5"/>
                    <circle cx="96" cy="59" r="4" fill="#06D6A0" stroke="#1E1B2E" stroke-width="1.5"/>
                    <text x="35" y="79" font-family="Plus Jakarta Sans, sans-serif" font-weight="800" font-size="16" fill="#1E1B2E">16:20</text>
                    <rect x="35" y="88" width="44" height="10" rx="5" fill="#A8F5DC" stroke="#1E1B2E" stroke-width="1.5"/>

                    <!-- Dotted Heart Arc Between Boxes -->
                    <path d="M128 74 C 150 38, 170 38, 192 74" stroke="#FF5470" stroke-width="3" stroke-dasharray="5 5" stroke-linecap="round"/>
                    <g transform="translate(146, 36)">
                        <rect x="0" y="0" width="28" height="22" rx="6" fill="#FFFFFF" stroke="#1E1B2E" stroke-width="2.2"/>
                        <path d="M3 4 L14 13 L25 4" stroke="#FF5470" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </g>

                    <!-- Box Right (Lavender/Sky) -->
                    <rect x="270" y="20" width="22" height="12" rx="4" fill="#06D6A0" stroke="#1E1B2E" stroke-width="2.5"/>
                    <rect x="275" y="32" width="12" height="6" fill="#1E1B2E"/>
                    <rect x="198" y="36" width="108" height="92" rx="18" fill="#C7D2FE" stroke="#1E1B2E" stroke-width="3"/>
                    <rect x="210" y="50" width="84" height="58" rx="10" fill="#FFFDF7" stroke="#1E1B2E" stroke-width="2.5"/>
                    <path d="M252 90 C252 90 237 80 237 70 C237 65 241 62 246 62 C249 62 251 64 252 66 C253 64 255 62 258 62 C263 62 267 65 267 70 C267 80 252 90 252 90 Z" fill="#FF5470" stroke="#1E1B2E" stroke-width="2"/>
                </svg>
            </div>

            <div class="relative z-10 flex flex-wrap gap-2 text-xs font-semibold">
                <span class="rounded-full bg-white/90 border-2 border-ink px-3 py-1">🔐 จับคู่ปลอดภัยด้วยรหัส 6 หลัก</span>
                <span class="rounded-full bg-white/90 border-2 border-ink px-3 py-1">⚡ ซิงก์แบบเรียลไทม์</span>
            </div>
        </div>

        <!-- Right Login Form Card -->
        <div class="order-1 lg:order-2 lg:col-span-6 pop-card rounded-3xl bg-white p-5 sm:p-7 md:p-8 flex flex-col justify-center space-y-5">
            <div>
                <h2 class="text-2xl font-extrabold text-ink">ยินดีต้อนรับกลับมา 👋</h2>
                <p class="text-sm text-ink/65 mt-1">เข้าสู่ระบบเพื่อจัดการกล่อง Missing Box ของคุณ</p>
            </div>

            @if ($errors->any())
                <div class="rounded-2xl bg-[#FFE5EA] border-2 border-[#FF5470] px-4 py-3 text-sm font-medium text-[#B81D3A] space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <a href="{{ route('social.redirect', 'facebook') }}"
                   class="keycap-btn flex items-center justify-center gap-2 rounded-2xl bg-[#1877F2] px-4 py-2.5 text-sm font-bold text-white">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5.02 3.66 9.18 8.44 9.94v-7.03H7.9v-2.91h2.54V9.84c0-2.52 1.49-3.91 3.78-3.91 1.09 0 2.24.2 2.24.2v2.47h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.77l-.44 2.91h-2.33V22c4.78-.76 8.44-4.92 8.44-9.94Z"/>
                    </svg>
                    <span>Facebook</span>
                </a>

                <a href="{{ route('social.redirect', 'line') }}"
                   class="keycap-btn flex items-center justify-center gap-2 rounded-2xl bg-[#06C755] px-4 py-2.5 text-sm font-bold text-white">
                    <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755Zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771Zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771Zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.281.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
                    </svg>
                    <span>LINE</span>
                </a>
            </div>

            <div class="relative flex items-center py-1">
                <div class="flex-grow border-t-2 border-dashed border-ink/15"></div>
                <span class="px-3 text-xs font-semibold text-ink/50">หรือใช้อีเมลของคุณ</span>
                <div class="flex-grow border-t-2 border-dashed border-ink/15"></div>
            </div>

            <form method="POST" action="{{ url('/login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-ink mb-1.5">อีเมล</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-medium text-ink placeholder-ink/35 focus:bg-[#FFF7D6] focus:outline-none"
                           placeholder="you@example.com">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-ink mb-1.5">รหัสผ่าน</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-medium text-ink placeholder-ink/35 focus:bg-[#FFF7D6] focus:outline-none"
                           placeholder="••••••••">
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-medium text-ink/75 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-2 border-ink accent-[#FF5470]">
                    <span>จดจำการเข้าสู่ระบบในเครื่องนี้</span>
                </label>

                <button type="submit"
                        class="keycap-btn w-full rounded-2xl bg-[#FFD166] hover:bg-[#FFC43D] px-4 py-3 text-sm font-extrabold text-ink">
                    เข้าสู่ระบบด้วย Email
                </button>
            </form>

            <p class="text-center text-xs font-medium text-ink/70 pt-1">
                เพิ่งได้เครื่องมาใหม่ใช่ไหม?
                <a href="{{ route('register') }}" class="text-[#FF5470] hover:underline font-bold">สมัครสมาชิกใหม่ที่นี่</a>
            </p>
        </div>
    </div>
</div>
@endsection
