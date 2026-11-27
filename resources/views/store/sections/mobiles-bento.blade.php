@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $subTiles = [
        [
            'en' => 'Audio Devices',
            'ar' => 'أجهزة الصوت',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']),
            'img' => 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=400&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Wearables',
            'ar' => 'ساعات ذكية',
            'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=watch',
            'img' => 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=400&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Tablets',
            'ar' => 'أجهزة تابلت',
            'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=tablet',
            'img' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=400&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Mobile Accessories',
            'ar' => 'ملحقات الموبايل',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']),
            'img' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=400&auto=format&fit=crop&q=80',
        ],
    ];
@endphp

<!-- Mobiles & Accessories Asymmetric Bento -->
<section class="my-space-lg">
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="noon-section-heading text-lg sm:text-xl md:text-2xl">
            {{ __('Mobiles and Accessories') }}
        </h2>
        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'mobile-phones']) }}"
           class="bg-primary hover:bg-primary-container text-white text-[11px] font-extrabold uppercase tracking-wider px-4 py-2 rounded-full transition-colors shrink-0">
            {{ __('View All') }}
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Left Hero Tile: Mobiles -->
        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones']) }}"
           class="lg:col-span-6 noon-warm-glow rounded-2xl border border-slate-200/70 p-5 sm:p-8 flex flex-col items-center justify-between text-center group hover:border-slate-300 hover:shadow-md transition-all min-h-[220px] sm:min-h-[260px] lg:min-h-[300px]">
            <div class="w-full max-w-[340px] aspect-[16/10] flex items-center justify-center my-auto">
                <img src="https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=800&auto=format&fit=crop&q=80"
                     alt="{{ __('Mobiles') }}"
                     loading="lazy"
                     class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300">
            </div>
            <span class="mt-4 text-sm sm:text-base font-extrabold uppercase tracking-wider text-slate-900">
                {{ __('Mobiles') }}
            </span>
        </a>

        <!-- Right 2x2 Subcategory Container -->
        <div class="lg:col-span-6 bg-[#F3F4F6] rounded-2xl border border-slate-200/70 p-4 sm:p-5 grid grid-cols-2 gap-4">
            @foreach ($subTiles as $tile)
                @php
                    $label = $isAr ? $tile['ar'] : $tile['en'];
                @endphp
                <a href="{{ $tile['url'] }}"
                   class="group flex flex-col items-center justify-between text-center rounded-xl p-3 hover:bg-white/80 transition-colors">
                    <div class="w-28 h-24 sm:w-32 sm:h-28 flex items-center justify-center">
                        <img src="{{ $tile['img'] }}" alt="{{ $label }}" loading="lazy"
                             class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <span class="mt-2 text-xs font-extrabold uppercase tracking-wide text-slate-900">
                        {{ $label }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
