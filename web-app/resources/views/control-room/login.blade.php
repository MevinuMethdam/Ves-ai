@extends('layouts.ves')

@section('title', 'Ves ai — NTC / SLTB Control Room Sign In')

@section('content')
<div class="h-[calc(100vh-73px)] w-full flex flex-col items-center justify-center px-4 py-2 relative overflow-hidden bg-ves-ivory font-sans select-none">
    <style>
        html, body {
            overflow: hidden !important;
            height: 100% !important;
        }
    </style>

    <!-- Soft Ambient Background Glows -->
    <div class="absolute top-0 right-0 w-96 h-96 bg-sky-100/40 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-96 h-96 bg-indigo-100/40 rounded-full blur-3xl pointer-events-none"></div>

    <!-- Compact Centered White Card Container (No Scrollbar, Fixed Fit) -->
    <div class="w-full max-w-[420px] bg-white px-7 py-5 sm:px-8 sm:py-6 rounded-[28px] shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-slate-100 relative z-10 flex flex-col items-center overflow-hidden">

        <!-- Enlarged Ves ai Logo -->
        <div class="w-24 h-24 flex items-center justify-center mb-2 flex-shrink-0">
            <img src="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}" alt="Ves ai Logo" class="w-full h-full object-contain scale-110">
        </div>

        <!-- Header -->
        <div class="text-center mb-3 w-full flex-shrink-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight mb-0.5">Welcome back</h1>
            <p class="text-xs text-slate-500 font-normal">Select your role or sign in with staff credentials.</p>
        </div>

        <!-- Role Quick-Fill Card Buttons (White Card Style, Black Font Only) -->
        <div class="grid grid-cols-2 gap-2.5 w-full mb-3.5 flex-shrink-0">
            <button
                type="button"
                id="btn-fill-sltb"
                onclick="fillPortalCredentials('sltb_portal', 'sltb@2026', 'btn-fill-sltb')"
                class="role-preset-btn flex items-center justify-center text-center px-3 py-3.5 rounded-2xl bg-white border border-slate-100 shadow-[0_4px_16px_rgb(0,0,0,0.04)] hover:border-sky-400 hover:shadow-[0_6px_20px_rgb(14,165,233,0.10)] transition-all duration-150 cursor-pointer"
            >
                <span class="text-xs sm:text-[13px] font-bold text-black tracking-tight leading-snug">SLTB Portal</span>
            </button>

            <button
                type="button"
                id="btn-fill-crew"
                onclick="fillPortalCredentials('stand_officer', 'crew@2026', 'btn-fill-crew')"
                class="role-preset-btn flex items-center justify-center text-center px-3 py-3.5 rounded-2xl bg-white border border-slate-100 shadow-[0_4px_16px_rgb(0,0,0,0.04)] hover:border-sky-400 hover:shadow-[0_6px_20px_rgb(14,165,233,0.10)] transition-all duration-150 cursor-pointer"
            >
                <span class="text-xs sm:text-[13px] font-bold text-black tracking-tight leading-snug">Timekeeper / Bus Crew</span>
            </button>
        </div>

        <!-- Validation / Auth Error Message -->
        @if ($errors->any())
            <div class="w-full mb-2.5 text-center">
                <span class="text-xs font-bold text-rose-500">{{ $errors->first() }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="w-full mb-2.5 text-center">
                <span class="text-xs font-bold text-rose-500">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Login Form -->
        <form id="ves-cr-login-form" method="POST" action="{{ route('control-room.login.submit') }}" class="space-y-3 w-full flex-shrink-0">
            @csrf

            <!-- Email ID or Username -->
            <div class="space-y-1">
                <label for="username" class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide ml-1">
                    Email ID or Username
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-slate-400 group-focus-within:text-sky-500 transition-colors" aria-hidden="true">
                            <rect width="20" height="16" x="2" y="4" rx="2"/>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                        </svg>
                    </div>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-800 outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 transition-all placeholder:text-slate-300 placeholder:font-normal select-text"
                        placeholder="sltb_portal"
                        required
                        autofocus
                    />
                </div>
            </div>

            <!-- Password -->
            <div class="space-y-1">
                <label for="password" class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wide ml-1">
                    Password
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-slate-400 group-focus-within:text-sky-500 transition-colors" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="w-full pl-10 pr-11 py-2 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-800 outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 transition-all placeholder:text-slate-300 placeholder:font-normal tracking-widest select-text"
                        placeholder="••••••••"
                        required
                    />
                    <button
                        type="button"
                        id="toggle-cr-password"
                        aria-label="Show password"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-sky-500 transition-colors cursor-pointer"
                    >
                        <!-- Eye Icon (Visible by default) -->
                        <svg id="icon-eye-open" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <!-- EyeOff Icon (Hidden by default) -->
                        <svg id="icon-eye-closed" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden" aria-hidden="true">
                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                            <path d="m2 2 20 20"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Remember me & Forgot Password -->
            <div class="flex items-center justify-between text-[12px] font-medium text-slate-500 pt-0.5 px-1">
                <label class="flex items-center gap-2 cursor-pointer hover:text-slate-800 transition-colors">
                    <input type="checkbox" name="remember" class="w-3.5 h-3.5 rounded border-slate-300 text-sky-500 focus:ring-sky-500 cursor-pointer" />
                    Remember me
                </label>
                <span onclick="alert('Please contact the NTC / SLTB System Administrator to reset your control room credentials.')" class="hover:text-sky-600 font-bold transition-colors cursor-pointer">
                    Forgot Password?
                </span>
            </div>

            <!-- Submit Button -->
            <button
                type="submit"
                id="ves-cr-submit-btn"
                class="w-full mt-0.5 flex items-center justify-center gap-2 bg-sky-500 hover:bg-sky-600 text-white font-semibold py-2.5 rounded-xl shadow-sm hover:shadow-md transition-all duration-200 text-sm cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed"
            >
                <span id="ves-cr-submit-text">Sign In</span>
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fillPortalCredentials(username, password, activeBtnId) {
        const userInput = document.getElementById('username');
        const pwdInput = document.getElementById('password');
        if (userInput) {
            userInput.value = username;
            userInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (pwdInput) {
            pwdInput.value = password;
            pwdInput.dispatchEvent(new Event('input', { bubbles: true }));
        }

        document.querySelectorAll('.role-preset-btn').forEach(function (btn) {
            const isSelected = btn.id === activeBtnId;
            if (isSelected) {
                btn.classList.remove('border-slate-100');
                btn.classList.add('border-sky-500', 'ring-2', 'ring-sky-500/20');
            } else {
                btn.classList.remove('border-sky-500', 'ring-2', 'ring-sky-500/20');
                btn.classList.add('border-slate-100');
            }
        });
    }

    (function () {
        const toggleBtn = document.getElementById('toggle-cr-password');
        const pwdInput = document.getElementById('password');
        const eyeOpen = document.getElementById('icon-eye-open');
        const eyeClosed = document.getElementById('icon-eye-closed');
        const loginForm = document.getElementById('ves-cr-login-form');
        const submitBtn = document.getElementById('ves-cr-submit-btn');
        const submitText = document.getElementById('ves-cr-submit-text');

        toggleBtn?.addEventListener('click', function () {
            if (!pwdInput) return;
            const isHidden = pwdInput.type === 'password';
            pwdInput.type = isHidden ? 'text' : 'password';
            toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            eyeOpen?.classList.toggle('hidden', isHidden);
            eyeClosed?.classList.toggle('hidden', !isHidden);
        });

        loginForm?.addEventListener('submit', function () {
            if (submitBtn && submitText) {
                submitBtn.disabled = true;
                submitText.textContent = 'Authenticating...';
            }
        });
    })();
</script>
@endpush