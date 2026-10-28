@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 3: Promotional Hero Area -->
<section class="w-full max-w-[1440px] mx-auto px-gutter-desktop py-space-md">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md items-stretch">
        <!-- Main Hero Carousel Banner (70% width -> 8 cols) -->
        <div class="lg:col-span-8 xl:col-span-8 flex flex-col justify-between bg-primary rounded-2xl overflow-hidden relative shadow-lg min-h-[380px] lg:min-h-[440px] text-on-primary p-space-lg sm:p-space-xl border border-white/10">
            <!-- Refined Multi-Stop Radial Lighting -->
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-secondary-container/25 via-primary-container/80 to-primary pointer-events-none"></div>
            <div class="absolute -right-16 -top-16 w-96 h-96 rounded-full bg-secondary-container/20 blur-3xl pointer-events-none"></div>

            <!-- Top Badges & Live Countdown Ticker -->
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-space-sm">
                <div class="flex items-center gap-space-xs bg-urgency text-white px-space-md py-1.5 rounded-lg font-label-badge text-label-badge tracking-wider uppercase shadow-sm font-extrabold">
                    <span class="material-symbols-outlined text-sm">bolt</span>
                    <span>Ramadan &amp; Spring Mega Sale</span>
                </div>
                <div class="flex items-center gap-space-xs glass-dark px-space-md py-1.5 rounded-lg font-body-sm text-body-sm text-on-primary shadow-sm">
                    <span class="material-symbols-outlined text-secondary-container text-sm">schedule</span>
                    <span>{{ __('Ends in:') }}</span>
                    <span class="font-headline-sm text-headline-sm text-secondary-container font-extrabold" id="hero-countdown">14h : 20m : 02s</span>
                </div>
            </div>

            <!-- Hero Typography & Direct Offer Message -->
            <div class="relative z-10 my-auto py-space-md max-w-xl">
                <span class="inline-block font-label-badge text-label-badge text-secondary-container uppercase tracking-widest mb-space-xs font-bold">
                    {{ __('Limited Stock Event') }}
                </span>
                <h1 class="font-headline-xl text-headline-xl text-on-primary tracking-tight leading-tight font-extrabold text-balance">
                    Up to <span class="text-secondary-container">70% OFF</span> Top Electronics, Appliances &amp; Fashion
                </h1>
                <p class="font-body-lg text-body-lg text-on-primary-container mt-space-sm line-clamp-2 leading-relaxed text-pretty">
                    {{ __('Save extra with zero-interest bank installments, fast Cairo & Giza same-day shipping, and genuine Egypt brand warranties.') }}
                </p>
                <div class="flex flex-wrap items-center gap-space-md mt-space-xl">
                    <a class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container font-label-button text-label-button px-space-xl py-3 rounded-xl transition-all hover:-translate-y-0.5 active:scale-[0.98] shadow-md flex items-center gap-space-xs font-bold"
                       href="#deals">
                        <span>{{ __('Shop All Deals') }}</span>
                        <span class="material-symbols-outlined text-base rtl-flip">arrow_forward</span>
                    </a>
                    <span class="font-body-sm text-body-sm text-on-primary-container flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-secondary-container text-base">verified</span>
                        {{ __('100% Genuine Authorized Nile Retail') }}
                    </span>
                </div>
            </div>

            <!-- Slide Navigation Pills & Controls -->
            <div class="relative z-10 flex items-center justify-between pt-space-md border-t border-white/10">
                <div class="flex items-center gap-space-xs" id="hero-slide-indicators">
                    <span class="h-2 w-8 bg-secondary-container rounded-full transition-all cursor-pointer"></span>
                    <span class="h-2 w-2 bg-on-primary/40 rounded-full hover:bg-on-primary cursor-pointer transition-all"></span>
                    <span class="h-2 w-2 bg-on-primary/40 rounded-full hover:bg-on-primary cursor-pointer transition-all"></span>
                    <span class="h-2 w-2 bg-on-primary/40 rounded-full hover:bg-on-primary cursor-pointer transition-all"></span>
                </div>
                <div class="flex items-center gap-space-xs">
                    <button type="button" aria-label="Previous Slide"
                        class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 flex items-center justify-center text-on-primary transition-colors active:scale-95">
                        <span class="material-symbols-outlined text-base rtl-flip">chevron_left</span>
                    </button>
                    <button type="button" aria-label="Next Slide"
                        class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 flex items-center justify-center text-on-primary transition-colors active:scale-95">
                        <span class="material-symbols-outlined text-base rtl-flip">chevron_right</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Stacked Hero Spotlight Tiles (4 cols) -->
        <div class="lg:col-span-4 xl:col-span-4 flex flex-col gap-space-md">
            <!-- Tile 1: Banking Perks with 1-Click Coupon Copy -->
            <div class="flex-1 bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-all border border-outline-variant/30">
                <div class="absolute right-0 top-0 bottom-0 w-24 bg-gradient-to-l from-surface-container-high/40 to-transparent pointer-events-none"></div>
                <div>
                    <div class="flex items-center justify-between mb-space-sm">
                        <span class="bg-primary/10 text-primary font-label-badge text-label-badge px-space-sm py-1 rounded-md uppercase font-extrabold">
                            {{ __('Banking Perks') }}
                        </span>
                        <span class="material-symbols-outlined text-secondary-container text-xl">credit_card</span>
                    </div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">
                        Bank Misr &amp; CIB Cardholders
                    </h2>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-space-xs leading-relaxed">
                        Extra 20% Instant Discount + 0% Interest up to 12 Mos.
                    </p>
                </div>
                <div class="flex items-center justify-between mt-space-md pt-space-xs border-t border-surface-container">
                    <button type="button" data-copy-coupon="BANK20"
                        class="copy-coupon-btn inline-flex items-center gap-1 font-label-badge text-label-badge text-on-surface bg-surface-container hover:bg-surface-container-high px-2 py-1 rounded-md transition-colors cursor-pointer"
                        title="{{ __('Click to copy coupon code') }}">
                        <span class="material-symbols-outlined text-xs">content_copy</span>
                        <span class="coupon-code-text">CODE: <strong>BANK20</strong></span>
                    </button>
                    <a class="font-label-button text-label-button text-secondary hover:text-on-secondary-container flex items-center gap-0.5 group-hover:translate-x-1 rtl:group-hover:-translate-x-1 transition-transform font-bold"
                       href="#banking">
                        <span>{{ __('Claim Offer') }}</span>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- Tile 2: Fresh Supermarket Blitz with Fresh Emerald Tint -->
            <div class="flex-1 bg-emerald-container/30 rounded-2xl p-space-lg shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-all border border-emerald-500/20">
                <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-emerald-accent/20 rounded-full blur-xl pointer-events-none"></div>
                <div>
                    <div class="flex items-center justify-between mb-space-sm">
                        <span class="bg-emerald-accent text-white font-label-badge text-label-badge px-space-sm py-1 rounded-md uppercase font-extrabold shadow-sm">
                            2-Hr Delivery
                        </span>
                        <span class="material-symbols-outlined text-emerald-accent text-xl">local_shipping</span>
                    </div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">
                        Fresh Supermarket Blitz
                    </h2>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-space-xs leading-relaxed">
                        Daily dairy, bakery, beverages &amp; pantry packs delivered fresh in Cairo &amp; Giza.
                    </p>
                </div>
                <div class="flex items-center justify-between mt-space-md pt-space-xs border-t border-emerald-500/10">
                    <span class="font-price-sm text-price-sm text-emerald-accent font-extrabold">
                        From EGP 9.99
                    </span>
                    <a class="font-label-button text-label-button text-primary hover:text-emerald-accent group-hover:translate-x-1 rtl:group-hover:-translate-x-1 transition-transform flex items-center gap-0.5 font-bold"
                       href="{{ route($lp.'categories.show', ['category' => 'supermarket']) }}">
                        <span>{{ __('Order Grocery') }}</span>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>