@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 3: Hero Area -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Main Hero Banner (8 cols) -->
        <div class="lg:col-span-8 flex flex-col justify-between bg-primary rounded-xl overflow-hidden relative shadow-sm min-h-[360px] lg:min-h-[420px] text-white p-6 sm:p-8 border border-white/10">
            <!-- Top Badges & Campaign Schedule -->
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 bg-white/10 text-white px-3 py-1 rounded-md text-xs font-medium border border-white/10">
                    <span class="material-symbols-outlined text-sm text-secondary-container">verified</span>
                    <span>Ramadan &amp; Spring Mega Collection</span>
                </div>
                <div class="flex items-center gap-2 px-3 py-1 rounded-md text-xs text-white/80 border border-white/10 bg-white/5">
                    <span class="material-symbols-outlined text-sm text-secondary-container">schedule</span>
                    <span>{{ __('Fulfillment Window:') }}</span>
                    <span class="tabular-nums font-medium" id="hero-countdown">Same-Day Dispatch</span>
                </div>
            </div>

            <!-- Hero Headline & Details -->
            <div class="relative z-10 my-auto py-4 max-w-xl">
                <span class="inline-block text-xs text-secondary-container font-medium mb-1">
                    {{ __('Verified Egyptian Marketplace') }}
                </span>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold tracking-tight leading-snug text-white">
                    {{ __('Up to 70% off genuine electronics, home appliances, and fashion') }}
                </h1>
                <p class="text-sm sm:text-base text-slate-300 mt-2 leading-relaxed">
                    {{ __('Shop with zero-interest bank installments, fast Cairo & Giza delivery, and official Egyptian brand warranties.') }}
                </p>
                <div class="flex flex-wrap items-center gap-4 mt-6">
                    <a class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container text-sm font-medium px-5 py-2.5 rounded-lg transition-colors active:scale-[0.99] shadow-sm flex items-center gap-2"
                       href="#deals">
                        <span>{{ __('Browse Featured Deals') }}</span>
                        <span class="material-symbols-outlined text-base rtl-flip">arrow_forward</span>
                    </a>
                    <span class="text-xs text-slate-300 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-secondary-container text-base">verified_user</span>
                        {{ __('100% genuine authorized retail warranty') }}
                    </span>
                </div>
            </div>

            <!-- Quiet Carousel Indicators -->
            <div class="relative z-10 flex items-center justify-between pt-4 border-t border-white/10 text-xs text-white/70">
                <div class="flex items-center gap-1.5" id="hero-slide-indicators">
                    <span class="h-1.5 w-6 bg-secondary-container rounded-full"></span>
                    <span class="h-1.5 w-1.5 bg-white/30 rounded-full"></span>
                    <span class="h-1.5 w-1.5 bg-white/30 rounded-full"></span>
                </div>
                <span class="text-white/60">{{ __('Shaabyati Certified Marketplace') }}</span>
            </div>
        </div>

        <!-- Right Spotlight Cards (4 cols) -->
        <div class="lg:col-span-4 flex flex-col gap-4">
            <!-- Card 1: Banking Perks -->
            <div class="flex-1 bg-white rounded-xl p-5 shadow-sm flex flex-col justify-between border border-slate-200/80 hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-800">
                            {{ __('Banking Perks') }}
                        </span>
                        <span class="material-symbols-outlined text-secondary-container text-xl">credit_card</span>
                    </div>
                    <h2 class="text-base font-semibold text-slate-900 leading-snug">
                        {{ __('Bank Misr & CIB Cardholders') }}
                    </h2>
                    <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                        {{ __('Extra 20% instant discount plus 0% interest for up to 12 months.') }}
                    </p>
                </div>
                <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-100">
                    <button type="button" data-copy-coupon="BANK20"
                        class="copy-coupon-btn inline-flex items-center gap-1 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 px-2 py-1 rounded transition-colors cursor-pointer"
                        title="{{ __('Click to copy coupon code') }}">
                        <span class="material-symbols-outlined text-xs">content_copy</span>
                        <span class="coupon-code-text">Code: <strong class="font-semibold text-slate-900">BANK20</strong></span>
                    </button>
                    <a class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors"
                       href="#banking">
                        <span>{{ __('Claim Offer') }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- Card 2: Authorized Home Appliances -->
            <div class="flex-1 bg-white rounded-xl p-5 shadow-sm flex flex-col justify-between border border-slate-200/80 hover:border-slate-300 transition-colors">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200/60">
                            {{ __('Official Brand Warranty') }}
                        </span>
                        <span class="material-symbols-outlined text-amber-600 text-xl">tv</span>
                    </div>
                    <h2 class="text-base font-semibold text-slate-900 leading-snug">
                        {{ __('Home Appliances & Smart Living') }}
                    </h2>
                    <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                        {{ __('Smart 4K TVs, refrigerators, washers, and air conditioners with up to 10-year official brand warranties.') }}
                    </p>
                </div>
                <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-100">
                    <span class="text-xs font-semibold text-amber-700">
                        {{ __('0% Interest Installments') }}
                    </span>
                    <a class="text-xs font-semibold text-primary hover:text-secondary-container flex items-center gap-1 transition-colors"
                       href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}">
                        <span>{{ __('Explore Appliances') }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
