@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $targetLang = $isAr ? 'en' : 'ar';
    $targetLabel = $isAr ? 'English' : 'العربية';
@endphp

<footer class="w-full bg-white text-[#091426] border-t border-slate-200 mt-auto">
    <!-- 4-Group Structured Footer -->
    <div class="max-w-[1440px] mx-auto px-3 sm:px-6 py-8 grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-6">
        <!-- Brand Identity (2 cols on lg) -->
        <div class="col-span-2 flex flex-col gap-3">
            <a href="{{ route($lp.'store.index') }}" class="inline-flex items-center" aria-label="Shaabyati">
                <x-brand-logo variant="horizontal" theme="light" size="38" class="h-9 w-auto object-contain" />
            </a>
            <p class="text-xs text-slate-600 max-w-xs leading-relaxed">
                {{ __('Egyptian multi-vendor marketplace connecting customers with trusted merchants, commercial districts, and shopping streets.') }}
            </p>
            <div class="flex items-center gap-2 pt-1">
                <a href="{{ LaravelLocalization::getLocalizedURL($targetLang, url()->current()) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#091426] bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-md transition-colors">
                    <span class="material-symbols-outlined text-sm">language</span>
                    <span>{{ $targetLabel }}</span>
                </a>
            </div>
        </div>

        <!-- 1. Marketplace -->
        <div class="flex flex-col gap-2">
            <h5 class="text-xs font-bold uppercase tracking-wider text-[#091426]">{{ __('Marketplace') }}</h5>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'store.index') }}">{{ __('Home') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'districts.index') }}">{{ __('Commercial Districts') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'shops.index') }}">{{ __('All Stores') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}">{{ __('Electronics') }}</a>
        </div>

        <!-- 2. Customer Support -->
        <div class="flex flex-col gap-2">
            <h5 class="text-xs font-bold uppercase tracking-wider text-[#091426]">{{ __('Customer Support') }}</h5>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ auth()->check() ? route($lp . auth()->user()->getOrdersRouteName()) : route($lp.'login') }}">{{ __('Track Order') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'cart.index') }}">{{ __('Shopping Cart') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ auth()->check() ? route($lp.'customer.wishlist.index') : route($lp.'login') }}">{{ __('Wishlist') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'store.index') }}#deals">{{ __("Today's Deals") }}</a>
        </div>

        <!-- 3. For Merchants -->
        <div class="flex flex-col gap-2">
            <h5 class="text-xs font-bold uppercase tracking-wider text-[#091426]">{{ __('For Merchants') }}</h5>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'merchant.register') }}">{{ __('Become a Merchant') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'login') }}">{{ __('Merchant Login') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="{{ route($lp.'shops.index') }}">{{ __('Store Directory') }}</a>
        </div>

        <!-- 4. Legal -->
        <div class="flex flex-col gap-2">
            <h5 class="text-xs font-bold uppercase tracking-wider text-[#091426]">{{ __('Legal') }}</h5>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="#">{{ __('Terms and Conditions') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="#">{{ __('Privacy Policy') }}</a>
            <a class="text-xs text-slate-600 hover:text-[#091426]" href="#">{{ __('Return Policy') }}</a>
        </div>
    </div>

    <!-- Bottom Bar: Payments & Copyright -->
    <div class="bg-[#F8FAFC] border-t border-slate-200 py-3.5">
        <div class="max-w-[1440px] mx-auto px-3 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} {{ __('Shaabyati E-Commerce S.A.E. All rights reserved. Registered in Egypt.') }}</span>
            <div class="flex items-center gap-2 font-semibold text-[#091426]">
                <span class="px-2 py-0.5 bg-white border border-slate-200 rounded text-[11px]">Meeza</span>
                <span class="px-2 py-0.5 bg-white border border-slate-200 rounded text-[11px]">Visa / MasterCard</span>
                <span class="px-2 py-0.5 bg-white border border-slate-200 rounded text-[11px]">Fawry</span>
                <span class="px-2 py-0.5 bg-white border border-slate-200 rounded text-[11px]">COD</span>
            </div>
        </div>
    </div>
</footer>
