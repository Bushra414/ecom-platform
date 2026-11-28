@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $currentLang = app()->getLocale();
    $targetLang = $currentLang === 'ar' ? 'en' : 'ar';
    $targetLabel = $currentLang === 'ar' ? 'English' : 'العربية';
    $mode = $shoppingMode ?? 'general';
    $currentDistrict = $activeDistrict ?? null;
    $currentShop = $activeShop ?? null;
@endphp

<header class="fixed top-0 left-0 right-0 z-50 bg-primary text-on-primary shadow-[0_1px_8px_rgba(0,0,0,0.12)]">
    <div class="flex flex-col justify-between">
        <!-- Top Main Navigation Bar -->
        <div class="h-14 md:h-16 px-3 sm:px-gutter-desktop flex items-center justify-between gap-2 sm:gap-space-md max-w-[1440px] mx-auto w-full">
            <!-- Brand Logo & Location Deliver-to -->
            <div class="flex items-center gap-2 sm:gap-space-md shrink-0">
                <a class="flex items-center" href="{{ route($lp.'store.index') }}" aria-label="Shaabyati — شعبياتي">
                    <x-brand-logo variant="horizontal" theme="dark" size="44" class="h-9 sm:h-11 md:h-12 w-auto object-contain shrink-0 drop-shadow-sm transition-transform hover:scale-105" />
                </a>
                @php
                    $isArHeader = app()->getLocale() === 'ar';
                    $deliveryLabel = $isArHeader
                        ? ($headerDeliveryLocation['label_ar'] ?? 'القاهرة، مصر')
                        : ($headerDeliveryLocation['label_en'] ?? 'Cairo, Egypt');
                    $cartCount = (int) ($headerCartSummary['count'] ?? 0);
                    $cartSubtotal = (float) ($headerCartSummary['subtotal'] ?? 0.0);
                    $wishlistTotal = (int) ($headerWishlistCount ?? 0);

                    $searchPlaceholder = match($mode) {
                        'district' => $currentDistrict ? ($isArHeader ? "ابحث في محلات {$currentDistrict->name_ar}..." : "Search within {$currentDistrict->name_en}...") : ($isArHeader ? 'ابحث في محلات السوق التجاري...' : 'Search within commercial district...'),
                        'shop' => $currentShop ? ($isArHeader ? "ابحث في مخزون {$currentShop->name_ar}..." : "Search within {$currentShop->name_en}...") : ($isArHeader ? 'ابحث في هذا المحل...' : 'Search within store...'),
                        default => __('Search for products, brands, and stores...'),
                    };

                    $searchAction = match($mode) {
                        'district' => $currentDistrict ? route($lp.'districts.show', ['slug' => $currentDistrict->slug]) : route($lp.'search.index'),
                        'shop' => $currentShop ? route($lp.'shops.show', ['slug' => $currentShop->slug]) : route($lp.'search.index'),
                        default => route($lp.'search.index'),
                    };
                @endphp
                <button id="deliver-to-trigger" class="hidden sm:flex items-center gap-space-xs bg-primary-container hover:bg-surface-variant hover:text-on-surface px-space-sm py-1 rounded transition-colors text-left rtl:text-right cursor-pointer" type="button" aria-haspopup="dialog" aria-controls="deliver-to-modal">
                    <span class="material-symbols-outlined text-secondary-container text-base">location_on</span>
                    <div class="leading-none">
                        @if($mode === 'district' && $currentDistrict)
                            <span class="block font-body-sm text-body-sm text-secondary-container font-semibold">{{ $isArHeader ? 'سوق تجاري' : 'District' }}</span>
                            <span id="header-delivery-label" class="font-label-button text-label-button text-on-primary truncate max-w-[160px] block font-bold">{{ $isArHeader ? $currentDistrict->name_ar : ($currentDistrict->name_en ?? $currentDistrict->name_ar) }}</span>
                        @elseif($mode === 'shop' && $currentShop)
                            <span class="block font-body-sm text-body-sm text-secondary-container font-semibold">{{ $isArHeader ? 'متجر معتمد' : 'Store' }}</span>
                            <span id="header-delivery-label" class="font-label-button text-label-button text-on-primary truncate max-w-[160px] block font-bold">{{ $isArHeader ? $currentShop->name_ar : ($currentShop->name_en ?? $currentShop->name_ar) }}</span>
                        @else
                            <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Deliver to') }}</span>
                            <span id="header-delivery-label" class="font-label-button text-label-button text-on-primary truncate max-w-[160px] block">{{ $deliveryLabel }}</span>
                        @endif
                    </div>
                    <span class="material-symbols-outlined text-sm text-on-primary-container">expand_more</span>
                </button>
            </div>

            <!-- Global / Contextual Search Bar with Scope (Desktop) -->
            <div class="hidden md:block flex-1 max-w-3xl mx-space-sm relative" data-search-wrapper>
                <form action="{{ $searchAction }}" method="GET" class="flex items-stretch rounded-xl overflow-hidden bg-surface-container-lowest shadow-sm">
                    @if($mode === 'district' && $currentDistrict)
                        <div class="relative flex items-center bg-amber-50 text-amber-900 border-r rtl:border-r-0 rtl:border-l border-amber-200/60 px-3 shrink-0 gap-1.5 text-xs font-bold select-none" title="{{ $isArHeader ? 'تصفية حسب هذا السوق التجاري' : 'Filtered to this commercial district' }}">
                            <span class="material-symbols-outlined text-sm text-amber-600">location_on</span>
                            <span class="max-w-[130px] truncate">{{ $isArHeader ? $currentDistrict->name_ar : ($currentDistrict->name_en ?? $currentDistrict->name_ar) }}</span>
                            <a href="{{ route($lp.'shopping_mode.reset') }}" class="w-4 h-4 rounded-full bg-amber-200/80 hover:bg-amber-300 text-amber-900 flex items-center justify-center text-[10px] ml-0.5 rtl:ml-0 rtl:mr-0.5 transition font-bold" title="{{ $isArHeader ? 'العودة للتسوق العام' : 'Exit to General Shopping' }}">✕</a>
                        </div>
                    @elseif($mode === 'shop' && $currentShop)
                        <div class="relative flex items-center bg-amber-50 text-amber-900 border-r rtl:border-r-0 rtl:border-l border-amber-200/60 px-3 shrink-0 gap-1.5 text-xs font-bold select-none" title="{{ $isArHeader ? 'تصفية حسب هذا المحل المعتمد' : 'Filtered to this store' }}">
                            <span class="material-symbols-outlined text-sm text-amber-600">storefront</span>
                            <span class="max-w-[130px] truncate">{{ $isArHeader ? $currentShop->name_ar : ($currentShop->name_en ?? $currentShop->name_ar) }}</span>
                            <a href="{{ route($lp.'shopping_mode.reset') }}" class="w-4 h-4 rounded-full bg-amber-200/80 hover:bg-amber-300 text-amber-900 flex items-center justify-center text-[10px] ml-0.5 rtl:ml-0 rtl:mr-0.5 transition font-bold" title="{{ $isArHeader ? 'العودة للتسوق العام' : 'Exit to General Shopping' }}">✕</a>
                        </div>
                    @else
                        <a href="{{ route($lp.'store.index') }}" class="relative flex items-center bg-surface-container-low text-on-surface px-space-md border-r rtl:border-r-0 rtl:border-l border-outline-variant shrink-0 cursor-pointer hover:bg-surface-container transition-colors" title="{{ __('All Departments') }}">
                            <span class="font-body-sm text-body-sm select-none pr-space-xs rtl:pr-0 rtl:pl-space-xs">{{ __('All Departments') }}</span>
                            <span class="material-symbols-outlined text-sm">arrow_drop_down</span>
                        </a>
                    @endif
                    <input class="w-full px-space-md py-space-sm font-body-md text-body-md text-on-surface bg-transparent focus:outline-none placeholder:text-outline"
                        name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder }}" data-suggestions-url="{{ route($lp.'search.suggestions') }}" data-search-url="{{ route($lp.'search.index') }}" autocomplete="off" aria-autocomplete="list" type="text">
                    <span data-search-loader class="hidden items-center justify-center px-2 shrink-0" aria-hidden="true">
                        <span class="w-4 h-4 border-2 border-slate-300 border-t-[#091426] rounded-full animate-spin"></span>
                    </span>
                    <button class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container px-space-lg flex items-center justify-center transition-colors shrink-0 cursor-pointer" type="submit">
                        <span class="material-symbols-outlined font-bold text-xl">search</span>
                    </button>
                </form>

                <!-- Desktop Autocomplete Dropdown -->
                <div data-search-dropdown
                     data-is-ar="{{ $isArHeader ? '1' : '0' }}"
                     data-label-brands="{{ $isArHeader ? 'الماركات الرسمية' : 'Official Brands' }}"
                     data-label-categories="{{ $isArHeader ? 'الأقسام' : 'Categories' }}"
                     data-label-products="{{ $isArHeader ? 'المنتجات' : 'Products' }}"
                     data-label-terms="{{ $isArHeader ? 'عمليات بحث مقترحة' : 'Suggested Searches' }}"
                     data-label-popular="{{ $isArHeader ? 'الأكثر بحثاً' : 'Most Searched' }}"
                     data-label-view-all="{{ $isArHeader ? 'عرض كل النتائج عن' : 'View all results for' }}"
                     data-label-currency="{{ $isArHeader ? 'ج.م' : 'EGP' }}"
                     data-label-brand-badge="{{ $isArHeader ? 'ماركة رسمية' : 'Official Brand' }}"
                     class="hidden absolute top-full inset-x-0 mt-1.5 bg-white text-[#091426] rounded-xl shadow-2xl border border-slate-200 z-50 overflow-hidden max-h-[75vh] overflow-y-auto">
                </div>
            </div>

            <!-- Right Controls: Language, Account, Orders, Wishlist, Cart -->
            <div class="flex items-center gap-3 sm:gap-space-md shrink-0">
                <!-- Language Switcher -->
                <a href="{{ LaravelLocalization::getLocalizedURL($targetLang, url()->current()) }}"
                   class="font-label-button text-label-button text-on-primary-container hover:text-on-primary transition-colors flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-base">language</span>
                    <span class="hidden xl:inline">{{ $targetLabel }}</span>
                </a>

                <!-- Account & Lists -->
                <div class="flex items-center gap-space-xs cursor-pointer group">
                    @auth
                        <div class="w-8 h-8 rounded-full bg-secondary-container text-on-secondary-container font-mono font-bold flex items-center justify-center text-xs shrink-0">
                            {{ strtoupper(substr(auth()->user()->name ?? 'C', 0, 1)) }}
                        </div>
                        <div class="hidden md:block leading-none text-left rtl:text-right">
                            <span class="block font-body-sm text-body-sm text-on-primary-container truncate max-w-[120px]">{{ auth()->user()->name }}</span>
                            <a href="{{ route($lp . auth()->user()->getDashboardRouteName()) }}" class="font-label-button text-label-button text-on-primary group-hover:text-secondary-container flex items-center">
                                {{ __('Account') }}<span class="material-symbols-outlined text-xs">expand_more</span>
                            </a>
                        </div>
                    @else
                        <a href="{{ route($lp.'login') }}" class="md:hidden flex items-center text-on-primary hover:text-secondary-container" aria-label="{{ __('Account') }}">
                            <span class="material-symbols-outlined text-2xl">person</span>
                        </a>
                        <img alt="Profile" class="hidden md:block w-8 h-8 rounded-full object-cover"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAU1vVF6O9M8B3eAS-dkYRiYnxX2kYeoSqjqvxSwoC5rYW_H6nyFTTIzd2JqEETRgYE0f021nWyMRevo182VMqlwGA7Y3qYnv1xXDQbLBw4e2EX_Asq_sEpzi1WVLO0SV01T4JXB5Taf_P21URpn8dvtn8karZSfmc9X1jEv-vjw-83vpYDmO_fIXbsiYqWYJNiR5Nvov2I3H9t8vw71Ba5xQ3mGWYeqYZlX7JPe4Q3HkuieEweux2n">
                        <div class="hidden md:block leading-none text-left rtl:text-right">
                            <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Hello, Shopper') }}</span>
                            <a href="{{ route($lp.'login') }}" class="font-label-button text-label-button text-on-primary group-hover:text-secondary-container flex items-center">
                                {{ __('Account') }}<span class="material-symbols-outlined text-xs">expand_more</span>
                            </a>
                        </div>
                    @endauth
                </div>

                <!-- Returns & Orders -->
                <a class="hidden lg:block leading-none text-left rtl:text-right cursor-pointer" href="{{ auth()->check() ? route($lp . auth()->user()->getOrdersRouteName()) : route($lp.'login') }}">
                    <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Returns') }}</span>
                    <span class="font-label-button text-label-button text-on-primary">{{ __('& Orders') }}</span>
                </a>

                <!-- Wishlist -->
                <a class="relative flex items-center text-on-primary hover:text-secondary-container transition-colors" href="{{ auth()->check() ? route($lp.'customer.wishlist.index') : route($lp.'login') }}" aria-label="{{ __('Wishlist') }}">
                    <span class="material-symbols-outlined text-2xl">favorite</span>
                    <span id="header-wishlist-count" class="absolute -top-1.5 -end-2 bg-error text-on-error font-label-badge text-label-badge px-1 rounded-full {{ $wishlistTotal === 0 ? 'opacity-70' : '' }}">{{ $wishlistTotal }}</span>
                </a>

                <!-- Cart -->
                <a class="flex items-center gap-space-xs bg-primary-container hover:bg-surface-variant hover:text-on-surface px-space-sm py-1.5 rounded transition-colors" href="{{ route($lp.'cart.index') }}" aria-label="{{ __('Cart') }}">
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined text-2xl text-secondary-container">shopping_cart</span>
                        <span id="header-cart-count" class="absolute -top-1.5 -end-2 bg-secondary-container text-on-secondary-container font-label-badge text-label-badge px-1 rounded-full">{{ $cartCount }}</span>
                    </div>
                    <div class="leading-none text-left rtl:text-right hidden lg:block">
                        <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Cart') }}</span>
                        <span id="header-cart-subtotal" class="font-price-sm text-price-sm text-on-primary">{{ $isArHeader ? 'ج.م ' : 'EGP ' }}{{ number_format($cartSubtotal, 0) }}</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- Mobile Search Row (< 768px) -->
        <div class="md:hidden px-3 pb-2.5 relative" data-search-wrapper>
            <form action="{{ $searchAction }}" method="GET" class="flex items-stretch rounded-xl overflow-hidden bg-surface-container-lowest shadow-sm">
                <input class="w-full px-3 py-2 font-body-md text-body-md text-on-surface bg-transparent focus:outline-none placeholder:text-outline"
                    name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder }}" data-suggestions-url="{{ route($lp.'search.suggestions') }}" data-search-url="{{ route($lp.'search.index') }}" autocomplete="off" aria-autocomplete="list" type="text">
                <span data-search-loader class="hidden items-center justify-center px-2 shrink-0" aria-hidden="true">
                    <span class="w-4 h-4 border-2 border-slate-300 border-t-[#091426] rounded-full animate-spin"></span>
                </span>
                <button class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container px-4 flex items-center justify-center transition-colors shrink-0 cursor-pointer" type="submit" aria-label="{{ __('Search') }}">
                    <span class="material-symbols-outlined font-bold text-xl">search</span>
                </button>
            </form>

            <!-- Mobile Autocomplete Dropdown -->
            <div data-search-dropdown
                 data-is-ar="{{ $isArHeader ? '1' : '0' }}"
                 data-label-brands="{{ $isArHeader ? 'الماركات الرسمية' : 'Official Brands' }}"
                 data-label-categories="{{ $isArHeader ? 'الأقسام' : 'Categories' }}"
                 data-label-products="{{ $isArHeader ? 'المنتجات' : 'Products' }}"
                 data-label-terms="{{ $isArHeader ? 'عمليات بحث مقترحة' : 'Suggested Searches' }}"
                 data-label-view-all="{{ $isArHeader ? 'عرض كل النتائج عن' : 'View all results for' }}"
                 data-label-currency="{{ $isArHeader ? 'ج.م' : 'EGP' }}"
                 data-label-brand-badge="{{ $isArHeader ? 'ماركة رسمية' : 'Official Brand' }}"
                 class="hidden absolute top-full inset-x-3 mt-1 bg-white text-[#091426] rounded-xl shadow-2xl border border-slate-200 z-50 overflow-hidden max-h-[70vh] overflow-y-auto">
            </div>
        </div>

        <!-- Secondary Categories Mega-Menu Strip -->
        <div class="h-12 bg-primary-container text-on-primary flex items-center mega-nav-strip">
            <div class="px-3 sm:px-gutter-desktop max-w-[1440px] mx-auto w-full flex items-center justify-between gap-2 sm:gap-space-sm relative">
                <nav class="flex items-center gap-2 sm:gap-space-sm text-on-primary-container relative w-full justify-between min-w-0">
                    <div class="flex items-center gap-3 sm:gap-space-sm min-w-0 flex-1 overflow-x-auto overflow-y-hidden lg:overflow-visible no-scrollbar whitespace-nowrap">
                        <!-- Storefront Home Link -->
                        <a href="{{ route($lp.'store.index') }}" class="font-body-md text-body-md text-on-primary flex items-center gap-1 hover:text-secondary-container transition-colors py-1 shrink-0 font-bold">
                            <span class="material-symbols-outlined text-base">home</span>
                            <span>{{ __('Home') }}</span>
                        </a>

                        <!-- Commercial Districts Hub -->
                        <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'districts.index') }}"
                               aria-haspopup="true">
                                <span class="material-symbols-outlined text-base text-secondary-container">location_city</span>
                                <span>{{ $isArHeader ? 'الأسواق والشوارع التجارية' : 'Commercial Districts' }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[580px] grid grid-cols-2 gap-space-md border border-outline-variant/30 text-left rtl:text-right shadow-xl">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-sm text-[#E89725]">store</span>
                                        <span>{{ $isArHeader ? 'أشهر الشوارع التجارية بمصر' : 'Iconic Commercial Streets' }}</span>
                                    </h4>
                                    <ul class="space-y-1.5 font-body-sm text-body-sm text-on-surface-variant">
                                        <li>
                                            <a href="{{ route($lp.'districts.show', ['slug' => 'abdel-aziz-street']) }}" class="hover:text-primary flex items-center justify-between">
                                                <span>{{ $isArHeader ? 'شارع عبد العزيز (وسط البلد)' : 'Abdel Aziz St (Downtown)' }}</span>
                                                <span class="text-[10px] bg-amber-50 text-amber-800 font-bold px-1.5 py-0.5 rounded">{{ $isArHeader ? 'إلكترونيات وأجهزة' : 'Electronics' }}</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route($lp.'districts.show', ['slug' => 'el-bustan-computer-mall']) }}" class="hover:text-primary flex items-center justify-between">
                                                <span>{{ $isArHeader ? 'مول البستان (التحرير)' : 'El Bustan Mall (Tahrir)' }}</span>
                                                <span class="text-[10px] bg-blue-50 text-blue-800 font-bold px-1.5 py-0.5 rounded">{{ $isArHeader ? 'كمبيوتر وقطع غيار' : 'Computers & PC' }}</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="{{ route($lp.'districts.show', ['slug' => 'el-mosky-commercial-district']) }}" class="hover:text-primary flex items-center justify-between">
                                                <span>{{ $isArHeader ? 'الموسكي والعتبة' : 'El Mosky (Attaba)' }}</span>
                                                <span class="text-[10px] bg-emerald-50 text-emerald-800 font-bold px-1.5 py-0.5 rounded">{{ $isArHeader ? 'جملة وقطاعي' : 'Wholesale & Home' }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <div>
                                        <span class="font-label-badge text-label-badge text-[#E89725] font-bold uppercase">{{ $isArHeader ? 'تسوق محلي موثق' : 'Authentic Street Shopping' }}</span>
                                        <h5 class="font-headline-sm text-headline-sm text-on-surface mt-1">{{ $isArHeader ? 'أسعار المحلات الحقيقية' : 'Real Store Counter Prices' }}</h5>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $isArHeader ? 'تصفح مخزون محلات أشهر شوارع مصر مع ضمان رسمي واستلام فوري.' : 'Shop directly from physical street merchants with verified warranties.' }}</p>
                                    </div>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm font-bold" href="{{ route($lp.'districts.index') }}">
                                        <span>{{ $isArHeader ? 'استكشف كل الأسواق' : 'Explore All Districts' }}</span>
                                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Verified Shops Hub -->
                        <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'shops.index') }}"
                               aria-haspopup="true">
                                <span class="material-symbols-outlined text-base text-secondary-container">storefront</span>
                                <span>{{ $isArHeader ? 'دليل المحلات' : 'Shop by Store' }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[560px] grid grid-cols-2 gap-space-md border border-outline-variant/30 text-left rtl:text-right shadow-xl">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-sm text-[#E89725]">verified</span>
                                        <span>{{ $isArHeader ? 'محلات ومعارض معتمدة' : 'Verified Storefronts' }}</span>
                                    </h4>
                                    <p class="text-xs text-on-surface-variant leading-relaxed mb-3">
                                        {{ $isArHeader ? 'تصفح مخزون المعارض والمحلات بشكل مباشر ومستقل دون خلط.' : 'Browse inventory directly from individual verified local merchants.' }}
                                    </p>
                                    <a href="{{ route($lp.'shops.index') }}" class="font-label-button text-label-button text-secondary flex items-center gap-1 font-bold">
                                        <span>{{ $isArHeader ? 'فتح دليل كل المحلات' : 'Open Shop Directory' }}</span>
                                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <div>
                                        <span class="font-label-badge text-label-badge text-emerald-700 font-bold uppercase">{{ $isArHeader ? 'استلام مباشر' : 'Direct Pickup' }}</span>
                                        <h5 class="font-headline-sm text-headline-sm text-on-surface mt-1">{{ $isArHeader ? 'استلام مباشر من المعرض' : 'Direct Store Pickup' }}</h5>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $isArHeader ? 'تحقق من توفر المنتجات بالمعرض واحجز طلبك للاستلام الفوري.' : 'Check store inventory availability and reserve for direct counter pickup.' }}</p>
                                    </div>
                                    <a class="font-label-button text-label-button text-primary flex items-center gap-1 mt-space-sm font-bold" href="{{ route($lp.'shops.index') }}">
                                        <span>{{ $isArHeader ? 'تصفح المعارض' : 'Browse Stores' }}</span>
                                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 1. Electronics -->
                        <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}"
                               aria-haspopup="true">
                                <span>{{ __('Electronics') }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[720px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}" class="hover:text-secondary-container">
                                            {{ $isArHeader ? 'لابتوب وكمبيوتر' : 'Laptops & Computers' }}
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=gaming" class="hover:text-primary">{{ $isArHeader ? 'لابتوب للألعاب' : 'Gaming Laptops' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=macbooks" class="hover:text-primary">{{ $isArHeader ? 'ماك بوك وألترابوك' : 'MacBooks & Ultrabooks' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=monitors" class="hover:text-primary">{{ $isArHeader ? 'شاشات كمبيوتر' : 'PC Monitors & Displays' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=accessories" class="hover:text-primary">{{ $isArHeader ? 'ملحقات الكمبيوتر' : 'Computer Accessories' }}</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}" class="hover:text-secondary-container">
                                            {{ $isArHeader ? 'صوتيات وسماعات' : 'Audio & Headphones' }}
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=overear" class="hover:text-primary">{{ $isArHeader ? 'سماعات عازلة للضوضاء' : 'Noise Cancelling Over-Ear' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=earbuds" class="hover:text-primary">{{ $isArHeader ? 'سماعات لاسلكية' : 'True Wireless Earbuds' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=soundbars" class="hover:text-primary">{{ $isArHeader ? 'ساوند بار ومسرح منزلي' : 'Soundbars & Home Audio' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=speakers" class="hover:text-primary">{{ $isArHeader ? 'مكبرات صوت بلوتوث' : 'Bluetooth Speakers' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'televisions']) }}" class="hover:text-primary">{{ $isArHeader ? 'شاشات وتلفزيونات ذكية' : 'Smart TVs & Screens' }}</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-secondary font-bold uppercase">{{ $isArHeader ? 'عرض مميز' : 'Featured Deal' }}</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">{{ $isArHeader ? 'وفر حتى 35% على أحدث التقنيات' : 'Save Up to 35% on Top Tech' }}</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $isArHeader ? 'أبل وسوني وأنكر وديل مع شحن شعبياتي السريع.' : 'Apple, Sony, Anker, Dell with Shaabyati Express shipping.' }}</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}">
                                        {{ $isArHeader ? 'تصفح الإلكترونيات' : 'Explore Electronics' }}<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Fashion (Women's, Men's & Kids) -->
                        <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'fashion-clothing']) }}"
                               aria-haspopup="true">
                                <span>{{ __('Fashion') }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[700px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.show', ['category' => 'womens-clothing']) }}" class="hover:text-secondary-container">
                                            {{ __("Women's Clothing") }}
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'womens-clothing']) }}" class="hover:text-primary">{{ $isArHeader ? 'فساتين وأوفرول' : 'Dresses & Jumpsuits' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'womens-clothing']) }}" class="hover:text-primary">{{ $isArHeader ? 'عبايات وأزياء محتشمة' : 'Abayas & Modest Wear' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'womens-clothing']) }}" class="hover:text-primary">{{ $isArHeader ? 'أحذية وحقائب' : 'Shoes & Handbags' }}</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.show', ['category' => 'mens-clothing']) }}" class="hover:text-secondary-container">
                                            {{ __("Men's Clothing") }}
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-clothing']) }}" class="hover:text-primary">{{ $isArHeader ? 'بولو وتيشيرت' : 'Polos & T-Shirts' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-clothing']) }}" class="hover:text-primary">{{ $isArHeader ? 'قمصان وبنطلونات' : 'Shirts, Jeans & Chinos' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-clothing']) }}" class="hover:text-primary">{{ $isArHeader ? 'أحذية وإكسسوارات' : 'Footwear & Accessories' }}</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <div>
                                        <span class="font-label-badge text-label-badge text-secondary font-bold uppercase">{{ __('Kids Clothing') }}</span>
                                        <h5 class="font-headline-sm text-headline-sm text-on-surface mt-1">{{ $isArHeader ? 'ملابس الأطفال والناشئين' : 'Baby, Toddlers & Juniors' }}</h5>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $isArHeader ? 'قطن مصري ناعم ومقاسات لجميع المراحل.' : 'Breathable Egyptian cotton essentials for every age stage.' }}</p>
                                    </div>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm font-bold" href="{{ route($lp.'categories.show', ['category' => 'kids-clothing']) }}">
                                        <span>{{ __('Shop All Kids') }}</span>
                                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 5. Home Appliances -->
                        <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}"
                               aria-haspopup="true">
                                <span>{{ __('Home Appliances') }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-right max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[680px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">{{ $isArHeader ? 'أجهزة منزلية كبرى' : 'Major Appliances' }}</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators']) }}" class="hover:text-primary">{{ $isArHeader ? 'ثلاجات وديب فريزر' : 'Refrigerators & Freezers' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines']) }}" class="hover:text-primary">{{ $isArHeader ? 'غسالات ملابس' : 'Washing Machines' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'air-conditioners']) }}" class="hover:text-primary">{{ $isArHeader ? 'تكييفات وأجهزة تبريد' : 'Air Conditioners' }}</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">{{ $isArHeader ? 'المطبخ والعناية' : 'Kitchen & Home Care' }}</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']) }}" class="hover:text-primary">{{ $isArHeader ? 'أجهزة المطبخ' : 'Kitchen Appliances' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}" class="hover:text-primary">{{ $isArHeader ? 'قلايات هوائية وميكروويف' : 'Air Fryers & Microwaves' }}</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}" class="hover:text-primary">{{ $isArHeader ? 'مكانس وأجهزة المعيشة' : 'Vacuum Cleaners & Small Tech' }}</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-on-tertiary-container font-bold uppercase">{{ $isArHeader ? 'ضمان رسمي معتمد' : 'Authorized Egypt Agents' }}</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">{{ $isArHeader ? 'توصيل وتركيب منزلي' : 'Free Doorstep Delivery' }}</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $isArHeader ? 'ضمان الوكيل الرسمي المعتمد وخدمات المعاينة والتوصيل الفوري.' : 'Official brand warranty and verified installation technicians.' }}</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm font-bold" href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}">
                                        <span>{{ $isArHeader ? 'عرض كل الأجهزة' : 'View All Appliances' }}</span>
                                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mega Deals Highlight -->
                    <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                        <a class="flex items-center gap-space-xs bg-error text-on-error px-space-sm py-1 rounded shrink-0 hover:bg-on-error-container transition-colors cursor-pointer"
                           href="{{ route($lp.'store.index') }}#deals"
                           aria-haspopup="true">
                            <span class="material-symbols-outlined text-base">local_fire_department</span>
                            <span class="font-label-button text-label-button uppercase">{{ __('Mega Deals') }}</span>
                            <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                        </a>
                        <div class="mega-menu-panel mega-align-right max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[620px] grid grid-cols-2 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                            <div>
                                <h4 class="font-headline-sm text-headline-sm text-error mb-space-xs border-b border-surface-container pb-1">{{ $isArHeader ? 'أقوى عروض التصفية' : 'Flash Clearance Hotspots' }}</h4>
                                <ul class="space-y-1.5 font-body-sm text-body-sm text-on-surface-variant">
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>{{ $isArHeader ? 'شاشات وصوتيات' : 'Smart TVs & Sound' }}</span>
                                        <span class="font-bold text-error">{{ $isArHeader ? 'حتى 60%' : 'Up to 60%' }}</span>
                                    </li>
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>{{ $isArHeader ? 'هواتف وساعات ذكية' : 'Smartphones & Wearables' }}</span>
                                        <span class="font-bold text-error">{{ $isArHeader ? 'حتى 35%' : 'Up to 35%' }}</span>
                                    </li>
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>{{ $isArHeader ? 'قلايات وأجهزة مطبخ' : 'Air Fryers & Kitchen' }}</span>
                                        <span class="font-bold text-error">{{ $isArHeader ? 'حتى 50%' : 'Up to 50%' }}</span>
                                    </li>
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>{{ $isArHeader ? 'عروض الشاشات السريعة' : 'Smart TV Flash Deals' }}</span>
                                        <span class="font-bold text-error">{{ $isArHeader ? 'وفر حتى 30%' : 'Save up to 30%' }}</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="bg-error-container/40 rounded-xl p-space-md flex flex-col justify-between">
                                <div>
                                    <span class="font-label-badge text-label-badge text-error font-bold uppercase">{{ $isArHeader ? 'كمية محدودة' : 'Limited Time Stock' }}</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface mt-1">{{ $isArHeader ? 'عروض العد التنازلي' : 'Countdown Steals' }}</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">{{ $isArHeader ? 'تخفيضات حصرية تتجدد كل ساعة للمتسوقين في مصر.' : 'Exclusive flash discounts refreshed hourly for Egyptian shoppers.' }}</p>
                                </div>
                                <a class="font-label-button text-label-button text-error flex items-center gap-1 mt-space-sm font-bold" href="{{ route($lp.'store.index') }}#deals">
                                    {{ $isArHeader ? 'عرض كل عروض اليوم' : 'View All Deals Today' }}<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>

<!-- Deliver-To Location Selector Modal -->
<div id="deliver-to-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="deliver-to-modal-title">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-lowest text-on-surface border border-outline-variant/30 shadow-2xl overflow-hidden">
        <div class="bg-[#0E1B2E] text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#E89725]">location_on</span>
                <h3 id="deliver-to-modal-title" class="font-bold text-base">
                    {{ $isArHeader ? 'اختر منطقة التوصيل أو تصفح الأسواق' : 'Choose Delivery Location or Browse Districts' }}
                </h3>
            </div>
            <button type="button" id="deliver-to-close" class="p-1 rounded-lg hover:bg-white/10 text-slate-300 hover:text-white transition" aria-label="Close">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <form method="POST" action="{{ route($lp.'store.delivery_location.update') }}" class="p-6 space-y-4">
            @csrf

            @if(isset($headerSavedAddresses) && $headerSavedAddresses->isNotEmpty())
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">
                        {{ $isArHeader ? 'عناوينك المحفوظة' : 'Your Saved Addresses' }}
                    </label>
                    <div class="space-y-2 max-h-40 overflow-y-auto">
                        @foreach($headerSavedAddresses as $savedAddr)
                            <label class="flex items-start gap-2.5 p-3 rounded-xl border border-outline-variant/40 hover:border-primary cursor-pointer transition bg-surface-container-low/40">
                                <input type="radio" name="address_id" value="{{ $savedAddr->id }}"
                                       {{ ((int) ($headerDeliveryLocation['address_id'] ?? 0) === $savedAddr->id) ? 'checked' : '' }}
                                       class="mt-1 text-primary focus:ring-primary">
                                <div class="min-w-0 flex-1 text-xs">
                                    <div class="font-bold text-on-surface flex items-center gap-2">
                                        <span>{{ $savedAddr->title }}</span>
                                        @if($savedAddr->is_default)
                                            <span class="px-1.5 py-0.5 rounded bg-secondary-container text-on-secondary-container text-[10px] font-bold">
                                                {{ $isArHeader ? 'افتراضي' : 'Default' }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-on-surface-variant truncate mt-0.5">{{ $savedAddr->formattedLocation() }} — {{ $savedAddr->street_address }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="relative flex items-center py-1">
                    <div class="grow border-t border-outline-variant/30"></div>
                    <span class="mx-3 text-[11px] font-bold uppercase text-on-surface-variant">{{ $isArHeader ? 'أو اختر منطقة' : 'OR PICK AREA' }}</span>
                    <div class="grow border-t border-outline-variant/30"></div>
                </div>
            @endif

            @if(isset($headerGovernorates) && $headerGovernorates->isNotEmpty())
                @php
                    $govCitiesMap = $headerGovernorates->mapWithKeys(fn ($gov) => [
                        $gov->id => $gov->cities->map(fn ($city) => [
                            'id' => $city->id,
                            'name' => $isArHeader ? $city->name_ar : ($city->name_en ?? $city->name_ar),
                        ])->values()->all(),
                    ])->all();
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" data-governorate-cities='@json($govCitiesMap)'>
                    <div>
                        <label for="header-governorate-select" class="block text-xs font-semibold text-on-surface-variant mb-1">
                            {{ $isArHeader ? 'المحافظة' : 'Governorate' }}
                        </label>
                        <select id="header-governorate-select" name="governorate_id" class="w-full rounded-xl border-outline-variant/50 bg-surface-container-low text-sm text-on-surface focus:ring-primary focus:border-primary">
                            <option value="">{{ $isArHeader ? 'اختر المحافظة...' : 'Select Governorate...' }}</option>
                            @foreach($headerGovernorates as $gov)
                                <option value="{{ $gov->id }}" {{ ((int) ($headerDeliveryLocation['governorate_id'] ?? 0) === $gov->id) ? 'selected' : '' }}>
                                    {{ $isArHeader ? $gov->name_ar : ($gov->name_en ?? $gov->name_ar) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="header-city-select" class="block text-xs font-semibold text-on-surface-variant mb-1">
                            {{ $isArHeader ? 'المدينة / الحي' : 'City / Area' }}
                        </label>
                        <select id="header-city-select" name="city_id" class="w-full rounded-xl border-outline-variant/50 bg-surface-container-low text-sm text-on-surface focus:ring-primary focus:border-primary">
                            <option value="">{{ $isArHeader ? 'كل المدن' : 'All Cities' }}</option>
                        </select>
                    </div>
                </div>
            @else
                <p class="text-xs text-on-surface-variant">
                    {{ $isArHeader ? 'قم بتسجيل الدخول لإدارة عناوين التوصيل المحفوظة.' : 'Sign in to manage and select your saved delivery addresses.' }}
                </p>
            @endif

            <!-- Commercial Districts Quick-Picker -->
            @if(isset($availableDistricts) && $availableDistricts->isNotEmpty())
                <div class="space-y-2 pt-2 border-t border-outline-variant/30">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-on-surface flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm text-[#E89725]">location_city</span>
                            <span>{{ $isArHeader ? 'أو تصفح أشهر الشوارع والأسواق التجارية' : 'Or Browse Commercial Districts' }}</span>
                        </span>
                        <a href="{{ route($lp.'districts.index') }}" class="text-[11px] font-semibold text-secondary hover:underline">
                            {{ $isArHeader ? 'عرض الكل' : 'View All' }}
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                        @foreach($availableDistricts->take(6) as $dist)
                            <a href="{{ route($lp.'districts.show', ['slug' => $dist->slug]) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs border border-outline-variant/40 bg-surface-container-low hover:border-[#E89725] hover:bg-surface-container text-on-surface transition">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#E89725]"></span>
                                <span>{{ $isArHeader ? $dist->name_ar : ($dist->name_en ?? $dist->name_ar) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" id="deliver-to-cancel" class="px-4 py-2 rounded-xl text-xs font-bold text-on-surface-variant hover:bg-surface-container-low transition">
                    {{ $isArHeader ? 'إلغاء' : 'Cancel' }}
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm cursor-pointer">
                    {{ $isArHeader ? 'تطبيق الموقع' : 'Apply Location' }}
                </button>
            </div>
        </form>
    </div>
</div>


