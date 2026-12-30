@extends('layouts.app')

@section('title', 'สมัครสมาชิก — Missing Box')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md space-y-5">
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#FFD166] border-2 border-ink shadow-[0_4px_0_#1E1B2E]">
                <svg class="w-8 h-8" viewBox="0 0 32 32" fill="none">
                    <rect x="4" y="7" width="24" height="20" rx="5" fill="#FFFDF7" stroke="#1E1B2E" stroke-width="2.2"/>
                    <path d="M16 22 C16 22 10 17.5 10 13.5 C10 11.5 11.6 10 13.5 10 C14.7 10 15.6 10.7 16 11.6 C16.4 10.7 17.3 10 18.5 10 C20.4 10 22 11.5 22 13.5 C22 17.5 16 22 16 22 Z" fill="#FF5470" stroke="#1E1B2E" stroke-width="1.8"/>
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-ink">สร้างบัญชี Missing Box</h1>
            <p class="text-sm text-ink/65">สมัครไว้เพื่อผูกกับเครื่องตั้งโต๊ะของคุณ</p>
        </div>

        <div class="pop-card rounded-3xl bg-white p-6 md:p-7 space-y-4">
            @if ($errors->any())
                <div class="rounded-2xl bg-[#FFE5EA] border-2 border-[#FF5470] px-4 py-3 text-sm font-medium text-[#B81D3A] space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>• {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ url('/register') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold text-ink mb-1.5">ชื่อที่ใช้แสดงบนกล่อง</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                           class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-medium text-ink placeholder-ink/35 focus:bg-[#FFF7D6] focus:outline-none"
                           placeholder="เช่น นัท, พลอย">
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-ink mb-1.5">อีเมล</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                           class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-medium text-ink placeholder-ink/35 focus:bg-[#FFF7D6] focus:outline-none"
                           placeholder="you@example.com">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-ink mb-1.5">รหัสผ่าน</label>
                    <input id="password" name="password" type="password" minlength="8" required
                           class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-medium text-ink placeholder-ink/35 focus:bg-[#FFF7D6] focus:outline-none"
                           placeholder="อย่างน้อย 8 ตัวอักษร">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-ink mb-1.5">ยืนยันรหัสผ่านอีกครั้ง</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required
                           class="w-full rounded-2xl bg-[#FFFBF4] border-2 border-ink px-4 py-2.5 text-sm font-medium text-ink placeholder-ink/35 focus:bg-[#FFF7D6] focus:outline-none"
                           placeholder="••••••••">
                </div>

                <button type="submit"
                        class="keycap-btn w-full rounded-2xl bg-[#06D6A0] hover:bg-[#05C090] px-4 py-3 text-sm font-extrabold text-ink">
                    สร้างบัญชีและเริ่มใช้งาน
                </button>
            </form>

            <p class="text-center text-xs font-medium text-ink/70 pt-1">
                มีบัญชีอยู่แล้ว?
                <a href="{{ route('login') }}" class="text-[#6C5CE7] hover:underline font-bold">กลับไปหน้าเข้าสู่ระบบ</a>
            </p>
        </div>
    </div>
</div>
@endsection
