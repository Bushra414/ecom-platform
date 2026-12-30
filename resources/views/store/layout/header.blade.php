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
            </div>

            <!-- Global / Contextual Search Bar with Real Scope Selector (Desktop) -->
            <div class="hidden md:block flex-1 max-w-3xl mx-space-sm relative" data-search-wrapper>
                <form action="{{ $searchAction }}" method="GET" class="h-10 flex items-stretch rounded-lg overflow-hidden bg-white shadow-sm focus-within:ring-2 focus-within:ring-[#E89725]/70 transition-shadow">
                    @if($mode === 'district' && $currentDistrict)
                        <div class="flex items-center bg-amber-50 text-amber-900 border-e border-amber-200/70 px-3 shrink-0 gap-1.5 text-xs font-semibold select-none" title="{{ $isArHeader ? 'تصفية حسب هذا السوق التجاري' : 'Filtered to this commercial district' }}">
                            <span class="material-symbols-outlined text-[15px] text-amber-600">location_on</span>
                            <span class="max-w-[120px] truncate">{{ $isArHeader ? $currentDistrict->name_ar : ($currentDistrict->name_en ?? $currentDistrict->name_ar) }}</span>
                            <a href="{{ route($lp.'shopping_mode.reset') }}" class="w-4 h-4 rounded-full bg-amber-200/80 hover:bg-amber-300 text-amber-900 flex items-center justify-center text-[10px] ms-0.5 transition-colors font-semibold" title="{{ $isArHeader ? 'العودة للتسوق العام' : 'Exit to General Shopping' }}">×</a>
                        </div>
                    @elseif($mode === 'shop' && $currentShop)
                        <div class="flex items-center bg-amber-50 text-amber-900 border-e border-amber-200/70 px-3 shrink-0 gap-1.5 text-xs font-semibold select-none" title="{{ $isArHeader ? 'تصفية حسب هذا المحل المعتمد' : 'Filtered to this store' }}">
                            <span class="material-symbols-outlined text-[15px] text-amber-600">storefront</span>
                            <span class="max-w-[120px] truncate">{{ $isArHeader ? $currentShop->name_ar : ($currentShop->name_en ?? $currentShop->name_ar) }}</span>
                            <a href="{{ route($lp.'shopping_mode.reset') }}" class="w-4 h-4 rounded-full bg-amber-200/80 hover:bg-amber-300 text-amber-900 flex items-center justify-center text-[10px] ms-0.5 transition-colors font-semibold" title="{{ $isArHeader ? 'العودة للتسوق العام' : 'Exit to General Shopping' }}">×</a>
                        </div>
                    @else
                        <div class="relative flex items-center bg-slate-50 hover:bg-slate-100 border-e border-slate-200 shrink-0 transition-colors">
                            <label for="header-search-category" class="sr-only">{{ __('All Departments') }}</label>
                            <select id="header-search-category"
                                    name="category"
                                    data-search-scope
                                    class="h-full max-w-[155px] ps-3 pe-7 bg-transparent border-0 text-xs font-medium text-[#0E1B2E] focus:outline-none focus:ring-0 appearance-none cursor-pointer truncate">
                                <option value="">{{ $isArHeader ? 'كل الأقسام' : 'All categories' }}</option>
                                @foreach($headerSearchCategories ?? [] as $catOption)
                                    <option value="{{ $catOption['slug'] }}" @selected(request('category') === $catOption['slug'])>
                                        {{ $isArHeader ? $catOption['name_ar'] : $catOption['name_en'] }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="material-symbols-outlined text-[16px] text-slate-500 pointer-events-none absolute end-2">expand_more</span>
                        </div>
                    @endif

                    <div class="relative flex-1 flex items-center min-w-0">
                        <input class="w-full h-full ps-3.5 pe-2 text-sm text-[#0E1B2E] bg-transparent border-0 focus:outline-none focus:ring-0 placeholder:text-slate-400"
                               name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder }}"
                               data-suggestions-url="{{ route($lp.'search.suggestions') }}"
                               data-search-url="{{ route($lp.'search.index') }}"
                               autocomplete="off" aria-autocomplete="list" type="text">

                        <kbd data-search-kbd class="hidden lg:inline-flex items-center justify-center w-5 h-5 me-2 rounded border border-slate-200 bg-slate-50 text-[11px] font-mono text-slate-400 shrink-0 {{ filled(request('q')) ? '!hidden' : '' }}">/</kbd>

                        <button type="button"
                                data-search-clear
                                aria-label="{{ $isArHeader ? 'مسح البحث' : 'Clear search' }}"
                                class="{{ filled(request('q')) ? 'inline-flex' : 'hidden' }} items-center justify-center w-7 h-7 me-1 rounded-md text-slate-400 hover:text-[#0E1B2E] hover:bg-slate-100 transition-colors shrink-0 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">close</span>
                        </button>

                        <span data-search-loader class="hidden items-center justify-center px-2 shrink-0" aria-hidden="true">
                            <span class="w-4 h-4 border-2 border-slate-300 border-t-[#0E1B2E] rounded-full animate-spin"></span>
                        </span>
                    </div>

                    <button class="bg-[#E89725] hover:bg-[#d88919] text-[#0E1B2E] px-4 flex items-center justify-center transition-colors shrink-0 cursor-pointer" type="submit" aria-label="{{ __('Search') }}">
                        <span class="material-symbols-outlined text-[20px]">search</span>
                    </button>
                </form>

                <!-- Desktop Autocomplete Dropdown -->
                <div data-search-dropdown
                     data-is-ar="{{ $isArHeader ? '1' : '0' }}"
                     data-label-recent="{{ $isArHeader ? 'عمليات البحث الأخيرة' : 'Recent searches' }}"
                     data-label-clear-recent="{{ $isArHeader ? 'مسح' : 'Clear' }}"
                     data-label-brands="{{ $isArHeader ? 'العلامات التجارية' : 'Brands' }}"
                     data-label-categories="{{ $isArHeader ? 'الأقسام' : 'Categories' }}"
                     data-label-stores="{{ $isArHeader ? 'متاجر موثقة' : 'Stores' }}"
                     data-label-products="{{ $isArHeader ? 'المنتجات' : 'Products' }}"
                     data-label-terms="{{ $isArHeader ? 'عمليات بحث مقترحة' : 'Suggested searches' }}"
                     data-label-popular="{{ $isArHeader ? 'الأكثر بحثاً' : 'Popular searches' }}"
                     data-label-view-all="{{ $isArHeader ? 'عرض كل النتائج عن' : 'View all results for' }}"
                     data-label-currency="{{ $isArHeader ? 'ج.م' : 'EGP' }}"
                     data-label-brand-badge="{{ $isArHeader ? 'ماركة رسمية' : 'Official brand' }}"
                     class="hidden absolute top-full inset-x-0 mt-1.5 bg-white text-[#0E1B2E] rounded-xl shadow-xl border border-slate-200 z-50 overflow-hidden max-h-[75vh] overflow-y-auto">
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
                        <img alt="Profile" class="hidden md:block w-8 h-8 rounded-full object-contain bg-[#0E1B2E] p-1"
                            src="{{ asset('images/shaabyati-logo.svg') }}">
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
                <a class="flex items-center gap-space-xs bg-primary-container hover:bg-white/10 border border-white/10 hover:border-[#E89725]/60 px-space-sm py-1.5 rounded-lg transition-colors" href="{{ route($lp.'cart.index') }}" aria-label="{{ __('Cart') }}">
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined text-2xl text-secondary-container">shopping_cart</span>
                        <span id="header-cart-count" class="absolute -top-1.5 -end-2 bg-secondary-container text-on-secondary-container font-label-badge text-label-badge px-1 rounded-full">{{ $cartCount }}</span>
                    </div>
                    <div class="leading-none text-left rtl:text-right hidden lg:block">
                        <span class="block font-body-sm text-body-sm text-slate-300">{{ __('Cart') }}</span>
                        <span id="header-cart-subtotal" class="font-price-sm text-price-sm text-white tabular-nums">{{ $isArHeader ? 'ج.م ' : 'EGP ' }}{{ number_format($cartSubtotal, 0) }}</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- Mobile Search Row (< 768px) -->
        <div class="md:hidden px-3 pb-2.5 relative" data-search-wrapper>
            <form action="{{ $searchAction }}" method="GET" class="h-10 flex items-stretch rounded-lg overflow-hidden bg-white shadow-sm focus-within:ring-2 focus-within:ring-[#E89725]/70">
                <input class="flex-1 min-w-0 px-3 text-sm text-[#0E1B2E] bg-transparent border-0 focus:outline-none focus:ring-0 placeholder:text-slate-400"
                       name="q" value="{{ request('q') }}" placeholder="{{ $searchPlaceholder }}"
                       data-suggestions-url="{{ route($lp.'search.suggestions') }}"
                       data-search-url="{{ route($lp.'search.index') }}"
                       autocomplete="off" aria-autocomplete="list" type="text">
                <button type="button"
                        data-search-clear
                        aria-label="{{ $isArHeader ? 'مسح البحث' : 'Clear search' }}"
                        class="{{ filled(request('q')) ? 'inline-flex' : 'hidden' }} items-center justify-center w-8 h-full text-slate-400 hover:text-[#0E1B2E] transition-colors shrink-0 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
                <span data-search-loader class="hidden items-center justify-center px-2 shrink-0" aria-hidden="true">
                    <span class="w-4 h-4 border-2 border-slate-300 border-t-[#0E1B2E] rounded-full animate-spin"></span>
                </span>
                <button class="bg-[#E89725] hover:bg-[#d88919] text-[#0E1B2E] px-4 flex items-center justify-center transition-colors shrink-0 cursor-pointer" type="submit" aria-label="{{ __('Search') }}">
                    <span class="material-symbols-outlined text-[20px]">search</span>
                </button>
            </form>

            <!-- Mobile Autocomplete Dropdown -->
            <div data-search-dropdown
                 data-is-ar="{{ $isArHeader ? '1' : '0' }}"
                 data-label-recent="{{ $isArHeader ? 'عمليات البحث الأخيرة' : 'Recent searches' }}"
                 data-label-clear-recent="{{ $isArHeader ? 'مسح' : 'Clear' }}"
                 data-label-brands="{{ $isArHeader ? 'العلامات التجارية' : 'Brands' }}"
                 data-label-categories="{{ $isArHeader ? 'الأقسام' : 'Categories' }}"
                 data-label-stores="{{ $isArHeader ? 'متاجر موثقة' : 'Stores' }}"
                 data-label-products="{{ $isArHeader ? 'المنتجات' : 'Products' }}"
                 data-label-terms="{{ $isArHeader ? 'عمليات بحث مقترحة' : 'Suggested searches' }}"
                 data-label-popular="{{ $isArHeader ? 'الأكثر بحثاً' : 'Popular searches' }}"
                 data-label-view-all="{{ $isArHeader ? 'عرض كل النتائج عن' : 'View all results for' }}"
                 data-label-currency="{{ $isArHeader ? 'ج.م' : 'EGP' }}"
                 data-label-brand-badge="{{ $isArHeader ? 'ماركة رسمية' : 'Official brand' }}"
                 class="hidden absolute top-full inset-x-3 mt-1 bg-white text-[#0E1B2E] rounded-xl shadow-xl border border-slate-200 z-50 overflow-hidden max-h-[70vh] overflow-y-auto">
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

                        <!-- More Categories (Dynamic from DB taxonomy) -->
                        @php
                            $inlineHeaderSlugs = ['electronics', 'home-appliances', 'fashion-clothing'];
                            $moreHeaderCategories = collect($headerSearchCategories ?? [])
                                ->reject(fn ($cat) => in_array($cat['slug'] ?? '', $inlineHeaderSlugs, true))
                                ->values();
                        @endphp
                        @if($moreHeaderCategories->isNotEmpty())
                            <div class="relative group mega-menu-item py-1.5 lg:py-3 shrink-0">
                                <button type="button"
                                        class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                                        aria-haspopup="true">
                                    <span>{{ $isArHeader ? 'المزيد من الأقسام' : 'More Categories' }}</span>
                                    <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                                </button>
                                <div class="mega-menu-panel mega-align-right max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[680px] border border-outline-variant/30 text-left rtl:text-right shadow-xl">
                                    <div class="flex items-center justify-between border-b border-surface-container pb-2 mb-space-sm">
                                        <h4 class="font-headline-sm text-headline-sm text-primary">
                                            {{ $isArHeader ? 'جميع الأقسام الأخرى' : 'Browse All Categories' }}
                                        </h4>
                                        <a href="{{ route($lp.'categories.index') }}" class="text-xs font-bold text-secondary hover:underline flex items-center gap-1">
                                            <span>{{ $isArHeader ? 'عرض الكل' : 'View All' }}</span>
                                            <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                        </a>
                                    </div>
                                    <ul class="grid grid-cols-3 gap-x-4 gap-y-2 font-body-sm text-body-sm text-on-surface-variant">
                                        @foreach($moreHeaderCategories as $cat)
                                            <li>
                                                <a href="{{ route($lp.'categories.show', ['category' => $cat['slug']]) }}"
                                                   class="block py-1 hover:text-primary hover:translate-x-0.5 rtl:hover:-translate-x-0.5 transition-all truncate">
                                                    {{ $isArHeader ? ($cat['name_ar'] ?? $cat['name_en']) : ($cat['name_en'] ?? $cat['name_ar']) }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif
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


