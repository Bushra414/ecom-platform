@extends('merchant.layout.onboarding')

@section('title', __('Verify Email Address') . ' — ' . config('app.name', 'Shaabyati'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
@endphp

<div class="max-w-4xl mx-auto py-8 sm:py-12 px-4">
    <!-- Stepper Context -->
    <div class="mb-8">
        @include('merchant.onboarding.partials.stepper', ['currentStep' => 'email_otp'])
    </div>

    <!-- Main Card -->
    <div class="max-w-xl mx-auto bg-[#081628] border border-[#1A304E] rounded-2xl shadow-xl overflow-hidden">
        <!-- Card Header -->
        <div class="bg-gradient-to-r from-[#0E1B2E] to-[#10243E] border-b border-[#1A304E] p-6 text-center">
            <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-[#FEA619]/10 border border-[#FEA619]/30 flex items-center justify-center text-[#FEA619] shadow-inner">
                <span class="material-symbols-outlined text-3xl">mail</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-white">
                {{ $isAr ? 'تأكيد البريد الإلكتروني عبر رمز التحقق (OTP)' : 'Verify Email Address via OTP' }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-2 max-w-md mx-auto">
                {{ $isAr ? 'أدخل رمز التحقق المكون من 6 أرقام المرسل إلى بريدك الإلكتروني:' : 'Enter the 6-digit verification code sent to your registered email:' }}
            </p>
            <div class="inline-flex items-center gap-2 mt-3 px-3 py-1 rounded-full bg-[#051424] border border-[#1A304E] text-xs font-mono font-bold text-[#FEA619]">
                <span class="material-symbols-outlined text-sm">alternate_email</span>
                <span dir="ltr">{{ $email }}</span>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            <!-- Flash & Error Messages -->
            @if(session('status'))
                <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-base shrink-0">check_circle</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if(session('info'))
                <div class="p-3.5 rounded-xl bg-blue-500/10 border border-blue-500/30 text-blue-300 text-xs flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-base shrink-0">info</span>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-base shrink-0 mt-0.5">error</span>
                    <div class="space-y-1">
                        @foreach($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Verification Form -->
            <form method="POST" action="{{ route($lp.'merchant.onboarding.email_otp.verify') }}" class="space-y-6">
                @csrf

                <div>
                    <label for="otp-code-input" class="block text-xs font-bold text-slate-300 mb-2 uppercase tracking-wider text-center">
                        {{ $isAr ? 'رمز التحقق (6 أرقام)' : 'Verification Code (6 Digits)' }}
                    </label>
                    <div class="max-w-xs mx-auto">
                        <input id="otp-code-input"
                               type="text"
                               name="code"
                               inputmode="numeric"
                               pattern="[0-9]*"
                               maxlength="6"
                               autofocus
                               required
                               placeholder="• • • • • •"
                               class="w-full text-center tracking-[0.75em] text-2xl font-mono font-bold py-3 px-4 rounded-xl bg-[#051424] border border-[#1A304E] text-[#FEA619] placeholder-slate-600 focus:outline-none focus:border-[#FEA619] focus:ring-2 focus:ring-[#FEA619]/20 transition shadow-inner">
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl bg-[#FEA619] hover:bg-[#fea619]/90 text-[#051424] font-bold text-sm transition shadow-lg flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-lg">verified</span>
                    <span>{{ $isAr ? 'تأكيد ومتابعة إعداد المتجر' : 'Verify & Continue Store Setup' }}</span>
                </button>
            </form>

            <!-- Resend Action & Countdown -->
            <div class="pt-4 border-t border-[#1A304E] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <span>{{ $isAr ? 'لم يصلك الرمز؟' : "Didn't receive code?" }}</span>

                <form method="POST" action="{{ route($lp.'merchant.onboarding.email_otp.resend') }}">
                    @csrf
                    <button type="submit"
                            id="resend-btn"
                            @if($cooldown > 0) disabled @endif
                            class="font-bold text-[#FEA619] hover:underline disabled:opacity-50 disabled:no-underline disabled:cursor-not-allowed flex items-center gap-1 transition">
                        <span class="material-symbols-outlined text-sm">replay</span>
                        <span id="resend-btn-label">
                            @if($cooldown > 0)
                                {{ $isAr ? "إعادة الإرسال بعد ({$cooldown} ثانية)" : "Resend in ({$cooldown}s)" }}
                            @else
                                {{ $isAr ? 'إعادة إرسال رمز التحقق' : 'Resend Verification Code' }}
                            @endif
                        </span>
                    </button>
                </form>
            </div>

            <!-- Skip Option -->
            <div class="pt-4 border-t border-[#1A304E] space-y-3">
                <div class="p-3.5 rounded-xl bg-[#051424]/80 border border-[#1A304E] text-[11px] text-slate-400 leading-relaxed flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-blue-400 text-base shrink-0 mt-0.5">info</span>
                    <div>
                        <strong class="text-slate-200 block mb-0.5">{{ $isAr ? 'معلومات التوثيق:' : 'Account Security:' }}</strong>
                        {{ $isAr
                            ? 'يمكنك تخطي تأكيد البريد الإلكتروني الآن ومتابعة إعداد المتجر. تأكيد البريد يضمن استلامك إشعارات المبيعات والتقارير المالية اليومية.'
                            : 'You may skip email verification now and proceed with store setup. Email verification ensures you receive order alerts and financial settlement statements.' }}
                    </div>
                </div>

                <div class="text-center pt-2">
                    <a href="{{ route($lp.'merchant.onboarding.store') }}"
                       class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white transition font-semibold hover:underline">
                        <span>{{ $isAr ? 'تخطي ومتابعة إعداد المتجر' : 'Skip & continue to store setup' }}</span>
                        <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@if($cooldown > 0)
<script>
    (function() {
        let seconds = {{ (int) $cooldown }};
        const label = document.getElementById('resend-btn-label');
        const btn = document.getElementById('resend-btn');
        const isAr = {{ $isAr ? 'true' : 'false' }};

        const timer = setInterval(() => {
            seconds--;
            if (seconds <= 0) {
                clearInterval(timer);
                btn.removeAttribute('disabled');
                label.textContent = isAr ? 'إعادة إرسال رمز التحقق' : 'Resend Verification Code';
            } else {
                label.textContent = isAr ? `إعادة الإرسال بعد (${seconds} ثانية)` : `Resend in (${seconds}s)`;
            }
        }, 1000);
    })();
</script>
@endif
@endsection
