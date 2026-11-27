@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $listings = $categoryListings ?? collect();

    $ageGroups = [
        ['en' => 'Baby (0–24M)', 'ar' => 'رضّع (0–24 شهر)', 'badge' => 'bg-sky-100 text-sky-800', 'q' => 'baby', 'img' => 'https://images.unsplash.com/photo-1522771930-78848d9293e8?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Toddlers (2–5Y)', 'ar' => 'أطفال (2–5 سنوات)', 'badge' => 'bg-amber-100 text-amber-800', 'q' => 'toddler', 'img' => 'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Girls (6–14Y)', 'ar' => 'بنات (6–14 سنة)', 'badge' => 'bg-rose-100 text-rose-800', 'q' => 'girls', 'img' => 'https://images.unsplash.com/photo-1518831959646-742c3a14ebf7?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Boys (6–14Y)', 'ar' => 'أولاد (6–14 سنة)', 'badge' => 'bg-emerald-100 text-emerald-800', 'q' => 'boys', 'img' => 'https://images.unsplash.com/photo-1503919545889-aef636e10ad4?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'School & Bags', 'ar' => 'مدرسة وحقائب', 'badge' => 'bg-indigo-100 text-indigo-800', 'q' => 'school', 'img' => 'https://images.unsplash.com/photo-1588072432836-e10032774350?w=400&auto=format&fit=crop&q=80'],
        ['en' => 'Kids Footwear', 'ar' => 'أحذية أطفال', 'badge' => 'bg-orange-100 text-orange-800', 'q' => 'shoes', 'img' => 'https://images.unsplash.com/photo-1514989940723-e8e51635b782?w=400&auto=format&fit=crop&q=80'],
    ];
@endphp

<!-- Kids Clothing Hub: Playful Studio Blocks & Age-Stage Navigation -->
<section class="my-space-lg space-y-6">
    <!-- Age-Stage Studio Band -->
    <div class="hub-kids-studio rounded-2xl border border-outline-variant/30 p-5 sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-primary text-[11px] font-extrabold uppercase tracking-wider shadow-xs">
                    <span class="material-symbols-outlined text-sm text-secondary-container">child_care</span>
                    {{ __('Shop by Age & Stage') }}
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-primary mt-2">
                    {{ __('Kids Clothing — Soft Cotton, Built for Play') }}
                </h2>
            </div>
            <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'kids-clothing']) }}"
               class="bg-secondary-container hover:bg-secondary-fixed text-on-secondary-container text-xs font-extrabold px-5 py-2.5 rounded-full transition-colors shadow-xs">
                {{ __('Shop All Kids') }}
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($ageGroups as $group)
                @php $label = $isAr ? $group['ar'] : $group['en']; @endphp
                <a href="{{ route($lp.'categories.subcategory', ['category' => 'fashion-clothing', 'subcategory' => 'kids-clothing']) }}?q={{ $group['q'] }}"
                   class="group bg-white rounded-2xl p-3 border border-white hover:border-sky-300 shadow-xs hover:shadow-md transition-all flex flex-col items-center text-center">
                    <div class="w-full aspect-square rounded-xl overflow-hidden bg-slate-50 mb-2.5">
                        <img src="{{ $group['img'] }}" alt="{{ $label }}" loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <span class="text-xs font-extrabold text-slate-900">{{ $label }}</span>
                    <span class="mt-1 text-[10px] font-bold px-2 py-0.5 rounded-full {{ $group['badge'] }}">
                        {{ __('Explore') }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Parent-Practical Trust Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-5 pt-4 border-t border-white/80">
            <div class="flex items-center gap-2.5 bg-white/80 rounded-xl px-3.5 py-2.5">
                <span class="material-symbols-outlined text-emerald-600 text-xl">eco</span>
                <span class="text-xs font-bold text-slate-800">{{ __('100% Breathable Egyptian Cotton') }}</span>
            </div>
            <div class="flex items-center gap-2.5 bg-white/80 rounded-xl px-3.5 py-2.5">
                <span class="material-symbols-outlined text-sky-600 text-xl">local_laundry_service</span>
                <span class="text-xs font-bold text-slate-800">{{ __('Durable, Wash-Safe Colors & Seams') }}</span>
            </div>
            <div class="flex items-center gap-2.5 bg-white/80 rounded-xl px-3.5 py-2.5">
                <span class="material-symbols-outlined text-amber-600 text-xl">swap_horiz</span>
                <span class="text-xs font-bold text-slate-800">{{ __('15-Day Free Size Exchange') }}</span>
            </div>
        </div>
    </div>

    <!-- Kids Bestsellers Carousel -->
    <div data-carousel-wrapper>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                {{ __('Popular Picks for Kids') }}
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
            <div class="bg-sky-50/60 rounded-xl p-6 border border-sky-200/70 text-center text-sm text-slate-600">
                {{ __('Kids clothing arrivals are being stocked — check back soon.') }}
            </div>
        @endif
    </div>
</section>
