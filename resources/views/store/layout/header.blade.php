@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $currentLang = app()->getLocale();
    $targetLang = $currentLang === 'ar' ? 'en' : 'ar';
    $targetLabel = $currentLang === 'ar' ? 'English' : 'العربية';
@endphp

<header class="fixed top-0 left-0 right-0 z-50 bg-primary text-on-primary shadow-[0_1px_8px_rgba(0,0,0,0.12)]">
    <div class="h-28 flex flex-col justify-between">
        <!-- Top Main Navigation Bar -->
        <div class="h-16 px-gutter-desktop flex items-center justify-between gap-space-md max-w-[1440px] mx-auto w-full">
            <!-- Brand Logo & Location Deliver-to -->
            <div class="flex items-center gap-space-md shrink-0">
                <a class="flex items-center" href="{{ route($lp.'store.index') }}" aria-label="Shaabyati — شعبياتي">
                    <x-brand-logo variant="horizontal" theme="dark" size="44" class="h-10 sm:h-11 md:h-12 w-auto object-contain shrink-0 drop-shadow-sm transition-transform hover:scale-105" />
                </a>
                @php
                    $isArHeader = app()->getLocale() === 'ar';
                    $deliveryLabel = $isArHeader
                        ? ($headerDeliveryLocation['label_ar'] ?? 'القاهرة، مصر')
                        : ($headerDeliveryLocation['label_en'] ?? 'Cairo, Egypt');
                    $cartCount = (int) ($headerCartSummary['count'] ?? 0);
                    $cartSubtotal = (float) ($headerCartSummary['subtotal'] ?? 0.0);
                    $wishlistTotal = (int) ($headerWishlistCount ?? 0);
                @endphp
                <button id="deliver-to-trigger" class="flex items-center gap-space-xs bg-primary-container hover:bg-surface-variant hover:text-on-surface px-space-sm py-1 rounded transition-colors text-left rtl:text-right cursor-pointer" type="button" aria-haspopup="dialog" aria-controls="deliver-to-modal">
                    <span class="material-symbols-outlined text-secondary-container text-base">location_on</span>
                    <div class="leading-none">
                        <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Deliver to') }}</span>
                        <span id="header-delivery-label" class="font-label-button text-label-button text-on-primary truncate max-w-[160px] block">{{ $deliveryLabel }}</span>
                    </div>
                    <span class="material-symbols-outlined text-sm text-on-primary-container">expand_more</span>
                </button>
            </div>

            <!-- Global Search Bar with All Departments Link -->
            <div class="flex-1 max-w-3xl mx-space-sm">
                <form action="{{ route($lp.'categories.index') }}" method="GET" class="flex items-stretch rounded-xl overflow-hidden bg-surface-container-lowest shadow-sm">
                    <a href="{{ route($lp.'categories.index') }}" class="relative flex items-center bg-surface-container-low text-on-surface px-space-md border-r rtl:border-r-0 rtl:border-l border-outline-variant shrink-0 cursor-pointer hover:bg-surface-container transition-colors">
                        <span class="font-body-sm text-body-sm select-none pr-space-xs rtl:pr-0 rtl:pl-space-xs">{{ __('All Departments') }}</span>
                        <span class="material-symbols-outlined text-sm">arrow_drop_down</span>
                    </a>
                    <input class="w-full px-space-md py-space-sm font-body-md text-body-md text-on-surface bg-transparent focus:outline-none placeholder:text-outline"
                        name="q" placeholder="{{ __('What are you looking for? (Try iPhone 16, Air Fryer, Sneakers)') }}" type="text">
                    <button class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container px-space-lg flex items-center justify-center transition-colors shrink-0" type="submit">
                        <span class="material-symbols-outlined font-bold text-xl">search</span>
                    </button>
                </form>
            </div>

            <!-- Right Controls: Language, Account, Orders, Wishlist, Cart -->
            <div class="flex items-center gap-space-md shrink-0">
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
                        <div class="leading-none text-left rtl:text-right">
                            <span class="block font-body-sm text-body-sm text-on-primary-container truncate max-w-[120px]">{{ auth()->user()->name }}</span>
                            <a href="{{ route($lp.'customer.dashboard') }}" class="font-label-button text-label-button text-on-primary group-hover:text-secondary-container flex items-center">
                                {{ __('Account') }}<span class="material-symbols-outlined text-xs">expand_more</span>
                            </a>
                        </div>
                    @else
                        <img alt="Profile" class="w-8 h-8 rounded-full object-cover"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAU1vVF6O9M8B3eAS-dkYRiYnxX2kYeoSqjqvxSwoC5rYW_H6nyFTTIzd2JqEETRgYE0f021nWyMRevo182VMqlwGA7Y3qYnv1xXDQbLBw4e2EX_Asq_sEpzi1WVLO0SV01T4JXB5Taf_P21URpn8dvtn8karZSfmc9X1jEv-vjw-83vpYDmO_fIXbsiYqWYJNiR5Nvov2I3H9t8vw71Ba5xQ3mGWYeqYZlX7JPe4Q3HkuieEweux2n">
                        <div class="leading-none text-left rtl:text-right">
                            <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Hello, Shopper') }}</span>
                            <a href="{{ route($lp.'login') }}" class="font-label-button text-label-button text-on-primary group-hover:text-secondary-container flex items-center">
                                {{ __('Account') }}<span class="material-symbols-outlined text-xs">expand_more</span>
                            </a>
                        </div>
                    @endauth
                </div>

                <!-- Returns & Orders -->
                <a class="leading-none text-left rtl:text-right cursor-pointer" href="{{ auth()->check() ? route($lp.'customer.orders.index') : route($lp.'login') }}">
                    <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Returns') }}</span>
                    <span class="font-label-button text-label-button text-on-primary">{{ __('& Orders') }}</span>
                </a>

                <!-- Wishlist -->
                <a class="relative flex items-center text-on-primary hover:text-secondary-container transition-colors" href="{{ auth()->check() ? route($lp.'customer.wishlist.index') : route($lp.'login') }}" aria-label="{{ __('Wishlist') }}">
                    <span class="material-symbols-outlined text-2xl">favorite</span>
                    <span id="header-wishlist-count" class="absolute -top-1.5 -right-2 bg-error text-on-error font-label-badge text-label-badge px-1 rounded-full {{ $wishlistTotal === 0 ? 'opacity-70' : '' }}">{{ $wishlistTotal }}</span>
                </a>

                <!-- Cart -->
                <a class="flex items-center gap-space-xs bg-primary-container hover:bg-surface-variant hover:text-on-surface px-space-sm py-1.5 rounded transition-colors" href="{{ route($lp.'cart.index') }}" aria-label="{{ __('Cart') }}">
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined text-2xl text-secondary-container">shopping_cart</span>
                        <span id="header-cart-count" class="absolute -top-1.5 -right-2 bg-secondary-container text-on-secondary-container font-label-badge text-label-badge px-1 rounded-full">{{ $cartCount }}</span>
                    </div>
                    <div class="leading-none text-left rtl:text-right hidden lg:block">
                        <span class="block font-body-sm text-body-sm text-on-primary-container">{{ __('Cart') }}</span>
                        <span id="header-cart-subtotal" class="font-price-sm text-price-sm text-on-primary">{{ $isArHeader ? 'ج.م ' : 'EGP ' }}{{ number_format($cartSubtotal, 0) }}</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- Secondary Categories Mega-Menu Strip -->
        <div class="h-12 bg-primary-container text-on-primary flex items-center mega-nav-strip">
            <div class="px-gutter-desktop max-w-[1440px] mx-auto w-full flex items-center justify-between gap-space-sm relative">
                <nav class="flex items-center gap-space-sm text-on-primary-container relative w-full justify-between">
                    <div class="flex items-center gap-space-sm max-lg:overflow-x-auto lg:overflow-visible scrollbar-none py-1">
                        <!-- All Categories Hub Link -->
                        <a href="{{ route($lp.'categories.index') }}" class="font-body-md text-body-md text-on-primary flex items-center gap-1 hover:text-secondary-container transition-colors py-1 shrink-0 font-bold">
                            <span class="material-symbols-outlined text-base">menu</span>
                            <span>{{ __('All Categories') }}</span>
                        </a>

                        <!-- 1. Electronics -->
                        <div class="relative group mega-menu-item py-3 shrink-0">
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
                                            Laptops &amp; Computers
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=gaming" class="hover:text-primary">Gaming Laptops</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=macbooks" class="hover:text-primary">MacBooks &amp; Ultrabooks</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=monitors" class="hover:text-primary">PC Monitors &amp; Displays</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}?type=accessories" class="hover:text-primary">Computer Accessories</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}" class="hover:text-secondary-container">
                                            Audio &amp; Headphones
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=overear" class="hover:text-primary">Noise Cancelling Over-Ear</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=earbuds" class="hover:text-primary">True Wireless Earbuds</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=soundbars" class="hover:text-primary">Soundbars &amp; Home Audio</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}?type=speakers" class="hover:text-primary">Bluetooth Speakers</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-secondary font-bold uppercase">Featured Deal</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">Save Up to 35% on Top Tech</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Apple, Sony, Anker, Dell with Shaabyati Express shipping.</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}">
                                        Explore Electronics<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Mobiles & Tablets -->
                        <div class="relative group mega-menu-item py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'mobiles-tablets']) }}"
                               aria-haspopup="true">
                                <span>{{ __('Mobiles & Tablets') }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[680px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}" class="hover:text-secondary-container">
                                            Smartphones
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brand=Apple" class="hover:text-primary">Apple iPhones</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brand=Samsung" class="hover:text-primary">Samsung Galaxy</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?brand=Xiaomi" class="hover:text-primary">Xiaomi &amp; Redmi</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}?max_price=5000" class="hover:text-primary">Budget Phones &lt; 5,000 EGP</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'tablets-accessories']) }}" class="hover:text-secondary-container">
                                            Tablets &amp; Accessories
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'tablets-accessories']) }}?type=ipad" class="hover:text-primary">iPads &amp; Pro Tablets</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'tablets-accessories']) }}?type=chargers" class="hover:text-primary">Fast Chargers &amp; Cables</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'tablets-accessories']) }}?type=cases" class="hover:text-primary">Protective Cases &amp; Glass</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'tablets-accessories']) }}?type=watches" class="hover:text-primary">Smartwatches &amp; Bands</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-secondary-container font-bold uppercase">Trade-In Offer</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">0% Bank Installments</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Pay up to 24 months with zero interest and zero down payment.</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'mobiles-tablets']) }}">
                                        View Mobile Deals<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Women's Fashion -->
                        <div class="relative group mega-menu-item py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'womens-fashion']) }}"
                               aria-haspopup="true">
                                <span>{{ __("Women's Fashion") }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[700px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'apparel']) }}" class="hover:text-secondary-container">
                                            Apparel &amp; Modest
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'apparel']) }}" class="hover:text-primary">Dresses &amp; Jumpsuits</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'apparel']) }}" class="hover:text-primary">Abayas &amp; Modest Wear</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'apparel']) }}" class="hover:text-primary">Blouses &amp; Shirts</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">
                                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'shoes-bags']) }}" class="hover:text-secondary-container">
                                            Shoes &amp; Bags
                                        </a>
                                    </h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'shoes-bags']) }}" class="hover:text-primary">Sneakers &amp; Sports Shoes</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'shoes-bags']) }}" class="hover:text-primary">Flats, Mules &amp; Loafers</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'womens-fashion', 'subcategory' => 'shoes-bags']) }}" class="hover:text-primary">Crossbody &amp; Tote Bags</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-secondary font-bold uppercase">Egyptian Cotton</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">Spring Collection 2025</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Free size exchange within 15 days right at your doorstep.</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'womens-fashion']) }}">
                                        Shop Collection<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Men's Fashion -->
                        <div class="relative group mega-menu-item py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}"
                               aria-haspopup="true">
                                <span>{{ __("Men's Fashion") }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[680px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">Clothing</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}" class="hover:text-primary">Polo Shirts &amp; T-Shirts</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}" class="hover:text-primary">Casual &amp; Formal Shirts</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}" class="hover:text-primary">Jeans &amp; Chinos</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">Footwear &amp; Accs</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}" class="hover:text-primary">Running &amp; Training Shoes</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}" class="hover:text-primary">Classic Leather Shoes</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}" class="hover:text-primary">Wallets &amp; Belts</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-primary-container font-bold uppercase">Local Brands</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">Town Team &amp; Ravens</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Premium Egyptian cotton fits with special seasonal discounts.</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'mens-fashion']) }}">
                                        Browse Men's<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 5. Appliances -->
                        <div class="relative group mega-menu-item py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}"
                               aria-haspopup="true">
                                <span>{{ __('Appliances') }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-left max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[680px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">Major Appliances</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}" class="hover:text-primary">Refrigerators &amp; Freezers</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}" class="hover:text-primary">Washing Machines</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}" class="hover:text-primary">Air Conditioners</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">Small Kitchen Tech</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}" class="hover:text-primary">Air Fryers &amp; Grills</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}" class="hover:text-primary">Espresso Coffee Makers</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}" class="hover:text-primary">Microwaves &amp; Blenders</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-on-tertiary-container font-bold uppercase">Installation Included</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">Free Doorstep Delivery</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Authorized technician unboxing &amp; warranty verification.</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}">
                                        Shop Appliances<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 6. Home Appliances -->
                        <div class="relative group mega-menu-item py-3 shrink-0">
                            <a class="font-body-md text-body-md text-on-primary-container group-hover:text-on-primary flex items-center gap-0.5 transition-colors cursor-pointer py-1"
                               href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}"
                               aria-haspopup="true">
                                <span>{{ __('Home Appliances') }}</span>
                                <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                            </a>
                            <div class="mega-menu-panel mega-align-right max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[680px] grid grid-cols-3 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">Major Appliances</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'televisions']) }}" class="hover:text-primary">Smart TVs &amp; Screens</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines']) }}" class="hover:text-primary">Washing Machines</a></li>
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators']) }}" class="hover:text-primary">Refrigerators &amp; Freezers</a></li>
                                    </ul>
                                </div>
                                <div>
                                    <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs border-b border-surface-container pb-1">Climate &amp; Living</h4>
                                    <ul class="space-y-1 font-body-sm text-body-sm text-on-surface-variant">
                                        <li><a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'air-conditioners']) }}" class="hover:text-primary">Air Conditioners</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}" class="hover:text-primary">Kitchen Appliances</a></li>
                                        <li><a href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}" class="hover:text-primary">Vacuum Cleaners</a></li>
                                    </ul>
                                </div>
                                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col justify-between">
                                    <span class="font-label-badge text-label-badge text-on-tertiary-container font-bold uppercase">10-Yr Guarantee</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface">Authorized Egypt Agents</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Official brand warranty and verified installation technicians.</p>
                                    <a class="font-label-button text-label-button text-secondary flex items-center gap-1 mt-space-sm" href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}">
                                        View Appliances<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mega Deals Highlight -->
                    <div class="relative group mega-menu-item py-3 shrink-0">
                        <a class="flex items-center gap-space-xs bg-error text-on-error px-space-sm py-1 rounded shrink-0 hover:bg-on-error-container transition-colors cursor-pointer"
                           href="{{ route($lp.'store.index') }}#deals"
                           aria-haspopup="true">
                            <span class="material-symbols-outlined text-base">local_fire_department</span>
                            <span class="font-label-button text-label-button uppercase">{{ __('Mega Deals') }}</span>
                            <span class="material-symbols-outlined text-sm mega-menu-chevron transition-transform duration-200">expand_more</span>
                        </a>
                        <div class="mega-menu-panel mega-align-right max-lg:hidden bg-surface-container-lowest text-on-surface rounded-xl p-space-lg w-[620px] grid grid-cols-2 gap-space-lg border border-outline-variant/30 text-left rtl:text-right">
                            <div>
                                <h4 class="font-headline-sm text-headline-sm text-error mb-space-xs border-b border-surface-container pb-1">Flash Clearance Hotspots</h4>
                                <ul class="space-y-1.5 font-body-sm text-body-sm text-on-surface-variant">
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>Smart TVs &amp; Sound</span>
                                        <span class="font-bold text-error">Up to 60%</span>
                                    </li>
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>Smartphones &amp; Wearables</span>
                                        <span class="font-bold text-error">Up to 35%</span>
                                    </li>
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>Air Fryers &amp; Kitchen</span>
                                        <span class="font-bold text-error">Up to 50%</span>
                                    </li>
                                    <li class="flex justify-between items-center hover:text-error cursor-pointer">
                                        <span>Smart TV Flash Deals</span>
                                        <span class="font-bold text-error">Save up to 30%</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="bg-error-container/40 rounded-xl p-space-md flex flex-col justify-between">
                                <div>
                                    <span class="font-label-badge text-label-badge text-error font-bold uppercase">Limited Time Stock</span>
                                    <h5 class="font-headline-sm text-headline-sm text-on-surface mt-1">Countdown Steals</h5>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Exclusive flash discounts refreshed hourly for Egyptian shoppers.</p>
                                </div>
                                <a class="font-label-button text-label-button text-error flex items-center gap-1 mt-space-sm font-bold" href="{{ route($lp.'store.index') }}#deals">
                                    View All Deals Today<span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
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
                    {{ $isArHeader ? 'اختر منطقة التوصيل' : 'Choose Delivery Location' }}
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


