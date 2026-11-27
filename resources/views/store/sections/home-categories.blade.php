@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $homeCategories = [
        ['en' => 'Electronics', 'ar' => 'الإلكترونيات', 'img' => 'images/categories/electronics.jpg', 'url' => route($lp.'categories.show', ['category' => 'electronics'])],
        ['en' => 'Mobile Phones', 'ar' => 'الهواتف الذكية', 'img' => 'images/categories/smartphones.jpg', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'smartphones'])],
        ['en' => 'Laptops & PC', 'ar' => 'لابتوب وكمبيوتر', 'img' => 'images/categories/laptops.jpg', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'laptops-computers'])],
        ['en' => 'TVs & Screens', 'ar' => 'تلفزيونات وشاشات', 'img' => 'images/categories/tvs.svg', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'televisions'])],
        ['en' => 'Gaming', 'ar' => 'ألعاب الفيديو', 'img' => 'images/categories/gaming.svg', 'url' => route($lp.'categories.subcategory', ['category' => 'electronics', 'subcategory' => 'gaming-consoles'])],
        ['en' => 'Home Appliances', 'ar' => 'الأجهزة المنزلية', 'img' => 'images/categories/home-appliances.svg', 'url' => route($lp.'categories.show', ['category' => 'home-appliances'])],
        ['en' => 'Kitchen Gear', 'ar' => 'أجهزة المطبخ', 'img' => 'images/categories/kitchen-gear.svg', 'url' => route($lp.'categories.subcategory', ['category' => 'home-appliances', 'subcategory' => 'kitchen-appliances'])],
        ['en' => "Women's Fashion", 'ar' => 'أزياء نسائية', 'img' => 'images/categories/womens-fashion.svg', 'url' => route($lp.'categories.show', ['category' => 'womens-clothing'])],
        ['en' => "Men's Fashion", 'ar' => 'أزياء رجالية', 'img' => 'images/categories/mens-fashion.svg', 'url' => route($lp.'categories.show', ['category' => 'mens-clothing'])],
        ['en' => 'Kids Clothing', 'ar' => 'ملابس الأطفال', 'img' => 'images/categories/kids-clothing.svg', 'url' => route($lp.'categories.show', ['category' => 'kids-clothing'])],
    ];
@endphp

<!-- Immediate Category Discovery Bar -->
<section aria-label="{{ __('Shop by Category') }}" class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-4">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base sm:text-lg font-bold text-[#091426] tracking-tight">
            {{ __('Shop by Category') }}
        </h2>
        <a href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}"
           class="text-xs font-semibold text-slate-600 hover:text-[#091426] inline-flex items-center gap-1 transition-colors">
            <span>{{ __('Explore Electronics') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    <div class="grid grid-flow-col auto-cols-[104px] sm:grid-flow-row sm:grid-cols-5 lg:grid-cols-10 gap-3.5 overflow-x-auto no-scrollbar py-2">
        @foreach ($homeCategories as $cat)
            @php $label = $isAr ? $cat['ar'] : $cat['en']; @endphp
            <a href="{{ $cat['url'] }}"
               class="group flex flex-col items-center text-center gap-2.5 transition-all duration-300">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl overflow-hidden bg-[#F4F6FA] transition-all duration-300 group-hover:-translate-y-1.5 group-hover:shadow-lg group-hover:ring-2 group-hover:ring-[#FEA619]/70">
                    <img src="{{ asset($cat['img']) }}"
                         alt="{{ $label }}"
                         loading="lazy"
                         class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                </div>
                <span class="text-xs font-semibold text-[#091426] group-hover:text-[#D77A0A] leading-tight line-clamp-2 transition-colors">
                    {{ $label }}
                </span>
            </a>
        @endforeach
    </div>
</section>
