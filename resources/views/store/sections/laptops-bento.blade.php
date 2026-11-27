@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $laptopTiles = [
        [
            'en' => 'Monitors',
            'ar' => 'شاشات كمبيوتر',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']),
            'img' => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=500&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Laptops',
            'ar' => 'أجهزة لابتوب',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']),
            'img' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=500&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Printers',
            'ar' => 'طابعات وماسحات',
            'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=printer',
            'img' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=500&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Data Storage',
            'ar' => 'وحدات تخزين',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']),
            'img' => 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=500&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Laptop Accessories',
            'ar' => 'ملحقات اللابتوب',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']),
            'img' => 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=500&auto=format&fit=crop&q=80',
        ],
        [
            'en' => 'Networking',
            'ar' => 'شبكات وراوتر',
            'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=router',
            'img' => 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?w=500&auto=format&fit=crop&q=80',
        ],
    ];
@endphp

<!-- Laptops & Accessories 3x2 Showcase -->
<section class="my-space-lg">
    <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="noon-section-heading text-lg sm:text-xl md:text-2xl">
            {{ __('Laptops and Accessories') }}
        </h2>
        <a href="{{ route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']) }}"
           class="bg-primary hover:bg-primary-container text-white text-[11px] font-extrabold uppercase tracking-wider px-4 py-2 rounded-full transition-colors shrink-0">
            {{ __('View All') }}
        </a>
    </div>

    <div class="noon-blush-glow rounded-2xl border border-slate-200/70 p-4 sm:p-6">
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 sm:gap-6">
            @foreach ($laptopTiles as $tile)
                @php
                    $label = $isAr ? $tile['ar'] : $tile['en'];
                @endphp
                <a href="{{ $tile['url'] }}"
                   class="group flex flex-col items-center justify-between text-center rounded-xl p-3 sm:p-4 hover:bg-white/75 transition-colors">
                    <div class="w-32 h-24 sm:w-40 sm:h-28 flex items-center justify-center">
                        <img src="{{ $tile['img'] }}" alt="{{ $label }}" loading="lazy"
                             class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300">
                    </div>
                    <span class="mt-3 text-xs sm:text-sm font-extrabold uppercase tracking-wide text-slate-900">
                        {{ $label }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
