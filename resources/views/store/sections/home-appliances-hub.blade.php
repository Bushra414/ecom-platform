@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $listings = $categoryListings ?? collect();

    $pillTabs = [
        ['en' => 'Major Appliances', 'ar' => 'أجهزة منزلية كبرى', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators'])],
        ['en' => 'Small Appliances', 'ar' => 'أجهزة صغيرة', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances'])],
        ['en' => 'Kitchenware', 'ar' => 'أدوات المطبخ', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=kitchen'],
        ['en' => 'Dishwashers', 'ar' => 'غسالات أطباق', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=dishwasher'],
        ['en' => 'Air Care', 'ar' => 'تكييف وتنقية الهواء', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'air-conditioners'])],
        ['en' => 'Laundry', 'ar' => 'غسالات ومجففات', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines'])],
        ['en' => 'Shop All', 'ar' => 'تسوق الكل', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances'])],
    ];

    $circleCategories = [
        ['en' => 'Refrigerators', 'ar' => 'ثلاجات', 'slug' => 'refrigerators', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators']), 'fallback' => 'categories/refrigerators.png'],
        ['en' => 'Ovens & Ranges', 'ar' => 'أفران وبوتاجازات', 'slug' => null, 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=oven', 'fallback' => 'categories/ovens-ranges.png'],
        ['en' => 'Coffee Machines', 'ar' => 'ماكينات قهوة', 'slug' => 'kitchen-appliances', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=coffee', 'fallback' => 'categories/coffee-machines.png'],
        ['en' => 'Blenders & Mixers', 'ar' => 'خلاطات وعجانات', 'slug' => null, 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=blender', 'fallback' => 'categories/blenders-mixers.png'],
        ['en' => 'Vacuum Cleaners', 'ar' => 'مكانس كهربائية', 'slug' => null, 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=vacuum', 'fallback' => 'categories/vacuum-cleaners.png'],
        ['en' => 'Air Purifiers', 'ar' => 'منقيات الهواء', 'slug' => 'air-conditioners', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'air-conditioners']), 'fallback' => 'categories/air-conditioners.png'],
        ['en' => 'Washers & Dryers', 'ar' => 'غسالات ومجففات', 'slug' => 'washing-machines', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines']), 'fallback' => 'categories/washing-machines.png'],
        ['en' => 'Microwaves', 'ar' => 'ميكروويف', 'slug' => null, 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=microwave', 'fallback' => 'categories/ovens-ranges.png'],
        ['en' => 'Toasters', 'ar' => 'محمصات خبز', 'slug' => null, 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']).'?q=toaster', 'fallback' => 'categories/toasters.png'],
    ];

    $dbApplianceCategories = \Illuminate\Support\Facades\Schema::hasTable('categories')
        ? \App\Modules\Catalog\Models\Category::query()
            ->whereIn('slug', ['refrigerators', 'kitchen-appliances', 'air-conditioners', 'washing-machines'])
            ->pluck('image_key', 'slug')
        : collect();

    $heroImg = \App\Services\ProductImageResolver::resolve('categories/home-appliances-hero.jpg');

    $circleCategories = array_map(function (array $item) use ($dbApplianceCategories): array {
        $imageKey = $item['slug'] ? ($dbApplianceCategories->get($item['slug']) ?: $item['fallback']) : $item['fallback'];
        $item['img'] = \App\Services\ProductImageResolver::resolve($imageKey);

        return $item;
    }, $circleCategories);
@endphp



<!-- Home Appliances Hub: Warm Editorial & Practical Engineering -->
<section class="my-space-lg space-y-6">
    <!-- 1. Navy Pill Sub-Navigation Strip -->
    <div class="bg-surface-container-low rounded-2xl border border-outline-variant/30 px-4 py-3">
        <div class="flex items-center justify-between gap-2 overflow-x-auto no-scrollbar">
            @foreach ($pillTabs as $tab)
                @php $label = $isAr ? $tab['ar'] : $tab['en']; @endphp
                <a href="{{ $tab['url'] }}"
                   class="shrink-0 bg-primary hover:bg-primary-container text-on-primary text-xs font-semibold px-4 py-2 rounded-full transition-colors shadow-xs">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- 2. "UPGRADE YOUR Everyday" Editorial Hero + Sunlit Kitchen Visual -->
    <div class="rounded-2xl overflow-hidden border border-outline-variant/30 shadow-sm">
        <div class="hub-appliances-hero-warm grid grid-cols-1 lg:grid-cols-12 items-stretch relative">
            <!-- Organic Decorative Shaabyati Gold/Navy Accents -->
            <div class="hidden sm:block absolute -left-10 -top-10 w-44 h-44 rounded-full bg-secondary-container/25 pointer-events-none"></div>
            <div class="hidden sm:block absolute left-1/3 -top-12 w-36 h-36 rounded-full bg-secondary-container/15 pointer-events-none"></div>

            <!-- Left Editorial Copy -->
            <div class="lg:col-span-5 relative z-10 p-6 sm:p-10 flex flex-col justify-center">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-wide text-primary uppercase leading-tight">
                    {{ __('UPGRADE YOUR') }}
                    <span class="block font-editorial-serif italic font-semibold normal-case text-4xl sm:text-5xl text-primary mt-0.5">
                        {{ __('Everyday') }}
                    </span>
                </h2>
                <p class="text-sm text-on-surface-variant mt-3 max-w-sm leading-relaxed font-medium">
                    {{ __('Discover modern appliances & essentials for a warmer, smarter home.') }}
                </p>
                <div class="mt-5">
                    <a href="#appliances-catalog"
                       class="inline-flex items-center gap-2 bg-primary hover:bg-primary-container text-on-primary text-xs font-extrabold uppercase tracking-wider px-6 py-2.5 rounded-full transition-colors shadow-sm">
                        <span>{{ __('Shop Now') }}</span>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- Right Sunlit Kitchen Lifestyle Visual -->
            <div class="lg:col-span-7 relative min-h-[200px] sm:min-h-[260px] lg:min-h-[300px]">
                <img src="{{ $heroImg }}"
                     alt="{{ __('Modern Kitchen Appliances') }}"
                     class="w-full h-full object-cover">
                <div class="hidden lg:block absolute inset-y-0 left-0 w-24 bg-gradient-to-r from-[#eff4ff] to-transparent pointer-events-none"></div>
            </div>
        </div>

        <!-- 3. Editorial Ticker Ribbon ("elevate your space ✦") -->
        <div class="bg-[#F6EBD6] border-t border-outline-variant/30 py-2 px-4 overflow-hidden">
            <div class="flex items-center justify-center gap-4 whitespace-nowrap text-xs sm:text-sm text-primary font-editorial-serif tracking-wide">
                @for ($i = 0; $i < 6; $i++)
                    <span>{{ $isAr ? 'ارتقِ بمساحة منزلك' : 'elevate your space' }}</span>
                    <span class="text-secondary-container">✦</span>
                @endfor
            </div>
        </div>
    </div>

    <!-- 4. Circular Appliance Medallion Carousel -->
    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 p-4 sm:p-5 shadow-xs" data-carousel-wrapper>
        <div class="relative">
            <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                class="hidden md:flex absolute -left-2 rtl:-left-auto rtl:-right-2 top-1/2 -translate-y-1/2 z-20 w-8 h-8 rounded-full bg-white text-primary border border-outline-variant/40 shadow-sm items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-base rtl-flip">chevron_left</span>
            </button>

            <div data-carousel-track
                 class="grid grid-flow-col auto-cols-[110px] sm:auto-cols-[124px] lg:auto-cols-[calc((100%-96px)/9)] gap-3 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory">
                @foreach ($circleCategories as $item)
                    @php $label = $isAr ? $item['ar'] : $item['en']; @endphp
                    <a href="{{ $item['url'] }}"
                       class="snap-start group flex flex-col items-center text-center">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-surface-container-low border border-outline-variant/30 group-hover:border-secondary-container flex items-center justify-center p-3 overflow-hidden transition-all shadow-xs">
                            <img src="{{ $item['img'] }}" alt="{{ $label }}" loading="lazy"
                                 class="w-full h-full object-contain mix-blend-multiply group-hover:scale-110 transition-transform duration-200">
                        </div>
                        <span class="mt-2 text-xs font-semibold text-on-surface group-hover:text-primary leading-tight line-clamp-2">
                            {{ $label }}
                        </span>
                    </a>
                @endforeach
            </div>

            <button type="button" data-carousel-next aria-label="{{ __('Next') }}"
                class="hidden md:flex absolute -right-2 rtl:-right-auto rtl:-left-2 top-1/2 -translate-y-1/2 z-20 w-8 h-8 rounded-full bg-white text-primary border border-outline-variant/40 shadow-sm items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-base rtl-flip">chevron_right</span>
            </button>
        </div>
    </div>

    <!-- 5. Practical Room & Need Split (Cooling & Laundry vs. Kitchen & Living) -->
    <div id="appliances-catalog" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 p-5 sm:p-6 flex flex-col justify-between shadow-xs">
            <div class="mb-4">
                <span class="inline-flex items-center gap-1 text-[11px] font-extrabold uppercase tracking-wider text-primary bg-surface-container-low border border-outline-variant/30 px-2.5 py-0.5 rounded-full">
                    <span class="material-symbols-outlined text-xs text-secondary-container">bolt</span>
                    {{ __('Inverter Energy Saver') }}
                </span>
                <h3 class="text-lg sm:text-xl font-extrabold text-primary mt-2">
                    {{ __('Cooling & Laundry Essentials') }}
                </h3>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    {{ __('Official Egypt agent warranties up to 10 years with scheduled home installation.') }}
                </p>
            </div>
            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'refrigerators']) }}"
                   class="bg-surface-container-low hover:bg-surface-container rounded-xl p-2.5 sm:p-3 text-center border border-outline-variant/20 transition-colors">
                    <span class="material-symbols-outlined text-2xl text-primary">kitchen</span>
                    <span class="block text-[11px] sm:text-xs font-bold text-on-surface mt-1 leading-tight">{{ __('Refrigerators') }}</span>
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'washing-machines']) }}"
                   class="bg-surface-container-low hover:bg-surface-container rounded-xl p-2.5 sm:p-3 text-center border border-outline-variant/20 transition-colors">
                    <span class="material-symbols-outlined text-2xl text-primary">local_laundry_service</span>
                    <span class="block text-[11px] sm:text-xs font-bold text-on-surface mt-1 leading-tight">{{ __('Washers') }}</span>
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'air-conditioners']) }}"
                   class="bg-surface-container-low hover:bg-surface-container rounded-xl p-2.5 sm:p-3 text-center border border-outline-variant/20 transition-colors">
                    <span class="material-symbols-outlined text-2xl text-primary">mode_fan</span>
                    <span class="block text-[11px] sm:text-xs font-bold text-on-surface mt-1 leading-tight">{{ __('Air Conditioners') }}</span>
                </a>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 p-5 sm:p-6 flex flex-col justify-between shadow-xs">
            <div class="mb-4">
                <span class="inline-flex items-center gap-1 text-[11px] font-extrabold uppercase tracking-wider text-on-secondary-container bg-secondary-container/20 border border-secondary-container/30 px-2.5 py-0.5 rounded-full">
                    <span class="material-symbols-outlined text-xs text-secondary">credit_card</span>
                    {{ __('0% Bank Installments') }}
                </span>
                <h3 class="text-lg sm:text-xl font-extrabold text-primary mt-2">
                    {{ __('Kitchen & Smart Living') }}
                </h3>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    {{ __('Digital air fryers, built-in ovens, espresso machines, and daily kitchen upgrades.') }}
                </p>
            </div>
            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']) }}?q=coffee"
                   class="bg-surface-container-low hover:bg-surface-container rounded-xl p-2.5 sm:p-3 text-center border border-outline-variant/20 transition-colors">
                    <span class="material-symbols-outlined text-2xl text-primary">coffee_maker</span>
                    <span class="block text-[11px] sm:text-xs font-bold text-on-surface mt-1 leading-tight">{{ __('Coffee Makers') }}</span>
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']) }}"
                   class="bg-surface-container-low hover:bg-surface-container rounded-xl p-2.5 sm:p-3 text-center border border-outline-variant/20 transition-colors">
                    <span class="material-symbols-outlined text-2xl text-primary">microwave</span>
                    <span class="block text-[11px] sm:text-xs font-bold text-on-surface mt-1 leading-tight">{{ __('Kitchen Gear') }}</span>
                </a>
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']) }}?q=air+fryer"
                   class="bg-surface-container-low hover:bg-surface-container rounded-xl p-2.5 sm:p-3 text-center border border-outline-variant/20 transition-colors">
                    <span class="material-symbols-outlined text-2xl text-primary">cooking</span>
                    <span class="block text-[11px] sm:text-xs font-bold text-on-surface mt-1 leading-tight">{{ __('Air Fryers') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 6. Top-Rated Home Appliances Carousel -->
    <div data-carousel-wrapper>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base sm:text-lg font-extrabold text-primary">
                {{ __('Top-Rated Home Appliances') }}
            </h3>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']) }}"
               class="bg-primary hover:bg-primary-container text-on-primary text-[11px] font-extrabold uppercase tracking-wider px-4 py-2 rounded-full transition-colors">
                {{ __('Shop Now') }}
            </a>
        </div>
        @if ($listings->isNotEmpty())
            <div class="relative">
                <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                    class="hidden md:flex absolute -left-3 rtl:-left-auto rtl:-right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-primary border border-outline-variant/40 shadow-md items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-lg rtl-flip">chevron_left</span>
                </button>
                <div data-carousel-track
                     class="grid grid-flow-col auto-cols-[170px] sm:auto-cols-[205px] lg:auto-cols-[calc((100%-60px)/6)] gap-2.5 sm:gap-3 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory pb-1">
                    @foreach ($listings as $index => $listing)
                        <div class="snap-start h-full">
                            @include('store.components.noon-product-card', [
                                'listing' => $listing,
                                'badgeText' => $index < 3 ? __('Official Warranty') : null,
                            ])
                        </div>
                    @endforeach
                </div>
                <button type="button" data-carousel-next aria-label="{{ __('Next') }}"
                    class="hidden md:flex absolute -right-3 rtl:-right-auto rtl:-left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-primary border border-outline-variant/40 shadow-md items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-lg rtl-flip">chevron_right</span>
                </button>
            </div>
        @else
            <div class="bg-surface-container-low rounded-xl p-6 border border-outline-variant/30 text-center text-sm text-on-surface-variant">
                {{ __('No appliance listings available right now.') }}
            </div>
        @endif
    </div>

    <!-- 7. Egyptian Buyer Practical Checklist -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-4 flex items-start gap-3">
            <span class="material-symbols-outlined text-primary text-2xl shrink-0">verified_user</span>
            <div>
                <h4 class="text-xs font-extrabold text-on-surface">{{ __('Authorized Agent Warranty') }}</h4>
                <p class="text-[11px] text-on-surface-variant mt-0.5">{{ __('1 to 10-year official Egyptian distributor coverage.') }}</p>
            </div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-4 flex items-start gap-3">
            <span class="material-symbols-outlined text-primary text-2xl shrink-0">engineering</span>
            <div>
                <h4 class="text-xs font-extrabold text-on-surface">{{ __('Scheduled Home Installation') }}</h4>
                <p class="text-[11px] text-on-surface-variant mt-0.5">{{ __('Certified technicians for ACs, washers, and refrigerators.') }}</p>
            </div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-4 flex items-start gap-3">
            <span class="material-symbols-outlined text-secondary-container text-2xl shrink-0">payments</span>
            <div>
                <h4 class="text-xs font-extrabold text-on-surface">{{ __('0% Interest Installments') }}</h4>
                <p class="text-[11px] text-on-surface-variant mt-0.5">{{ __('Split across 12–24 months with partner Egyptian banks.') }}</p>
            </div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-4 flex items-start gap-3">
            <span class="material-symbols-outlined text-primary text-2xl shrink-0">fact_check</span>
            <div>
                <h4 class="text-xs font-extrabold text-on-surface">{{ __('Doorstep Seal Inspection') }}</h4>
                <p class="text-[11px] text-on-surface-variant mt-0.5">{{ __('Verify factory seal & model number before sign-off.') }}</p>
            </div>
        </div>
    </div>
</section>
