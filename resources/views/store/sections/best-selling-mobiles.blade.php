@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $mobiles = $bestSellingMobiles ?? collect();
@endphp

<!-- Best Selling Mobiles Carousel -->
<section class="my-space-lg" data-carousel-wrapper>
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="noon-section-heading text-lg sm:text-xl md:text-2xl">
            {{ __('Best Selling Mobiles') }}
        </h2>
        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones']) }}"
           class="bg-[#E4EEFF] hover:bg-[#D4E4FF] text-primary text-[11px] font-extrabold uppercase tracking-wider px-4 py-2 rounded-full transition-colors shrink-0">
            {{ __('Shop Now') }}
        </a>
    </div>

    @if ($mobiles->isNotEmpty())
        <div class="relative group/carousel">
            <!-- Previous Arrow -->
            <button type="button" data-carousel-prev aria-label="{{ __('Previous') }}"
                class="hidden md:flex absolute -left-3 rtl:-left-auto rtl:-right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white/95 hover:bg-white text-slate-800 border border-slate-200 shadow-md items-center justify-center transition-opacity cursor-pointer">
                <span class="material-symbols-outlined text-lg rtl-flip">chevron_left</span>
            </button>

            <!-- Scrollable Track -->
            <div data-carousel-track
                 class="grid grid-flow-col auto-cols-[170px] sm:auto-cols-[205px] lg:auto-cols-[calc((100%-60px)/6)] gap-2.5 sm:gap-3 overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory pb-1">
                @foreach ($mobiles as $index => $listing)
                    <div class="snap-start h-full">
                        @include('store.components.noon-product-card', [
                            'listing' => $listing,
                            'badgeText' => $index < 4 ? __('Best Seller') : null,
                        ])
                    </div>
                @endforeach
            </div>

            <!-- Next Arrow -->
            <button type="button" data-carousel-next aria-label="{{ __('Next') }}"
                class="hidden md:flex absolute -right-3 rtl:-right-auto rtl:-left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white/95 hover:bg-white text-slate-800 border border-slate-200 shadow-md items-center justify-center transition-opacity cursor-pointer">
                <span class="material-symbols-outlined text-lg rtl-flip">chevron_right</span>
            </button>
        </div>
    @else
        <div class="bg-white rounded-xl p-6 border border-slate-200/80 text-center text-sm text-slate-500">
            {{ __('No mobile listings available right now.') }}
        </div>
    @endif
</section>
