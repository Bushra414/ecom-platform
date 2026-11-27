@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $stripItems = [
        // Row 1 (12 items)
        ['en' => 'Powerbanks', 'ar' => 'باور بانك', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Wearables', 'ar' => 'ساعات ذكية', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=smartwatch', 'img' => 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Headphones', 'ar' => 'سماعات رأس', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'TVs', 'ar' => 'تلفزيونات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'televisions']), 'img' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Gaming', 'ar' => 'ألعاب فيديو', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => 'https://images.unsplash.com/photo-1486401899868-0e435ed85128?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Data Storage', 'ar' => 'وحدات تخزين', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Laptops', 'ar' => 'لابتوب', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Mobiles', 'ar' => 'موبايلات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones']), 'img' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02543?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Cameras', 'ar' => 'كاميرات', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=camera', 'img' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Tablets', 'ar' => 'تابلت', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=tablet', 'img' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Networking', 'ar' => 'شبكات وراوتر', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=router', 'img' => 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Printers', 'ar' => 'طابعات', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=printer', 'img' => 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?w=300&auto=format&fit=crop&q=80'],
        // Row 2 (12 items)
        ['en' => 'Controllers', 'ar' => 'أذرع تحكم', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => 'https://images.unsplash.com/photo-1606813907291-d86efa9b94db?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Covers', 'ar' => 'جرابات حماية', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => 'https://images.unsplash.com/photo-1601593346740-925612772716?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Games', 'ar' => 'ألعاب', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles']), 'img' => 'https://images.unsplash.com/photo-1552820728-8b83bb6b773f?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Home Audio', 'ar' => 'مسرح منزلي', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => 'https://images.unsplash.com/photo-1545454675-3531b543be5d?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Monitors', 'ar' => 'شاشات كمبيوتر', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Input Devices', 'ar' => 'لوحات وماوس', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers']), 'img' => 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Speakers', 'ar' => 'سبيكرات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'audio-headphones']), 'img' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Receivers', 'ar' => 'ريسيفرات', 'url' => route($lp.'categories.show', ['category' => 'electronics']), 'img' => 'https://images.unsplash.com/photo-1558002038-1055907df827?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Chargers & Cables', 'ar' => 'شواحن وكابلات', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'accessories']), 'img' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Surveillance Cameras', 'ar' => 'كاميرات مراقبة', 'url' => route($lp.'categories.show', ['category' => 'electronics']).'?q=security', 'img' => 'https://images.unsplash.com/photo-1557324232-b8917d3c3dcb?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Small Appliances', 'ar' => 'أجهزة صغيرة', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances']), 'img' => 'https://images.unsplash.com/photo-1574269909862-7e1d70bb8078?w=300&auto=format&fit=crop&q=80'],
        ['en' => 'Large Appliances', 'ar' => 'أجهزة كبيرة', 'url' => route($lp.'categories.show', ['category' => 'home-appliances']), 'img' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=300&auto=format&fit=crop&q=80'],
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
