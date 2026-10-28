@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 4: More Reasons to Shop (Horizontal Value Strip) -->
<section class="w-full max-w-[1440px] mx-auto px-gutter-desktop py-space-sm">
    <div class="bg-surface-container-lowest rounded-2xl p-space-md sm:p-space-lg border border-outline-variant/30 shadow-sm">
        <div class="flex items-center justify-between mb-space-sm pb-space-xs border-b border-surface-container">
            <h2 class="font-headline-sm text-headline-sm text-on-surface font-extrabold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-secondary-container text-xl">stars</span>
                <span>{{ __('More Reasons to Shop') }}</span>
            </h2>
            <span class="text-xs text-on-surface-variant font-medium hidden sm:inline">
                {{ __('Official marketplace guarantees & local Egyptian shopping benefits') }}
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-space-sm">
            <!-- 1. Made in Egypt -->
            <a class="bg-surface-container-low/70 hover:bg-surface-container rounded-xl p-space-md flex flex-col items-center text-center gap-space-xs transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98] border border-outline-variant/20 group"
               href="{{ route($lp.'categories.index') }}">
                <div class="w-12 h-12 rounded-2xl bg-secondary-fixed/50 flex items-center justify-center text-secondary mb-1 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">flag</span>
                </div>
                <span class="font-label-button text-label-button text-on-surface font-bold">{{ __('Made in Egypt') }}</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant line-clamp-1">{{ __('Local Brand Bazaar') }}</span>
            </a>

            <!-- 2. Daily Flash Steals -->
            <a class="bg-surface-container-low/70 hover:bg-surface-container rounded-xl p-space-md flex flex-col items-center text-center gap-space-xs transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98] border border-outline-variant/20 group"
               href="#deals">
                <div class="w-12 h-12 rounded-2xl bg-urgency-container flex items-center justify-center text-urgency mb-1 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">sell</span>
                </div>
                <span class="font-label-button text-label-button text-on-surface font-bold">{{ __('Under EGP 199') }}</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant line-clamp-1">{{ __('Daily Flash Steals') }}</span>
            </a>

            <!-- 3. 0% Installments -->
            <a class="bg-surface-container-low/70 hover:bg-surface-container rounded-xl p-space-md flex flex-col items-center text-center gap-space-xs transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98] border border-outline-variant/20 group"
               href="#banking">
                <div class="w-12 h-12 rounded-2xl bg-surface-container-high flex items-center justify-center text-primary mb-1 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">payments</span>
                </div>
                <span class="font-label-button text-label-button text-on-surface font-bold">{{ __('0% Installments') }}</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant line-clamp-1">{{ __('ValU & Souhoola') }}</span>
            </a>

            <!-- 4. Clearance Outlet -->
            <a class="bg-surface-container-low/70 hover:bg-surface-container rounded-xl p-space-md flex flex-col items-center text-center gap-space-xs transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98] border border-outline-variant/20 group"
               href="#deals">
                <div class="w-12 h-12 rounded-2xl bg-secondary-container/20 flex items-center justify-center text-secondary-container mb-1 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">percent</span>
                </div>
                <span class="font-label-button text-label-button text-on-surface font-bold">{{ __('Clearance Outlet') }}</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant line-clamp-1">{{ __('Up to 80% Off') }}</span>
            </a>

            <!-- 5. NileExpress Delivery -->
            <div class="bg-surface-container-low/70 hover:bg-surface-container rounded-xl p-space-md flex flex-col items-center text-center gap-space-xs transition-all hover:-translate-y-1 hover:shadow-md border border-outline-variant/20 group cursor-default">
                <div class="w-12 h-12 rounded-2xl bg-emerald-container flex items-center justify-center text-emerald-accent mb-1 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">rocket_launch</span>
                </div>
                <span class="font-label-button text-label-button text-on-surface font-bold">{{ __('NileExpress') }}</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant line-clamp-1">{{ __('Next-Day Delivery') }}</span>
            </div>

            <!-- 6. Refurbished Tech -->
            <a class="bg-surface-container-low/70 hover:bg-surface-container rounded-xl p-space-md flex flex-col items-center text-center gap-space-xs transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98] border border-outline-variant/20 group"
               href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?condition=refurbished">
                <div class="w-12 h-12 rounded-2xl bg-primary/10 flex items-center justify-center text-primary mb-1 shadow-sm group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-2xl">verified_user</span>
                </div>
                <span class="font-label-button text-label-button text-on-surface font-bold">{{ __('Refurbished Tech') }}</span>
                <span class="font-body-sm text-body-sm text-on-surface-variant line-clamp-1">{{ __('1-Yr Nile Warranty') }}</span>
            </a>
        </div>
    </div>
</section>