@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $eListings = isset($electronicsListings) && $electronicsListings->isNotEmpty() ? $electronicsListings : collect();
    $aListings = isset($appliancesListings) && $appliancesListings->isNotEmpty() ? $appliancesListings : collect();
    $gListings = isset($gamingListings) && $gamingListings->isNotEmpty() ? $gamingListings : collect();
    $storeCounts = $storeCountsByProduct ?? [];
@endphp

<!-- Curated Product Collections (Varied Merchandising Layouts) -->

<!-- Collection A: Electronics & Mobile (Full-Width 6-Column Responsive Grid) -->
<section class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-2.5 border-b border-slate-200">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-[#091426]">
                {{ __('Electronics & Mobiles Hub') }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ __('Smartphones, laptops, audio, and everyday tech from participating stores') }}
            </p>
        </div>
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar whitespace-nowrap text-xs">
            <a href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}"
               class="px-3 py-1.5 bg-[#091426] text-white rounded-md font-semibold">
                {{ __('All Electronics') }}
            </a>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones']) }}"
               class="px-3 py-1.5 bg-white hover:bg-slate-100 text-[#091426] border border-slate-200 rounded-md font-semibold transition-colors">
                {{ __('Smartphones') }}
            </a>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}"
               class="px-3 py-1.5 bg-white hover:bg-slate-100 text-[#091426] border border-slate-200 rounded-md font-semibold transition-colors">
                {{ __('Laptops') }}
            </a>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']) }}"
               class="px-3 py-1.5 bg-white hover:bg-slate-100 text-[#091426] border border-slate-200 rounded-md font-semibold transition-colors">
                {{ __('Audio & Gadgets') }}
            </a>
        </div>
    </div>

    @if($eListings->isNotEmpty())
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach($eListings->take(6) as $listing)
                @php
                    $pid = $listing->variant?->product_id;
                    $sCount = $pid ? ($storeCounts[$pid] ?? 1) : 1;
                @endphp
                @include('store.components.express-product-card', [
                    'listing' => $listing,
                    'storeCount' => $sCount,
                ])
            @endforeach
        </div>
    @else
        <div class="py-6 text-center text-slate-500 text-sm bg-white rounded-xl border border-slate-200">
            {{ __('No electronics listed currently.') }}
        </div>
    @endif
</section>

<!-- Collection B: Home Appliances (Horizontal Scroll-Snap Carousel) -->
<section class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5" data-carousel-wrapper>
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4 pb-2.5 border-b border-slate-200">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-[#091426]">
                {{ __('Home & Kitchen Appliances') }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ __('Refrigerators, washing machines, air conditioners, and kitchen essentials') }}
            </p>
        </div>
        <a class="text-xs font-semibold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'home-appliances']) }}">
            <span>{{ __('View All') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    @if($aListings->isNotEmpty())
        <div class="relative">
            <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                class="hidden md:flex absolute -left-3 rtl:-left-auto rtl:-right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-[#091426] border border-slate-200 shadow-md items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-lg rtl-flip">chevron_left</span>
            </button>
            <div data-carousel-track
                 class="grid grid-flow-col auto-cols-[170px] sm:auto-cols-[205px] lg:auto-cols-[calc((100%-60px)/6)] gap-2.5 sm:gap-3 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory pb-1">
                @foreach($aListings->take(6) as $listing)
                    @php
                        $pid = $listing->variant?->product_id;
                        $sCount = $pid ? ($storeCounts[$pid] ?? 1) : 1;
                    @endphp
                    <div class="snap-start h-full">
                        @include('store.components.express-product-card', [
                            'listing' => $listing,
                            'storeCount' => $sCount,
                        ])
                    </div>
                @endforeach
            </div>
            <button type="button" data-carousel-next aria-label="{{ __('Next') }}"
                class="hidden md:flex absolute -right-3 rtl:-right-auto rtl:-left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-[#091426] border border-slate-200 shadow-md items-center justify-center cursor-pointer">
                <span class="material-symbols-outlined text-lg rtl-flip">chevron_right</span>
            </button>
        </div>
    @else
        <div class="py-6 text-center text-slate-500 text-sm bg-white rounded-xl border border-slate-200">
            {{ __('No home appliances listed currently.') }}
        </div>
    @endif
</section>

<!-- Collection C: Gaming, Audio & Accessories (Asymmetric Editorial + 4-Card Grid) -->
<section class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4 pb-2.5 border-b border-slate-200">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-[#091426]">
                {{ __('Gaming, Audio & Smart Tech') }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ __('Consoles, controllers, headphones, and fast charging accessories') }}
            </p>
        </div>
        <a class="text-xs font-semibold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors"
           href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']) }}">
            <span>{{ __('Explore Gaming & Audio') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-stretch">
        @php
            $gamingBannerImg = \App\Services\ProductImageResolver::resolve('categories/gaming-audio-hero.jpg');
        @endphp
        <!-- Editorial Feature Banner (4 cols) -->
        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']) }}"
           class="lg:col-span-4 relative rounded-xl overflow-hidden bg-[#091426] text-white min-h-[220px] flex flex-col justify-end p-6 group border border-slate-200">
            <img src="{{ $gamingBannerImg }}"
                 alt="{{ __('Gaming, Audio & Smart Tech') }}"
                 loading="lazy"
                 class="absolute inset-0 w-full h-full object-cover opacity-75 group-hover:scale-105 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-t from-[#091426] via-[#091426]/65 to-transparent"></div>
            <div class="relative z-10">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                    {{ __('Curated Collection') }}
                </span>
                <h3 class="text-xl font-extrabold mt-1">
                    {{ __('Consoles, Audio & Accessories') }}
                </h3>
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-200 mt-2">
                    <span>{{ __('Shop Collection') }}</span>
                    <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                </span>
            </div>
        </a>

        <!-- 4 Product Cards (8 cols) -->
        <div class="lg:col-span-8">
            @if($gListings->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 h-full">
                    @foreach($gListings->take(4) as $listing)
                        @php
                            $pid = $listing->variant?->product_id;
                            $sCount = $pid ? ($storeCounts[$pid] ?? 1) : 1;
                        @endphp
                        @include('store.components.express-product-card', [
                            'listing' => $listing,
                            'storeCount' => $sCount,
                        ])
                    @endforeach
                </div>
            @else
                <div class="h-full flex items-center justify-center py-8 text-center text-slate-500 text-sm bg-white rounded-xl border border-slate-200">
                    {{ __('No gaming or audio gear listed currently.') }}
                </div>
            @endif
        </div>
    </div>
</section>
