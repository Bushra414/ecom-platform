@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $listings = $categoryListings ?? collect();

    $womensEdits = [
        ['en' => 'Dresses & Jumpsuits', 'ar' => 'فساتين وأوفرول', 'q' => 'dress', 'img' => 'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=500&auto=format&fit=crop&q=80'],
        ['en' => 'Abayas & Modest Wear', 'ar' => 'عبايات وأزياء محتشمة', 'q' => 'abaya', 'img' => 'https://images.unsplash.com/photo-1583846783214-7229a91b20ed?w=500&auto=format&fit=crop&q=80'],
        ['en' => 'Blouses & Knitwear', 'ar' => 'بلوزات وتريكو', 'q' => 'blouse', 'img' => 'https://images.unsplash.com/photo-1564257631407-4deb1f99d992?w=500&auto=format&fit=crop&q=80'],
        ['en' => 'Shoes & Handbags', 'ar' => 'أحذية وحقائب', 'q' => 'bag', 'img' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=500&auto=format&fit=crop&q=80'],
    ];
@endphp

<!-- Women's Clothing Hub: Warm Editorial Atelier -->
<section class="my-space-lg space-y-6">
    <!-- Asymmetric Magazine Bento -->
    <div class="hub-womens-atelier rounded-2xl border border-outline-variant/30 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-secondary">
                    {{ __('The Warm Atelier Edit') }}
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-primary mt-0.5">
                    {{ __("Women's Contemporary & Modest Collection") }}
                </h2>
            </div>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'womens-clothing']) }}"
               class="bg-primary hover:bg-primary-container text-on-primary text-xs font-bold px-5 py-2.5 rounded-full transition-colors">
                {{ __("Explore Women's") }}
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <!-- Left Tall Editorial Card -->
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'womens-clothing']) }}"
               class="lg:col-span-5 relative rounded-2xl overflow-hidden min-h-[230px] sm:min-h-[280px] lg:min-h-[320px] group border border-outline-variant/30">
                <img src="https://images.unsplash.com/photo-1483985988635-7672837f51b9?w=800&auto=format&fit=crop&q=80"
                     alt="{{ __("Women's Editorial") }}"
                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-primary/90 via-primary/25 to-transparent flex flex-col justify-end p-6 text-white">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-secondary-container">
                        {{ __('Curated Seasonal Looks') }}
                    </span>
                    <h3 class="text-xl font-extrabold mt-1">
                        {{ __('Effortless Linen, Cotton & Evening Wear') }}
                    </h3>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-[#F6EBD6] mt-2">
                        <span>{{ __('Shop the Edit') }}</span>
                        <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                    </span>
                </div>
            </a>

            <!-- Right 2x2 Curated Tiles -->
            <div class="lg:col-span-7 grid grid-cols-2 gap-2.5 sm:gap-4">
                @foreach ($womensEdits as $tile)
                    @php $label = $isAr ? $tile['ar'] : $tile['en']; @endphp
                    <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'womens-clothing']) }}?q={{ $tile['q'] }}"
                       class="group bg-white/95 hover:bg-white rounded-2xl overflow-hidden border border-outline-variant/30 hover:border-secondary-container transition-all flex flex-col justify-between">
                        <div class="aspect-[16/10] overflow-hidden bg-surface-container-low">
                            <img src="{{ $tile['img'] }}" alt="{{ $label }}" loading="lazy"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="p-2.5 sm:p-4 flex items-center justify-between">
                            <span class="text-xs sm:text-sm font-bold text-primary">{{ $label }}</span>
                            <span class="material-symbols-outlined text-base text-secondary-container rtl-flip">arrow_forward</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Women's Trending Carousel -->
    <div data-carousel-wrapper>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base sm:text-lg font-extrabold text-[#2A1D1B]">
                {{ __("Trending in Women's Clothing") }}
            </h3>
        </div>
        @if ($listings->isNotEmpty())
            <div class="relative">
                <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                    class="hidden md:flex absolute -left-3 rtl:-left-auto rtl:-right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-[#2A1D1B] border border-[#E7D8CB] shadow-md items-center justify-center cursor-pointer">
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
                    class="hidden md:flex absolute -right-3 rtl:-right-auto rtl:-left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white text-[#2A1D1B] border border-[#E7D8CB] shadow-md items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-lg rtl-flip">chevron_right</span>
                </button>
            </div>
        @else
            <div class="bg-[#FAF6F2] rounded-xl p-6 border border-[#E7D8CB] text-center text-sm text-[#6E5650]">
                {{ __("New women's collections are arriving soon.") }}
            </div>
        @endif
    </div>
</section>
