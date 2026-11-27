@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $listings = $categoryListings ?? collect();

    $mensCategories = [
        ['en' => 'Casual Shirts', 'ar' => 'قمصان كاجوال', 'q' => 'shirt', 'img' => 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Polos & Tees', 'ar' => 'بولو وتيشيرت', 'q' => 'polo', 'img' => 'https://images.unsplash.com/photo-1581655353564-df123a1eb820?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Denim & Chinos', 'ar' => 'جينز وتشينو', 'q' => 'jeans', 'img' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Outerwear', 'ar' => 'جواكت وبليزر', 'q' => 'jacket', 'img' => 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Footwear', 'ar' => 'أحذية رجالية', 'q' => 'shoes', 'img' => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=400&auto=format&fit=crop&q=80'],
    ];
@endphp

<!-- Men's Clothing Hub: Architectural Tailoring & Street Utility -->
<section class="my-space-lg space-y-6">
    <!-- Lookbook Split Banner -->
    <div class="hub-mens-hero rounded-2xl overflow-hidden text-white grid grid-cols-1 lg:grid-cols-12 border border-slate-800 shadow-md lg:min-h-[320px]">
        <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between gap-5">
            <div>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.18em] text-secondary-container">
                    <span class="w-5 h-px bg-secondary-container"></span>
                    {{ __('Architectural Menswear') }}
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight mt-2 text-white">
                    {{ __('Tailored Utility & Egyptian Giza Cotton') }}
                </h2>
                <p class="text-sm text-on-primary-container mt-2 max-w-xl leading-relaxed">
                    {{ __('Clean-cut everyday essentials, breathable long-staple cotton polos, and structured outerwear from Cairo’s finest menswear houses.') }}
                </p>
            </div>

            <!-- Quick Occasion & Fit Shortcuts (fills middle space with actionable navigation) -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                @foreach ([
                    ['en' => 'Tailored & Suits', 'ar' => 'بدل وكلاسيك', 'q' => 'suit'],
                    ['en' => 'Smart Casual', 'ar' => 'سمارت كاجوال', 'q' => 'shirt'],
                    ['en' => 'Denim & Chinos', 'ar' => 'جينز وتشينو', 'q' => 'jeans'],
                    ['en' => 'Leather Shoes', 'ar' => 'أحذية جلد', 'q' => 'shoes'],
                ] as $quick)
                    <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'mens-clothing']) }}?q={{ $quick['q'] }}"
                       class="bg-white/5 hover:bg-white/10 border border-white/10 hover:border-secondary-container/60 rounded-xl px-3 py-2.5 transition-colors flex items-center justify-between gap-1">
                        <span class="text-xs font-bold text-white truncate">{{ $isAr ? $quick['ar'] : $quick['en'] }}</span>
                        <span class="material-symbols-outlined text-sm text-secondary-container rtl-flip shrink-0">arrow_forward</span>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'mens-clothing']) }}"
                   class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container text-xs font-extrabold uppercase tracking-wider px-5 py-2.5 rounded-lg transition-colors">
                    {{ __("Shop All Men's") }}
                </a>
                <span class="text-xs text-slate-300 border border-white/15 px-3 py-2 rounded-lg flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-secondary-container">swap_horiz</span>
                    {{ __('15-Day Free Size Exchange') }}
                </span>
            </div>
        </div>

        <div class="lg:col-span-5 relative h-[260px] lg:h-auto lg:max-h-[360px] bg-slate-900 overflow-hidden">
            <img src="https://images.unsplash.com/photo-1617137968427-85924c800a22?w=900&auto=format&fit=crop&q=80"
                 alt="{{ __("Men's Clothing") }}"
                 class="w-full h-full object-cover object-top opacity-95">
            <div class="absolute inset-0 bg-gradient-to-t from-[#0e1b2e]/75 via-transparent to-transparent lg:bg-gradient-to-r lg:from-[#0e1b2e] lg:via-[#0e1b2e]/20 lg:to-transparent"></div>
        </div>
    </div>

    <!-- Shop by Fit & Category (5-Column Architectural Strip) -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base sm:text-lg font-extrabold uppercase tracking-wider text-[#141A23]">
                {{ __('Shop by Fit & Category') }}
            </h3>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'mens-clothing']) }}"
               class="text-xs font-bold text-[#141A23] hover:underline">
                {{ __('View Catalog') }}
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            @foreach ($mensCategories as $item)
                @php $label = $isAr ? $item['ar'] : $item['en']; @endphp
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'mens-clothing']) }}?q={{ $item['q'] }}"
                   class="group bg-[#F8F7F4] rounded-xl overflow-hidden border border-stone-200 hover:border-[#141A23] transition-all flex flex-col">
                    <div class="aspect-[4/3] overflow-hidden bg-stone-100">
                        <img src="{{ $item['img'] }}" alt="{{ $label }}" loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <div class="p-3 flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wide text-[#141A23]">{{ $label }}</span>
                        <span class="material-symbols-outlined text-sm text-stone-500 group-hover:text-[#141A23] rtl-flip">arrow_forward</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Men's Bestsellers Carousel -->
    <div data-carousel-wrapper>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base sm:text-lg font-extrabold uppercase tracking-wider text-[#141A23]">
                {{ __("Men's Essentials & New Arrivals") }}
            </h3>
        </div>
        @if ($listings->isNotEmpty())
            <div class="relative">
                <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                    class="hidden md:flex absolute -left-3 rtl:-left-auto rtl:-right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-slate-800 border border-slate-200 shadow-md items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-lg rtl-flip">chevron_left</span>
                </button>
                <div data-carousel-track
                     class="grid grid-flow-col auto-cols-[170px] sm:auto-cols-[205px] lg:auto-cols-[calc((100%-60px)/6)] gap-2.5 sm:gap-3 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory pb-1">
                    @foreach ($listings as $listing)
                        <div class="snap-start h-full">
                            @include('store.components.noon-product-card', ['listing' => $listing])
                        </div>
                    @endforeach
                </div>
                <button type="button" data-carousel-next aria-label="{{ __('Next') }}"
                    class="hidden md:flex absolute -right-3 rtl:-right-auto rtl:-left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-slate-800 border border-slate-200 shadow-md items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-lg rtl-flip">chevron_right</span>
                </button>
            </div>
        @else
            <div class="bg-[#F8F7F4] rounded-xl p-6 border border-stone-200 text-center text-sm text-stone-600">
                {{ __("New men's arrivals are being stocked — check back shortly.") }}
            </div>
        @endif
    </div>
</section>
