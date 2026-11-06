@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<!-- SECTION 8: Department-Specific Shopping Hubs -->

<!-- Dept A: Electronics & Mobiles -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ __('Electronics & Mobiles Hub') }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ __('Authorized official Egyptian distributor warranties and guaranteed service') }}
                </p>
            </div>
            <div class="flex items-center gap-1.5 overflow-x-auto whitespace-nowrap text-xs">
                <a href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}"
                    class="px-2.5 py-1 bg-primary text-white rounded-md font-medium">
                    {{ __('All Electronics') }}
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartphones']) }}"
                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md font-medium transition-colors">
                    {{ __('Smartphones') }}
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}"
                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md font-medium transition-colors">
                    {{ __('Laptops') }}
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'mobiles-tablets', 'subcategory' => 'smartwatches']) }}"
                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md font-medium transition-colors">
                    {{ __('Smartwatches') }}
                </a>
                <a href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}"
                    class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md font-medium transition-colors">
                    {{ __('Audio') }}
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <!-- Product 1: Lenovo Laptop -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Lenovo IdeaPad 3 Laptop"
                        src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-900 text-white text-[10px] font-medium px-1.5 py-0.5 rounded">
                        {{ __('Official Agent') }}
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">Lenovo</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">IdeaPad 3 15.6" Core i5 8GB/512GB</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 19,499</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">EGP 22,000</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>

            <!-- Product 2: Samsung Galaxy A55 -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Samsung Galaxy A55 5G"
                        src="https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-red-50 text-red-700 border border-red-200/60 text-[10px] font-semibold px-1.5 py-0.5 rounded">
                        -15%
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">Samsung</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Galaxy A55 5G 128GB Awesome Iceblue</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 15,999</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">EGP 18,800</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>

            <!-- Product 3: Anker Headphones -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Anker Soundcore Q30"
                        src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        {{ __('Bestseller') }}
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">Anker</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Soundcore Life Q30 Wireless Hybrid ANC</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 2,750</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">EGP 3,400</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>

            <!-- Product 4: Apple Watch -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Apple Watch Series 9"
                        src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        {{ __('New') }}
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">Apple</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Apple Watch Series 9 GPS 45mm Midnight</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 17,200</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Dept B: Major Home Appliances & Living -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-2">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/60 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">tv</span>
                </div>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ __('Authorized Major Home Appliances & TVs') }}
                    </h2>
                    <span class="text-xs text-slate-500">
                        {{ __('Official Egypt distributor warranties up to 10 years with specialized installation') }}
                    </span>
                </div>
            </div>
            <a class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors"
                href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}">
                <span>{{ __('Explore All Home Appliances') }}</span>
                <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
            </a>
        </div>

        <!-- Category Row -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 mb-4">
            <a class="bg-slate-50/70 hover:bg-slate-100/80 rounded-lg p-3 flex items-center gap-2.5 border border-slate-100 transition-colors"
                href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'televisions']) }}">
                <span class="material-symbols-outlined text-slate-700 text-xl">tv</span>
                <div class="min-w-0">
                    <h3 class="text-xs font-semibold text-slate-900 truncate">{{ __('Smart TVs & Theaters') }}</h3>
                    <span class="text-[11px] text-slate-500">{{ __('Samsung, LG, Sony, Sharp') }}</span>
                </div>
            </a>
            <a class="bg-slate-50/70 hover:bg-slate-100/80 rounded-lg p-3 flex items-center gap-2.5 border border-slate-100 transition-colors"
                href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines']) }}">
                <span class="material-symbols-outlined text-slate-700 text-xl">local_laundry_service</span>
                <div class="min-w-0">
                    <h3 class="text-xs font-semibold text-slate-900 truncate">{{ __('Washing Machines') }}</h3>
                    <span class="text-[11px] text-slate-500">{{ __('Front Load, Top Load, Inverter') }}</span>
                </div>
            </a>
            <a class="bg-slate-50/70 hover:bg-slate-100/80 rounded-lg p-3 flex items-center gap-2.5 border border-slate-100 transition-colors"
                href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators']) }}">
                <span class="material-symbols-outlined text-slate-700 text-xl">kitchen</span>
                <div class="min-w-0">
                    <h3 class="text-xs font-semibold text-slate-900 truncate">{{ __('Refrigerators & Freezers') }}</h3>
                    <span class="text-[11px] text-slate-500">{{ __('No-Frost, Side by Side, Digital') }}</span>
                </div>
            </a>
            <a class="bg-slate-50/70 hover:bg-slate-100/80 rounded-lg p-3 flex items-center gap-2.5 border border-slate-100 transition-colors"
                href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'air-conditioners']) }}">
                <span class="material-symbols-outlined text-slate-700 text-xl">ac_unit</span>
                <div class="min-w-0">
                    <h3 class="text-xs font-semibold text-slate-900 truncate">{{ __('Air Conditioners') }}</h3>
                    <span class="text-[11px] text-slate-500">{{ __('Carrier, Sharp, Midea, Fresh') }}</span>
                </div>
            </a>
        </div>

        <!-- Appliance Featured Value Offers -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="bg-slate-50/50 rounded-lg p-4 border border-slate-200/60 flex items-center gap-3.5 hover:border-slate-300 transition-colors">
                <div class="w-20 h-20 bg-white border border-slate-100 rounded-md overflow-hidden shrink-0 flex items-center justify-center p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Samsung 55 Inch TV"
                        src="https://images.unsplash.com/photo-1593784991095-a205069470b6?w=300&auto=format&fit=crop&q=80">
                </div>
                <div class="flex-1 min-w-0">
                    <span class="text-[10px] font-medium text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded">
                        {{ __('Official Warranty') }}
                    </span>
                    <h3 class="text-xs font-semibold text-slate-900 truncate mt-1">Samsung 55" Neo QLED 4K TV</h3>
                    <p class="text-[11px] text-slate-500">120Hz, Quantum HDR, Smart Hub</p>
                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 32,999</span>
                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'televisions']) }}" class="bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-[11px] font-medium px-2.5 py-1 rounded transition-colors">
                            {{ __('View') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50/50 rounded-lg p-4 border border-slate-200/60 flex items-center gap-3.5 hover:border-slate-300 transition-colors">
                <div class="w-20 h-20 bg-white border border-slate-100 rounded-md overflow-hidden shrink-0 flex items-center justify-center p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="LG AI Washer"
                        src="https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=300&auto=format&fit=crop&q=80">
                </div>
                <div class="flex-1 min-w-0">
                    <span class="text-[10px] font-medium text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded">
                        {{ __('10-Year Motor Warranty') }}
                    </span>
                    <h3 class="text-xs font-semibold text-slate-900 truncate mt-1">LG 9kg AI Front Load Washer</h3>
                    <p class="text-[11px] text-slate-500">Steam Allergy Care, Inverter Direct</p>
                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 26,499</span>
                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines']) }}" class="bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-[11px] font-medium px-2.5 py-1 rounded transition-colors">
                            {{ __('View') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50/50 rounded-lg p-4 border border-slate-200/60 flex items-center gap-3.5 hover:border-slate-300 transition-colors">
                <div class="w-20 h-20 bg-white border border-slate-100 rounded-md overflow-hidden shrink-0 flex items-center justify-center p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Sharp Refrigerator"
                        src="https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=300&auto=format&fit=crop&q=80">
                </div>
                <div class="flex-1 min-w-0">
                    <span class="text-[10px] font-medium text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded">
                        {{ __('Digital Inverter') }}
                    </span>
                    <h3 class="text-xs font-semibold text-slate-900 truncate mt-1">Sharp 450L No-Frost Refrigerator</h3>
                    <p class="text-[11px] text-slate-500">Plasmacluster Ion, Energy Class A+</p>
                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/60">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 34,500</span>
                        <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators']) }}" class="bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-[11px] font-medium px-2.5 py-1 rounded transition-colors">
                            {{ __('View') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Dept C: Fashion & Footwear (with duplicated hero completely removed!) -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Lookbook Editorial Cards (4 cols) -->
        <div class="lg:col-span-4 flex flex-col gap-4">
            <!-- Banner 1: Spring Fashion -->
            <div class="flex-1 bg-primary rounded-xl overflow-hidden shadow-xs relative min-h-[190px] p-5 flex flex-col justify-end text-white border border-slate-200/20">
                <div class="absolute inset-0 bg-cover bg-center opacity-40 mix-blend-luminosity"
                    style="background-image: url('https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80');">
                </div>
                <div class="relative z-10">
                    <span class="text-[11px] font-medium text-secondary-container">
                        {{ __('New Season') }}
                    </span>
                    <h3 class="text-base font-semibold text-white mt-0.5">
                        {{ __('Egyptian Cotton & Linen') }}
                    </h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        {{ __('Breathable locally crafted apparel for men and women.') }}
                    </p>
                    <a class="mt-2 text-xs font-semibold text-secondary-container hover:underline inline-flex items-center gap-1 transition-colors"
                        href="{{ route($lp.'categories.show', ['category' => 'womens-fashion']) }}">
                        <span>{{ __('Shop Cotton Wear') }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- Banner 2: Sneakers -->
            <div class="flex-1 bg-slate-900 rounded-xl overflow-hidden shadow-xs relative min-h-[190px] p-5 flex flex-col justify-end text-white border border-slate-200/20">
                <div class="absolute inset-0 bg-cover bg-center opacity-40 mix-blend-luminosity"
                    style="background-image: url('https://images.unsplash.com/photo-1552346154-21d32810aba3?w=800&auto=format&fit=crop&q=80');">
                </div>
                <div class="relative z-10">
                    <span class="text-[11px] font-medium text-secondary-container">
                        {{ __('Footwear Showcase') }}
                    </span>
                    <h3 class="text-base font-semibold text-white mt-0.5">
                        {{ __('Sneakers & Activewear') }}
                    </h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        {{ __('Nike, Adidas, Puma, and Skechers collections.') }}
                    </p>
                    <a class="mt-2 text-xs font-semibold text-secondary-container hover:underline inline-flex items-center gap-1 transition-colors"
                        href="{{ route($lp.'categories.subcategory', ['category' => 'mens-fashion', 'subcategory' => 'footwear']) }}">
                        <span>{{ __('Explore Footwear') }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Fashion Product Grid (8 cols) -->
        <div class="lg:col-span-8 bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ __('Trending Fashion & Activewear') }}
                    </h2>
                    <span class="text-xs text-slate-500">
                        {{ __('Doorstep size exchange available within 14 days') }}
                    </span>
                </div>
                <a class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors"
                    href="{{ route($lp.'categories.show', ['category' => 'womens-fashion']) }}">
                    <span>{{ __('View All Fashion') }}</span>
                    <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <!-- Fashion Item 1: Polo -->
                <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                    <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                        <img class="w-full h-full object-cover rounded"
                            alt="Classic Cotton Polo Shirt"
                            src="https://images.unsplash.com/photo-1581655353564-df123a1eb820?w=600&auto=format&fit=crop&q=80">
                        <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-red-50 text-red-700 border border-red-200/60 text-[10px] font-semibold px-1.5 py-0.5 rounded">
                            -30%
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="text-[11px] font-medium text-slate-500">Ravens Egypt</span>
                        <h4 class="text-xs font-semibold text-slate-900 line-clamp-1">Classic Cotton Polo Shirt</h4>
                        <div class="flex gap-1 text-[10px] text-slate-500 my-0.5">
                            <span class="px-1 border border-slate-200 rounded">M</span>
                            <span class="px-1 border border-slate-200 rounded">L</span>
                            <span class="px-1 border border-slate-200 rounded">XL</span>
                        </div>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 599</span>
                            <span class="text-xs text-slate-400 line-through tabular-nums">EGP 850</span>
                        </div>
                    </div>
                    <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                        {{ __('Quick Add') }}
                    </button>
                </div>

                <!-- Fashion Item 2: Dress -->
                <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                    <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                        <img class="w-full h-full object-cover rounded"
                            alt="Floral Belted Midi Dress"
                            src="https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=600&auto=format&fit=crop&q=80">
                        <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-red-50 text-red-700 border border-red-200/60 text-[10px] font-semibold px-1.5 py-0.5 rounded">
                            -40%
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="text-[11px] font-medium text-slate-500">Town Team</span>
                        <h4 class="text-xs font-semibold text-slate-900 line-clamp-1">Floral Belted Midi Dress</h4>
                        <div class="flex gap-1 text-[10px] text-slate-500 my-0.5">
                            <span class="px-1 border border-slate-200 rounded">S</span>
                            <span class="px-1 border border-slate-200 rounded">M</span>
                            <span class="px-1 border border-slate-200 rounded">L</span>
                        </div>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 899</span>
                            <span class="text-xs text-slate-400 line-through tabular-nums">EGP 1,499</span>
                        </div>
                    </div>
                    <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                        {{ __('Quick Add') }}
                    </button>
                </div>

                <!-- Fashion Item 3: Sneakers -->
                <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                    <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                        <img class="w-full h-full object-contain mix-blend-multiply"
                            alt="Nike Air Max Excee"
                            src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&auto=format&fit=crop&q=80">
                        <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                            {{ __('Bestseller') }}
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="text-[11px] font-medium text-slate-500">Nike</span>
                        <h4 class="text-xs font-semibold text-slate-900 line-clamp-1">Air Max Excee Running Shoes</h4>
                        <div class="flex gap-1 text-[10px] text-slate-500 my-0.5">
                            <span class="px-1 border border-slate-200 rounded">41</span>
                            <span class="px-1 border border-slate-200 rounded">42</span>
                            <span class="px-1 border border-slate-200 rounded">43</span>
                        </div>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 4,250</span>
                            <span class="text-xs text-slate-400 line-through tabular-nums">EGP 5,100</span>
                        </div>
                    </div>
                    <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                        {{ __('Quick Add') }}
                    </button>
                </div>

                <!-- Fashion Item 4: Kids Set -->
                <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                    <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                        <img class="w-full h-full object-cover rounded"
                            alt="Kids Organic Cotton Set"
                            src="https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=600&auto=format&fit=crop&q=80">
                        <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                            {{ __('Top Rated') }}
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span class="text-[11px] font-medium text-slate-500">Defacto Kids</span>
                        <h4 class="text-xs font-semibold text-slate-900 line-clamp-1">Kids Organic Cotton 2-Pc Set</h4>
                        <div class="flex gap-1 text-[10px] text-slate-500 my-0.5">
                            <span class="px-1 border border-slate-200 rounded">3-4Y</span>
                            <span class="px-1 border border-slate-200 rounded">5-6Y</span>
                        </div>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 480</span>
                            <span class="text-xs text-slate-400 line-through tabular-nums">EGP 690</span>
                        </div>
                    </div>
                    <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                        {{ __('Quick Add') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Dept D: Home, Kitchen & Major Appliances -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-2">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ __('Home, Kitchen & Major Appliances') }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ __('Includes authorized Egyptian agent warranty, scheduled doorstep delivery, and technician unboxing') }}
                </p>
            </div>
            <a class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors"
                href="{{ route($lp.'categories.show', ['category' => 'appliances']) }}">
                <span>{{ __('Browse All Appliances') }}</span>
                <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Appliance 1: Refrigerator -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="LG Double Door Refrigerator"
                        src="https://images.unsplash.com/photo-1571175443880-49e1d25b2bc5?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        A++ Inverter
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">LG</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">No-Frost Refrigerator 437L Stainless Steel</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 32,500</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>

            <!-- Appliance 2: Washing Machine -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Samsung Front Load Washing Machine"
                        src="https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        EcoBubble
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">Samsung</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Front Load Washer 8kg 1400 RPM Inverter</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 21,999</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>

            <!-- Appliance 3: Airfryer -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Tefal Easy Fry Dual Zone"
                        src="https://images.unsplash.com/photo-1585515320310-259814833e62?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-red-50 text-red-700 border border-red-200/60 text-[10px] font-semibold px-1.5 py-0.5 rounded">
                        -20%
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">Tefal</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Easy Fry Dual Zone Air Fryer 8.3L Digital</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 6,999</span>
                        <span class="text-xs text-slate-400 line-through tabular-nums">EGP 8,750</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>

            <!-- Appliance 4: Espresso Machine -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="De'Longhi Dedica Espresso Machine"
                        src="https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        15 Bar
                    </span>
                </div>
                <div class="flex flex-col gap-1">
                    <span class="text-[11px] font-medium text-slate-500">De'Longhi</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Dedica Style Pump Espresso Machine Metal</h3>
                    <div class="flex items-baseline gap-1 mt-1">
                        <span class="text-sm font-bold text-slate-900 tabular-nums">EGP 9,200</span>
                    </div>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add to Cart') }}
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Dept E: Beauty, Fragrance & Skin Health -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-4">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ __('Beauty, Fragrance & Skin Health') }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ __('Dermatologist-tested skincare and 100% genuine luxury perfumes with batch code verification') }}
                </p>
            </div>
            <a class="text-xs font-semibold text-secondary hover:text-on-secondary-container flex items-center gap-1 transition-colors"
                href="{{ route($lp.'categories.show', ['category' => 'beauty-fragrance']) }}">
                <span>{{ __('Explore Beauty Bar') }}</span>
                <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <!-- Item 1: La Roche-Posay -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="La Roche-Posay Effaclar Cleanser"
                        src="https://images.unsplash.com/photo-1556228720-195a672e8a03?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        Derma Pick
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-medium text-slate-500">La Roche-Posay</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Effaclar Cleanser 200ml</h3>
                    <span class="text-xs font-bold text-slate-900 mt-1 tabular-nums">EGP 520</span>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add') }}
                </button>
            </div>

            <!-- Item 2: CeraVe -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="CeraVe Moisturizing Cream"
                        src="https://images.unsplash.com/photo-1608248597359-5433010b98f2?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        Bestseller
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-medium text-slate-500">CeraVe</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Moisturizing Cream 340g</h3>
                    <span class="text-xs font-bold text-slate-900 mt-1 tabular-nums">EGP 485</span>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add') }}
                </button>
            </div>

            <!-- Item 3: Dior Sauvage -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Dior Sauvage EDP"
                        src="https://images.unsplash.com/photo-1523293182086-7651a899d37f?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-900 text-white text-[10px] font-medium px-1.5 py-0.5 rounded">
                        Authentic
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-medium text-slate-500">Dior</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Sauvage EDP 100ml</h3>
                    <span class="text-xs font-bold text-slate-900 mt-1 tabular-nums">EGP 7,200</span>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add') }}
                </button>
            </div>

            <!-- Item 4: Maybelline -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Maybelline Sky High Mascara"
                        src="https://images.unsplash.com/photo-1512496015851-a90fb38ba796?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-red-50 text-red-700 border border-red-200/60 text-[10px] font-semibold px-1.5 py-0.5 rounded">
                        -25%
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-medium text-slate-500">Maybelline</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Sky High Mascara Black</h3>
                    <span class="text-xs font-bold text-slate-900 mt-1 tabular-nums">EGP 395</span>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add') }}
                </button>
            </div>

            <!-- Item 5: Chanel -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Chanel Coco Mademoiselle"
                        src="https://images.unsplash.com/photo-1541643600914-78b084683601?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-900 text-white text-[10px] font-medium px-1.5 py-0.5 rounded">
                        Original
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-medium text-slate-500">Chanel</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Coco Mademoiselle 100ml</h3>
                    <span class="text-xs font-bold text-slate-900 mt-1 tabular-nums">EGP 8,950</span>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add') }}
                </button>
            </div>

            <!-- Item 6: Braun Epilator -->
            <div class="bg-white rounded-lg p-3 border border-slate-200/60 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-colors group">
                <div class="relative w-full aspect-square bg-slate-50 rounded-md overflow-hidden flex items-center justify-center mb-2.5 p-2">
                    <img class="w-full h-full object-contain mix-blend-multiply"
                        alt="Braun Silk-epil 9"
                        src="https://images.unsplash.com/photo-1621607512214-68297480165e?w=600&auto=format&fit=crop&q=80">
                    <span class="absolute top-1.5 left-1.5 rtl:left-auto rtl:right-1.5 bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded">
                        Warranty
                    </span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-medium text-slate-500">Braun</span>
                    <h3 class="text-xs font-semibold text-slate-900 line-clamp-1">Silk-épil 9 Flex Wet &amp; Dry</h3>
                    <span class="text-xs font-bold text-slate-900 mt-1 tabular-nums">EGP 6,400</span>
                </div>
                <button type="button" class="mt-2.5 w-full bg-slate-100 hover:bg-primary hover:text-white text-slate-800 text-xs font-medium py-1.5 rounded transition-colors">
                    {{ __('Add') }}
                </button>
            </div>
        </div>
    </div>
</section>
