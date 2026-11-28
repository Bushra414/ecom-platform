@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
    $hasMerchant = !empty($merchant);
    $user = auth()->user();
    $hasStore = $hasMerchant && $merchant->stores()->exists();
    $hasVerification = $hasMerchant && ($merchant->verification_status?->value ?? 'not_submitted') !== 'not_submitted';

    $phoneVerified = !empty($user?->phone_verified_at);
    $emailVerified = !empty($user?->email_verified_at);

    $step1Done = $hasMerchant;
    $step2Done = $phoneVerified;
    $step3Done = $hasStore;
    $step4Done = $hasVerification;

    $canAccessStep1 = true;
    $canAccessStep2 = $hasMerchant;
    $canAccessStep3 = $hasMerchant;
    $canAccessStep4 = $hasStore;

    $activeStepIndex = match($currentStep ?? 1) {
        1, 'business' => 1,
        'phone_otp', 'email_otp', 2 => 2,
        3, 'store' => 3,
        4, 'verification' => 4,
        default => 1,
    };

    $verificationRoute = ! $phoneVerified
        ? route($lp.'merchant.onboarding.phone_otp')
        : (! $emailVerified ? route($lp.'merchant.onboarding.email_otp') : route($lp.'merchant.onboarding.phone_otp'));

    $otpEnabled = config('services.otp.enabled', false);

    $steps = [
        1 => [
            'num' => 1,
            'title' => $isAr ? 'بيانات الكيان التجاري' : 'Business Identity',
            'stage' => $isAr ? 'المرحلة 1' : 'Stage 1',
            'route' => route($lp.'merchant.onboarding.business'),
            'done' => $step1Done,
            'accessible' => $canAccessStep1,
        ],
    ];

    if ($otpEnabled) {
        $steps[2] = [
            'num' => 2,
            'title' => $isAr ? 'توثيق الاتصال (OTP)' : 'Contact Verification',
            'stage' => $isAr ? 'المرحلة 2' : 'Stage 2',
            'route' => $verificationRoute,
            'done' => $step2Done,
            'accessible' => $canAccessStep2,
        ];
    }

    $storeNum = $otpEnabled ? 3 : 2;
    $verNum = $otpEnabled ? 4 : 3;

    $steps[3] = [
        'num' => $storeNum,
        'title' => $isAr ? 'المتجر والتصنيفات' : 'Store & Categories',
        'stage' => ($isAr ? 'المرحلة ' : 'Stage ') . $storeNum,
        'route' => route($lp.'merchant.onboarding.store'),
        'done' => $step3Done,
        'accessible' => $canAccessStep3,
    ];
    $steps[4] = [
        'num' => $verNum,
        'title' => $isAr ? 'مستندات التوثيق' : 'Verification Docs',
        'stage' => ($isAr ? 'المرحلة ' : 'Stage ') . $verNum,
        'route' => route($lp.'merchant.onboarding.verification'),
        'done' => $step4Done,
        'accessible' => $canAccessStep4,
    ];
@endphp

<div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-4 sm:p-5 shadow-sm space-y-3 overflow-hidden">
    <!-- Stepper Steps Grid -->
    <nav aria-label="Onboarding Progress" class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-stretch lg:items-center justify-between gap-2.5 lg:gap-2">
        @foreach($steps as $index => $step)
            @php
                $isActive = ($activeStepIndex === $index);
                $isDone = $step['done'];
                $isAccessible = $step['accessible'];

                if ($isActive) {
                    $circleClass = 'bg-[#FEA619] text-[#051424] ring-4 ring-[#FEA619]/20 font-bold';
                    $textClass = 'text-white font-bold';
                    $stageClass = 'text-[#FEA619] font-bold';
                    $cardClass = 'bg-[#10243E] border-[#FEA619]/40';
                } elseif ($isDone) {
                    $circleClass = 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 font-bold';
                    $textClass = 'text-slate-200 font-semibold group-hover:text-white';
                    $stageClass = 'text-emerald-400 font-medium';
                    $cardClass = 'bg-[#0B1B30]/80 border-[#1A304E] hover:border-slate-500 hover:bg-[#0B1B30]';
                } elseif ($isAccessible) {
                    $circleClass = 'bg-[#10243E] text-slate-300 border border-[#1A304E] font-medium';
                    $textClass = 'text-slate-300 group-hover:text-white';
                    $stageClass = 'text-slate-400';
                    $cardClass = 'bg-[#0B1B30]/40 border-[#1A304E] hover:border-slate-600';
                } else {
                    $circleClass = 'bg-[#0B1B30] text-slate-600 border border-[#1A304E] font-medium';
                    $textClass = 'text-slate-500';
                    $stageClass = 'text-slate-600';
                    $cardClass = 'bg-[#0B1B30]/20 border-[#1A304E]/50 opacity-60 cursor-not-allowed';
                }
            @endphp

            @if($isAccessible)
                <a href="{{ $step['route'] }}"
                   class="group flex-1 flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl border transition-all {{ $cardClass }}">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs flex-shrink-0 transition-transform group-hover:scale-105 {{ $circleClass }}">
                        @if($isDone && !$isActive)
                            <span class="material-symbols-outlined text-sm">check</span>
                        @else
                            <span>{{ $step['num'] }}</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="block text-[9px] uppercase tracking-wider leading-none {{ $stageClass }}">
                            {{ $step['stage'] }}
                        </span>
                        <span class="block text-xs truncate leading-tight mt-0.5 {{ $textClass }}">
                            {{ $step['title'] }}
                        </span>
                    </div>
                </a>
            @else
                <div class="flex-1 flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl border {{ $cardClass }}">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs flex-shrink-0 {{ $circleClass }}">
                        <span>{{ $step['num'] }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="block text-[9px] uppercase tracking-wider leading-none {{ $stageClass }}">
                            {{ $step['stage'] }}
                        </span>
                        <span class="block text-xs truncate leading-tight mt-0.5 {{ $textClass }}">
                            {{ $step['title'] }}
                        </span>
                    </div>
                </div>
            @endif

            @if($index < 4)
                <div class="hidden lg:flex items-center justify-center text-slate-600 px-0.5 shrink-0">
                    <span class="material-symbols-outlined text-xs rtl:rotate-180">chevron_right</span>
                </div>
            @endif
        @endforeach
    </nav>

    <!-- Navigation Helper Notice -->
    <div class="flex items-center justify-between text-[11px] text-slate-400 border-t border-[#1A304E]/60 pt-2 px-1">
        <span class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-xs text-[#FEA619]">swap_horiz</span>
            <span>{{ __('merchant.onboarding.common.step_nav_hint') }}</span>
        </span>
        <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-[#FEA619] hover:underline flex items-center gap-1 font-semibold flex-shrink-0">
            <span>{{ __('merchant.onboarding.common.back_to_hub') }}</span>
            <span class="material-symbols-outlined text-xs rtl:rotate-180">arrow_forward</span>
        </a>
    </div>
</div>
