@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 4: Marketplace Value Strip -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-2">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
            <h2 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary-container text-lg">verified</span>
                <span>{{ __('More Reasons to Shop') }}</span>
            </h2>
            <span class="text-xs text-slate-500 hidden sm:inline">
                {{ __('Official marketplace guarantees & shopping benefits') }}
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <!-- 1. Made in Egypt -->
            <a class="bg-slate-50/60 hover:bg-slate-100/70 rounded-lg p-3 flex flex-col items-center text-center gap-1 transition-colors border border-slate-100 group"
               href="{{ route($lp.'categories.index') }}">
                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/60 flex items-center justify-center text-slate-700 mb-1 shadow-xs">
                    <span class="material-symbols-outlined text-xl">flag</span>
                </div>
                <span class="text-xs font-semibold text-slate-900">{{ __('Made in Egypt') }}</span>
                <span class="text-[11px] text-slate-500 line-clamp-1">{{ __('Local Brand Bazaar') }}</span>
            </a>

            <!-- 2. Budget Finds -->
            <a class="bg-slate-50/60 hover:bg-slate-100/70 rounded-lg p-3 flex flex-col items-center text-center gap-1 transition-colors border border-slate-100 group"
               href="#deals">
                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/60 flex items-center justify-center text-slate-700 mb-1 shadow-xs">
                    <span class="material-symbols-outlined text-xl">sell</span>
                </div>
                <span class="text-xs font-semibold text-slate-900">{{ __('Under EGP 199') }}</span>
                <span class="text-[11px] text-slate-500 line-clamp-1">{{ __('Daily Value Steals') }}</span>
            </a>

            <!-- 3. 0% Installments -->
            <a class="bg-slate-50/60 hover:bg-slate-100/70 rounded-lg p-3 flex flex-col items-center text-center gap-1 transition-colors border border-slate-100 group"
               href="#banking">
                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/60 flex items-center justify-center text-slate-700 mb-1 shadow-xs">
                    <span class="material-symbols-outlined text-xl">payments</span>
                </div>
                <span class="text-xs font-semibold text-slate-900">{{ __('0% Installments') }}</span>
                <span class="text-[11px] text-slate-500 line-clamp-1">{{ __('ValU & Bank Cards') }}</span>
            </a>

            <!-- 4. Clearance Outlet -->
            <a class="bg-slate-50/60 hover:bg-slate-100/70 rounded-lg p-3 flex flex-col items-center text-center gap-1 transition-colors border border-slate-100 group"
               href="#deals">
                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/60 flex items-center justify-center text-slate-700 mb-1 shadow-xs">
                    <span class="material-symbols-outlined text-xl">percent</span>
                </div>
                <span class="text-xs font-semibold text-slate-900">{{ __('Clearance Deals') }}</span>
                <span class="text-[11px] text-slate-500 line-clamp-1">{{ __('Season End Markdowns') }}</span>
            </a>

            <!-- 5. Shaabyati Express -->
            <div class="bg-slate-50/60 hover:bg-slate-100/70 rounded-lg p-3 flex flex-col items-center text-center gap-1 transition-colors border border-slate-100 group cursor-default">
                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/60 flex items-center justify-center text-slate-700 mb-1 shadow-xs">
                    <span class="material-symbols-outlined text-xl">local_shipping</span>
                </div>
                <span class="text-xs font-semibold text-slate-900">{{ __('Shaabyati Express') }}</span>
                <span class="text-[11px] text-slate-500 line-clamp-1">{{ __('Next-Day Delivery') }}</span>
            </div>

            <!-- 6. Verified Warranties -->
            <a class="bg-slate-50/60 hover:bg-slate-100/70 rounded-lg p-3 flex flex-col items-center text-center gap-1 transition-colors border border-slate-100 group"
               href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?condition=refurbished">
                <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/60 flex items-center justify-center text-slate-700 mb-1 shadow-xs">
                    <span class="material-symbols-outlined text-xl">verified_user</span>
                </div>
                <span class="text-xs font-semibold text-slate-900">{{ __('Verified Tech') }}</span>
                <span class="text-[11px] text-slate-500 line-clamp-1">{{ __('1-Yr Agent Warranty') }}</span>
            </a>
        </div>
    </div>
</section>
