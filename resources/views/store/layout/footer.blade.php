@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<footer class="w-full bg-surface-container-low text-on-surface mt-auto">
    <!-- Value Guarantees Banner -->
    <div class="bg-surface-container-lowest py-space-lg shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
        <div class="max-w-[1440px] mx-auto px-gutter-desktop grid grid-cols-1 md:grid-cols-4 gap-space-md">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-2xl text-secondary-container">support_agent</span>
                <div>
                    <h4 class="font-headline-sm text-headline-sm">{{ __('24/7 Support Hotline') }}</h4>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ __('Call 19888 anytime across Egypt') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-2xl text-secondary-container">published_with_changes</span>
                <div>
                    <h4 class="font-headline-sm text-headline-sm">{{ __('15-Day Free Returns') }}</h4>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ __('Hassle-free instant refund policy') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-2xl text-secondary-container">local_shipping</span>
                <div>
                    <h4 class="font-headline-sm text-headline-sm">{{ __('Free Delivery Above EGP 500') }}</h4>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ __('Cairo, Giza, Alex & Nationwide') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-2xl text-secondary-container">verified</span>
                <div>
                    <h4 class="font-headline-sm text-headline-sm">{{ __('100% Genuine Products') }}</h4>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ __('Authorized brand warranties') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Multi-Column Links -->
    <div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-xl grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-space-lg">
        <div class="flex flex-col gap-space-xs">
            <h5 class="font-headline-sm text-headline-sm mb-space-xs text-on-surface">{{ __('Categories') }}</h5>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}">{{ __('Electronics') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.show', ['category' => 'mobiles-tablets']) }}">{{ __('Mobiles & Tablets') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.show', ['category' => 'womens-fashion']) }}">{{ __('Fashion Hub') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.show', ['category' => 'supermarket']) }}">{{ __('Nile Supermarket') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}">{{ __('Large Appliances') }}</a>
            <a class="font-body-sm text-body-sm text-primary font-bold hover:underline" href="{{ route($lp.'categories.index') }}">{{ __('View All Categories →') }}</a>
        </div>
        <div class="flex flex-col gap-space-xs">
            <h5 class="font-headline-sm text-headline-sm mb-space-xs text-on-surface">{{ __('Customer Care') }}</h5>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Help Center') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Track Order') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Returns & Refunds') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Shipping Rates') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Report a Problem') }}</a>
        </div>
        <div class="flex flex-col gap-space-xs">
            <h5 class="font-headline-sm text-headline-sm mb-space-xs text-on-surface">{{ __('About Shaabyati') }}</h5>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('About Us') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Careers') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Press Releases') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Sustainability') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Investor Relations') }}</a>
        </div>
        <div class="flex flex-col gap-space-xs">
            <h5 class="font-headline-sm text-headline-sm mb-space-xs text-on-surface">{{ __('Policies & Terms') }}</h5>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Terms of Sale') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Privacy Policy') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Consumer Rights') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Warranty Terms') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Security Center') }}</a>
        </div>
        <div class="flex flex-col gap-space-xs">
            <h5 class="font-headline-sm text-headline-sm mb-space-xs text-on-surface">{{ __('Shaabyati Services') }}</h5>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('NilePay Wallet') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('NileExpress Logistics') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Sell on Shaabyati') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Affiliate Program') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="#">{{ __('Corporate Buying') }}</a>
        </div>
        <div class="flex flex-col gap-space-xs">
            <h5 class="font-headline-sm text-headline-sm mb-space-xs text-on-surface">{{ __('Popular Searches') }}</h5>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.subcategory', ['category' => 'appliances', 'subcategory' => 'air-fryers']) }}">{{ __('Air Fryers Egypt') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']) }}">{{ __('PS5 Consoles') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartwatches']) }}">{{ __('Smart Watches') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.subcategory', ['category' => 'mens-fashion', 'subcategory' => 'footwear']) }}">{{ __('Running Shoes') }}</a>
            <a class="font-body-sm text-body-sm text-on-surface-variant hover:text-on-surface" href="{{ route($lp.'categories.subcategory', ['category' => 'appliances', 'subcategory' => 'coffee-makers']) }}">{{ __('Espresso Machines') }}</a>
        </div>
    </div>

    <!-- App Downloads & Payment Options -->
    <div class="bg-surface-container py-space-md">
        <div class="max-w-[1440px] mx-auto px-gutter-desktop flex flex-col md:flex-row items-center justify-between gap-space-md">
            <div class="flex items-center gap-space-md flex-wrap">
                <span class="font-headline-sm text-headline-sm text-on-surface">{{ __('Get Shaabyati App:') }}</span>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-sm py-1 bg-primary text-on-primary rounded font-label-badge text-label-badge cursor-pointer hover:bg-primary-container transition-colors">App Store</span>
                    <span class="px-space-sm py-1 bg-primary text-on-primary rounded font-label-badge text-label-badge cursor-pointer hover:bg-primary-container transition-colors">Google Play</span>
                    <span class="px-space-sm py-1 bg-primary text-on-primary rounded font-label-badge text-label-badge cursor-pointer hover:bg-primary-container transition-colors">AppGallery</span>
                </div>
            </div>
            <div class="flex items-center gap-space-sm flex-wrap">
                <span class="font-body-sm text-body-sm text-on-surface-variant">{{ __('Accepted Payments:') }}</span>
                <div class="flex items-center gap-space-xs">
                    <span class="px-space-xs py-0.5 bg-surface-container-lowest text-on-surface font-label-badge text-label-badge rounded font-bold shadow-sm">VISA</span>
                    <span class="px-space-xs py-0.5 bg-surface-container-lowest text-on-surface font-label-badge text-label-badge rounded font-bold shadow-sm">Mastercard</span>
                    <span class="px-space-xs py-0.5 bg-surface-container-lowest text-on-surface font-label-badge text-label-badge rounded font-bold shadow-sm">Meeza</span>
                    <span class="px-space-xs py-0.5 bg-surface-container-lowest text-on-surface font-label-badge text-label-badge rounded font-bold shadow-sm">valU BNPL</span>
                    <span class="px-space-xs py-0.5 bg-surface-container-lowest text-on-surface font-label-badge text-label-badge rounded font-bold shadow-sm">Fawry</span>
                    <span class="px-space-xs py-0.5 bg-surface-container-lowest text-on-surface font-label-badge text-label-badge rounded font-bold shadow-sm">COD</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Copyright & Brand -->
    <div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-md flex flex-col sm:flex-row items-center justify-between gap-space-md text-center">
        <a href="{{ route($lp.'store.index') }}" class="inline-flex items-center" aria-label="Shaabyati — شعبياتي">
            <x-brand-logo variant="horizontal" theme="light" size="36" class="h-9 sm:h-10 w-auto object-contain transition-transform hover:scale-105" />
        </a>
        <p class="font-body-sm text-body-sm text-on-surface-variant">
            &copy; {{ date('Y') }} {{ __('Shaabyati E-Commerce S.A.E. All rights reserved. Registered in Egypt.') }}
        </p>
    </div>
</footer>
