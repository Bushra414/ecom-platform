@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 6: Official Brand Stores -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-200/80">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary-container text-lg">verified</span>
            <h2 class="text-base font-semibold text-slate-900 tracking-tight">
                {{ __('Official Brand Stores') }}
            </h2>
            <span class="text-xs text-slate-500 hidden sm:inline">
                {{ __('100% genuine guaranteed with agent support') }}
            </span>
        </div>
        <a href="{{ route($lp.'categories.index') }}" class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors">
            <span>{{ __('View All Brands') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <!-- 1. Samsung -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brands[]=Samsung">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-xs font-bold tracking-tight text-slate-900">SAMSUNG</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Samsung</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Up to 35% off</span>
        </a>

        <!-- 2. Apple -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?brands[]=Apple">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="material-symbols-outlined text-xl text-slate-800">phone_iphone</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Apple</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Authorized Reseller</span>
        </a>

        <!-- 3. Nike -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'sports']) }}">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-xs font-bold text-slate-900">NIKE</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Nike</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">New Season</span>
        </a>

        <!-- 4. L'Oréal -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'beauty-fragrance']) }}">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-[11px] font-bold text-slate-900">L'ORÉAL</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">L'Oréal</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Beauty &amp; Care</span>
        </a>

        <!-- 5. Philips -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-[11px] font-bold text-slate-900">PHILIPS</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Philips</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Kitchen Tech</span>
        </a>

        <!-- 6. Adidas -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'sports']) }}">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-xs font-bold text-slate-900">ADIDAS</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Adidas</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Activewear</span>
        </a>

        <!-- 7. Xiaomi -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brands[]=Xiaomi">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-xs font-bold text-slate-900">mi</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Xiaomi</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Smart Living</span>
        </a>

        <!-- 8. Tefal -->
        <a class="bg-white hover:bg-slate-50/80 rounded-xl p-3.5 shadow-xs border border-slate-200/80 flex flex-col items-center text-center gap-1 group transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'home-kitchen']) }}">
            <div class="w-12 h-12 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center p-2">
                <span class="text-xs font-bold text-slate-900">Tefal</span>
            </div>
            <span class="text-xs font-semibold text-slate-900 mt-1">Tefal</span>
            <span class="text-[10px] text-slate-500 font-medium bg-slate-100 px-1.5 py-0.5 rounded">Cookware</span>
        </a>
    </div>
</section>
