@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $stripItems = [
        // Row 1 (12 items)
        ['en' => 'Powerbanks', 'ar' => 'باور بانك', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Wearables', 'ar' => 'ساعات ذكية', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=smartwatch', 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Headphones', 'ar' => 'سماعات رأس', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'TVs', 'ar' => 'تلفزيونات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'televisions']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Gaming', 'ar' => 'ألعاب فيديو', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Data Storage', 'ar' => 'وحدات تخزين', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Laptops', 'ar' => 'لابتوب', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Mobiles', 'ar' => 'موبايلات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Cameras', 'ar' => 'كاميرات', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=camera', 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Tablets', 'ar' => 'تابلت', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=tablet', 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Networking', 'ar' => 'شبكات وراوتر', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=router', 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Printers', 'ar' => 'طابعات', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=printer', 'img' => asset('images/shaabyati-logo.svg')],
        // Row 2 (12 items)
        ['en' => 'Controllers', 'ar' => 'أذرع تحكم', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Covers', 'ar' => 'جرابات حماية', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Games', 'ar' => 'ألعاب', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Home Audio', 'ar' => 'مسرح منزلي', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Monitors', 'ar' => 'شاشات كمبيوتر', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Input Devices', 'ar' => 'لوحات وماوس', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Speakers', 'ar' => 'سبيكرات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Receivers', 'ar' => 'ريسيفرات', 'url' => route($lp.'categories.show', ['category' => 'electronics']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Chargers & Cables', 'ar' => 'شواحن وكابلات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Surveillance Cameras', 'ar' => 'كاميرات مراقبة', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=security', 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Small Appliances', 'ar' => 'أجهزة صغيرة', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']), 'img' => asset('images/shaabyati-logo.svg')],
        ['en' => 'Large Appliances', 'ar' => 'أجهزة كبيرة', 'url' => route($lp.'categories.show', ['category' => 'home-appliances']), 'img' => asset('images/shaabyati-logo.svg')],
    ];
@endphp

<!-- 2-Row Quick Category Icon Strip -->
<section aria-label="{{ __('Quick Electronics Categories') }}" class="my-space-md">
    <div class="noon-category-strip-bg rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs">
        <div class="grid grid-rows-2 grid-flow-col auto-cols-[100px] sm:auto-cols-[112px] xl:grid-flow-row xl:grid-cols-12 overflow-x-auto no-scrollbar divide-x divide-y divide-white/70 rtl:divide-x-reverse">
            @foreach ($stripItems as $item)
                @php
                    $label = $isAr ? $item['ar'] : $item['en'];
                @endphp
                <a href="{{ $item['url'] }}"
                   class="group flex flex-col items-center justify-between p-2.5 sm:p-3 hover:bg-white/70 transition-colors text-center">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 flex items-center justify-center rounded-xl overflow-hidden mb-1.5">
                        <img src="{{ $item['img'] }}" alt="{{ $label }}" loading="lazy"
                             class="w-full h-full object-contain mix-blend-multiply group-hover:scale-110 transition-transform duration-200">
                    </div>
                    <span class="text-[11px] font-semibold text-slate-800 group-hover:text-primary leading-tight line-clamp-2">
                        {{ $label }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
