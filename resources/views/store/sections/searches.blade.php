@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $dynamicTags = [];
    if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
        $dynamicTags = \App\Modules\Catalog\Models\Product::query()
            ->where('catalog_status', \App\Modules\Catalog\Enums\CatalogStatus::Active)
            ->whereHas('variants.listings', fn ($l) => $l->where('status', \App\Modules\Listings\Enums\ListingStatus::Active))
            ->take(12)
            ->pluck($isAr ? 'name_ar' : 'name_en')
            ->filter()
            ->map(fn ($name) => \Illuminate\Support\Str::words($name, 5, ''))
            ->unique()
            ->values()
            ->all();
    }

    $fallbackTags = $isAr ? [
        'سامسونج جالاكسي S24 الترا',
        'ايفون 16 برو ماكس',
        'بلايستيشن 5 سليم',
        'شاحن أنكر سريع 65 واط',
        'تلفزيون سامسونج 65 بوصة',
        'لابتوب ديل انسبايرون',
        'سماعات سوني لاسلكية',
        'قلاية هوائية فيليبس',
        'غسالة ال جي اوتوماتيك',
        'مكيف كاريير سبليت',
    ] : [
        'Samsung Galaxy S24 Ultra',
        'iPhone 16 Pro Max',
        'PlayStation 5 Slim',
        'Anker 65W GaN Charger',
        'Samsung 65 Inch 4K TV',
        'Dell Inspiron Laptop',
        'Sony Wireless Headphones',
        'Philips Air Fryer',
        'LG Washing Machine',
        'Carrier Split AC',
    ];

    $tags = !empty($dynamicTags) ? $dynamicTags : $fallbackTags;
@endphp

<!-- SECTION 10: Popular Searches & Quick Navigation -->
<section class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 py-2 mb-4">
    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
            <span class="material-symbols-outlined text-slate-500 text-base">trending_up</span>
            <h2 class="text-sm font-semibold text-slate-900">
                {{ __('Popular Searches in Egypt') }}
            </h2>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($tags as $tag)
                <a class="px-2.5 py-1 bg-slate-50 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/60 rounded-md text-xs text-slate-700 transition-colors font-medium"
                    href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}?q={{ urlencode($tag) }}">
                    {{ $tag }}
                </a>
            @endforeach
        </div>
    </div>
</section>
