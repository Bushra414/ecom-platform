@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $laptopTiles = [
        [
            'en' => 'Monitors',
            'ar' => 'شاشات كمبيوتر',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']),
            'img' => asset('images/categories/electronics/monitors.svg'),
        ],
        [
            'en' => 'Laptops',
            'ar' => 'أجهزة لابتوب',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']),
            'img' => asset('images/categories/laptops.jpg'),
        ],
        [
            'en' => 'Printers',
            'ar' => 'طابعات وماسحات',
            'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=printer',
            'img' => asset('images/categories/electronics/printers.jpg'),
        ],
        [
            'en' => 'Data Storage',
            'ar' => 'وحدات تخزين',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']),
            'img' => asset('images/categories/electronics/data-storage.jpg'),
        ],
        [
            'en' => 'Laptop Accessories',
            'ar' => 'ملحقات اللابتوب',
            'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']),
            'img' => asset('images/categories/electronics/laptop-accessories.svg'),
        ],
        [
            'en' => 'Networking',
            'ar' => 'شبكات وراوتر',
            'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=router',
            'img' => asset('images/categories/electronics/networking.jpg'),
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
