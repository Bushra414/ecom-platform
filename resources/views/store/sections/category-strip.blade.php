@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $stripItems = [
        // Row 1 (12 items)
        ['en' => 'Powerbanks', 'ar' => 'باور بانك', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => asset('images/categories/electronics/powerbanks.jpg')],
        ['en' => 'Wearables', 'ar' => 'ساعات ذكية', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=smartwatch', 'img' => asset('images/categories/electronics/wearables.jpg')],
        ['en' => 'Headphones', 'ar' => 'سماعات رأس', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => asset('images/categories/electronics/headphones.jpg')],
        ['en' => 'TVs', 'ar' => 'تلفزيونات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'televisions']), 'img' => asset('images/categories/tvs.svg')],
        ['en' => 'Gaming', 'ar' => 'ألعاب فيديو', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => asset('images/categories/electronics/gaming.jpg')],
        ['en' => 'Data Storage', 'ar' => 'وحدات تخزين', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/categories/electronics/data-storage.jpg')],
        ['en' => 'Laptops', 'ar' => 'لابتوب', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/categories/laptops.jpg')],
        ['en' => 'Mobiles', 'ar' => 'موبايلات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones']), 'img' => asset('images/categories/smartphones.jpg')],
        ['en' => 'Cameras', 'ar' => 'كاميرات', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=camera', 'img' => asset('images/categories/electronics/cameras.jpg')],
        ['en' => 'Tablets', 'ar' => 'تابلت', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=tablet', 'img' => asset('images/categories/electronics/tablets.jpg')],
        ['en' => 'Networking', 'ar' => 'شبكات وراوتر', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=router', 'img' => asset('images/categories/electronics/networking.jpg')],
        ['en' => 'Printers', 'ar' => 'طابعات', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=printer', 'img' => asset('images/categories/electronics/printers.jpg')],
        // Row 2 (12 items)
        ['en' => 'Controllers', 'ar' => 'أذرع تحكم', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => asset('images/categories/electronics/controllers.jpg')],
        ['en' => 'Covers', 'ar' => 'جرابات حماية', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => asset('images/categories/electronics/covers.jpg')],
        ['en' => 'Games', 'ar' => 'ألعاب', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => asset('images/categories/electronics/games.jpg')],
        ['en' => 'Home Audio', 'ar' => 'مسرح منزلي', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => asset('images/categories/electronics/home-audio.svg')],
        ['en' => 'Monitors', 'ar' => 'شاشات كمبيوتر', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/categories/electronics/monitors.svg')],
        ['en' => 'Input Devices', 'ar' => 'لوحات وماوس', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => asset('images/categories/electronics/input-devices.svg')],
        ['en' => 'Speakers', 'ar' => 'سبيكرات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => asset('images/categories/electronics/speakers.svg')],
        ['en' => 'Receivers', 'ar' => 'ريسيفرات', 'url' => route($lp.'categories.show', ['category' => 'electronics']), 'img' => asset('images/categories/electronics/receivers.svg')],
        ['en' => 'Chargers & Cables', 'ar' => 'شواحن وكابلات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => asset('images/categories/electronics/chargers-cables.svg')],
        ['en' => 'Surveillance Cameras', 'ar' => 'كاميرات مراقبة', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=security', 'img' => asset('images/categories/electronics/surveillance-cameras.svg')],
        ['en' => 'Small Appliances', 'ar' => 'أجهزة صغيرة', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']), 'img' => asset('storage/categories/coffee-machines.png')],
        ['en' => 'Large Appliances', 'ar' => 'أجهزة كبيرة', 'url' => route($lp.'categories.show', ['category' => 'home-appliances']), 'img' => asset('storage/categories/refrigerators.png')],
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
