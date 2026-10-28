@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 6: Featured Brand Stores -->
<section class="w-full max-w-[1440px] mx-auto px-gutter-desktop py-space-md">
    <div class="flex items-center justify-between mb-space-sm pb-space-xs border-b border-surface-container">
        <div class="flex items-center gap-space-xs">
            <span class="material-symbols-outlined text-secondary-container text-xl">verified</span>
            <h2 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">
                {{ __('Official Brand Stores') }}
            </h2>
            <span class="font-body-sm text-body-sm text-outline ml-2 hidden sm:inline">
                {{ __('100% Genuine Guaranteed') }}
            </span>
        </div>
        <a href="{{ route($lp.'categories.index') }}" class="font-label-button text-label-button text-secondary hover:underline flex items-center gap-1 font-bold text-xs">
            <span>{{ __('View All Brands') }}</span>
            <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-space-sm">
        <!-- 1. Samsung -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brands[]=Samsung">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-headline-sm text-headline-sm tracking-tighter font-extrabold text-primary">SAMSUNG</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Samsung</span>
            <span class="font-label-badge text-label-badge text-emerald-accent bg-emerald-container px-1.5 py-0.5 rounded-md font-bold">Up to 35% Off</span>
        </a>

        <!-- 2. Apple -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?brands[]=Apple">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="material-symbols-outlined text-2xl text-on-surface">phone_iphone</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Apple</span>
            <span class="font-label-badge text-label-badge text-on-surface-variant bg-surface-container px-1.5 py-0.5 rounded-md font-bold">Auth. Reseller</span>
        </a>

        <!-- 3. Nike -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.show', ['category' => 'sports']) }}">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-headline-sm text-headline-sm italic font-black text-on-surface">NIKE</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Nike</span>
            <span class="font-label-badge text-label-badge text-secondary bg-secondary-fixed/50 px-1.5 py-0.5 rounded-md font-bold">New Season</span>
        </a>

        <!-- 4. L'Oréal -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.show', ['category' => 'beauty-fragrance']) }}">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-body-sm text-body-sm font-bold tracking-widest text-primary">L'ORÉAL</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">L'Oréal</span>
            <span class="font-label-badge text-label-badge text-emerald-accent bg-emerald-container px-1.5 py-0.5 rounded-md font-bold">Beauty &amp; Care</span>
        </a>

        <!-- 5. Philips -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-body-sm text-body-sm font-extrabold tracking-tight text-primary">PHILIPS</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Philips</span>
            <span class="font-label-badge text-label-badge text-secondary-container bg-surface-container px-1.5 py-0.5 rounded-md font-bold">Kitchen Tech</span>
        </a>

        <!-- 6. Adidas -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.show', ['category' => 'sports']) }}">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-body-sm text-body-sm font-bold tracking-tight text-on-surface">ADIDAS</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Adidas</span>
            <span class="font-label-badge text-label-badge text-secondary bg-secondary-fixed/50 px-1.5 py-0.5 rounded-md font-bold">Active Wear</span>
        </a>

        <!-- 7. Xiaomi -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brands[]=Xiaomi">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-headline-sm text-headline-sm font-extrabold text-secondary">mi</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Xiaomi</span>
            <span class="font-label-badge text-label-badge text-on-surface-variant bg-surface-container px-1.5 py-0.5 rounded-md font-bold">Smart Life</span>
        </a>

        <!-- 8. Tefal -->
        <a class="bg-surface-container-lowest hover:bg-surface-container-low rounded-2xl p-space-md shadow-sm border border-outline-variant/30 flex flex-col items-center text-center gap-1 group transition-all hover:-translate-y-1 hover:shadow-md active:scale-[0.98]"
           href="{{ route($lp.'categories.show', ['category' => 'home-kitchen']) }}">
            <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center p-2 shadow-sm group-hover:scale-105 transition-transform">
                <span class="font-body-sm text-body-sm font-black text-urgency">Tefal</span>
            </div>
            <span class="font-label-button text-label-button text-on-surface mt-1 font-bold">Tefal</span>
            <span class="font-label-badge text-label-badge text-emerald-accent bg-emerald-container px-1.5 py-0.5 rounded-md font-bold">Cookware</span>
        </a>
    </div>
</section>