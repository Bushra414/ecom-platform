@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $storeName = $isAr ? $store->name_ar : ($store->name_en ?? $store->name_ar);
    $districtName = $isAr ? ($store->market?->name_ar ?? 'شارع عبد العزيز') : ($store->market?->name_en ?? $store->market?->name_ar ?? 'Commercial District');
    $currentSort = $activeFilters['sort'] ?? 'featured';
    $baseUrl = route($lp.'shops.show', ['slug' => $store->slug]);

    $hasActiveFilters = !empty($activeFilters['q'])
        || !empty($activeFilters['category'])
        || !empty($activeFilters['brand'])
        || !empty($activeFilters['condition'])
        || !empty($activeFilters['in_stock'])
        || ($activeFilters['min_price'] !== null && $activeFilters['min_price'] !== '')
        || ($activeFilters['max_price'] !== null && $activeFilters['max_price'] !== '');

    $filterUrl = function (array $overrides = []) use ($baseUrl, $activeFilters): string {
        $params = array_merge([
            'q' => $activeFilters['q'] ?? null,
            'category' => $activeFilters['category'] ?? null,
            'brand' => $activeFilters['brand'] ?? null,
            'condition' => $activeFilters['condition'] ?? null,
            'in_stock' => !empty($activeFilters['in_stock']) ? '1' : null,
            'min_price' => $activeFilters['min_price'] ?? null,
            'max_price' => $activeFilters['max_price'] ?? null,
            'sort' => ($activeFilters['sort'] ?? 'featured') !== 'featured' ? $activeFilters['sort'] : null,
        ], $overrides);

        $filtered = array_filter($params, fn ($v): bool => $v !== null && $v !== '');
        return $filtered ? $baseUrl . '?' . http_build_query($filtered) : $baseUrl;
    };

    $selectedCategoryObj = $storeCategories->firstWhere('slug', $activeFilters['category'] ?? null);
    $selectedBrandObj = $storeBrands->firstWhere('slug', $activeFilters['brand'] ?? null);
    $conditionLabels = [
        'new' => $isAr ? 'جديد' : 'New',
        'used' => $isAr ? 'مستعمل' : 'Used',
        'refurbished' => $isAr ? 'مجدد' : 'Refurbished',
    ];
    $totalCount = $totalStoreListings ?? $listings->total();
@endphp

@section('title', $storeName . ' — ' . ($isAr ? 'متجر | شعبياتي' : 'Shaabyati'))

@section('content')
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $isAr ? 'دليل المحلات' : 'Shop directory', 'url' => route($lp.'shops.index')],
            ['label' => $storeName, 'url' => '']
        ]
    ])

    <!-- Store Header (quiet surface, navy ink, amber accent) -->
    <header class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="h-1 bg-[#E89725]"></div>
        <div class="p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-start gap-4 min-w-0">
                @php
                    $storeLogoUrl = $store->logo_key
                        ? \App\Services\ProductImageResolver::resolveVariant($store->logo_key, 'thumbnail')
                        : null;
                @endphp
                <div class="w-14 h-14 rounded-xl bg-[#0E1B2E] text-[#E89725] text-lg font-semibold flex items-center justify-center shrink-0 overflow-hidden border border-slate-200">
                    @if($storeLogoUrl)
                        <img src="{{ $storeLogoUrl }}" alt="{{ $storeName }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(mb_substr($storeName, 0, 2)) }}
                    @endif
                </div>

                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                        @if($store->status === \App\Modules\Stores\Enums\StoreStatus::Inactive)
                            <span class="inline-flex items-center gap-1.5 text-amber-700 font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <span>{{ $isAr ? 'متوقف مؤقتاً' : 'Temporarily closed' }}</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-emerald-700 font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>{{ $isAr ? 'متجر موثق' : 'Verified store' }}</span>
                            </span>
                        @endif

                        @if($store->market)
                            <span class="text-slate-300">·</span>
                            <a href="{{ route($lp.'districts.show', ['slug' => $store->market->slug]) }}"
                               class="text-slate-600 hover:text-[#0E1B2E] underline-offset-2 hover:underline transition-colors font-medium">
                                {{ $districtName }}
                            </a>
                        @endif
                    </div>

                    <h1 class="text-xl sm:text-2xl font-semibold text-[#0E1B2E] tracking-tight">
                        {{ $storeName }}
                    </h1>

                    @php
                        $rawAddress = $store->location?->address_text;
                        $addressHasArabic = $rawAddress && preg_match('/\p{Arabic}/u', $rawAddress) === 1;
                        $governorateLabel = $isAr
                            ? ($store->governorate?->name_ar ?? 'القاهرة')
                            : ($store->governorate?->name_en ?? 'Cairo');
                        $displayAddress = (! $isAr && $addressHasArabic)
                            ? ($districtName . ', ' . $governorateLabel)
                            : ($rawAddress ?? ($districtName . ($isAr ? '، ' : ', ') . $governorateLabel));
                        $descriptionHasArabic = $store->description && preg_match('/\p{Arabic}/u', $store->description) === 1;
                        $showDescription = $store->description && ($isAr || ! $descriptionHasArabic);
                    @endphp
                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-slate-400 shrink-0">location_on</span>
                        <span dir="auto" class="truncate">{{ $displayAddress }}</span>
                    </p>

                    @if($showDescription)
                        <p dir="auto" class="text-xs text-slate-600 max-w-2xl leading-relaxed pt-1 line-clamp-2">
                            {{ $store->description }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($store->location?->latitude && $store->location?->longitude)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $store->location->latitude }},{{ $store->location->longitude }}"
                       target="_blank" rel="noopener noreferrer"
                       class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 inline-flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px] text-slate-500">map</span>
                        <span>{{ $isAr ? 'الخريطة' : 'Directions' }}</span>
                    </a>
                @endif

                <a href="{{ route($lp.'shops.index') }}"
                   class="h-9 px-3 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium text-slate-700 inline-flex items-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-slate-500">storefront</span>
                    <span>{{ $isAr ? 'كل المحلات' : 'All shops' }}</span>
                </a>

                <a href="{{ route($lp.'shopping_mode.reset') }}"
                   class="h-9 px-3 rounded-lg text-xs font-medium text-slate-500 hover:text-[#0E1B2E] hover:bg-slate-100 inline-flex items-center gap-1.5 transition-colors">
                    <span>{{ $isAr ? 'الخروج من المتجر' : 'Exit store' }}</span>
                </a>
            </div>
        </div>
    </header>

    @if($store->status === \App\Modules\Stores\Enums\StoreStatus::Inactive)
        <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[18px] text-amber-600 shrink-0">info</span>
            <span>{{ $isAr ? 'هذا المتجر متوقف مؤقتاً عن استقبال الطلبات الجديدة' : 'This store is paused and not accepting new orders right now' }}</span>
        </div>
    @endif

    <!-- Catalog Layout: Taxonomy Rail + Product Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Taxonomy & Filter Rail -->
        <aside class="lg:col-span-3 space-y-4">
            <details open class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
                <summary class="px-4 py-3 border-b border-slate-100 flex items-center justify-between cursor-pointer list-none lg:cursor-default">
                    <span class="text-sm font-semibold text-[#0E1B2E] flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px] text-slate-500">tune</span>
                        <span>{{ $isAr ? 'التصنيفات والفلاتر' : 'Filters' }}</span>
                    </span>
                    @if($hasActiveFilters)
                        <a href="{{ $baseUrl }}" class="text-xs font-medium text-[#b45309] hover:underline">
                            {{ $isAr ? 'مسح الكل' : 'Clear all' }}
                        </a>
                    @endif
                </summary>

                <div class="p-4 space-y-6 text-xs">
                    <!-- Categories Taxonomy -->
                    @if($storeCategories->isNotEmpty())
                        <div class="space-y-2">
                            <h2 class="text-xs font-semibold text-[#0E1B2E]">{{ $isAr ? 'الأقسام' : 'Categories' }}</h2>
                            <ul class="space-y-0.5">
                                <li>
                                    <a href="{{ $filterUrl(['category' => null]) }}"
                                       class="h-8 px-2.5 rounded-lg flex items-center justify-between gap-2 transition-colors {{ empty($activeFilters['category']) ? 'bg-slate-100 text-[#0E1B2E] font-medium' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0E1B2E]' }}">
                                        <span class="truncate">{{ $isAr ? 'الكل' : 'All items' }}</span>
                                        <span class="font-mono text-[11px] text-slate-400 tabular-nums">{{ $totalCount }}</span>
                                    </a>
                                </li>
                                @foreach($storeCategories as $cat)
                                    @php
                                        $catLabel = $isAr ? $cat->name_ar : ($cat->name_en ?? $cat->name);
                                        $isActiveCat = ($activeFilters['category'] ?? null) === $cat->slug;
                                    @endphp
                                    <li>
                                        <a href="{{ $filterUrl(['category' => $cat->slug]) }}"
                                           class="h-8 px-2.5 rounded-lg flex items-center justify-between gap-2 transition-colors {{ $isActiveCat ? 'bg-amber-50 text-[#0E1B2E] font-medium border-s-2 border-[#E89725]' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0E1B2E]' }}">
                                            <span class="truncate">{{ $catLabel }}</span>
                                            <span class="font-mono text-[11px] {{ $isActiveCat ? 'text-[#b45309]' : 'text-slate-400' }} tabular-nums">{{ $cat->active_count }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Brands Taxonomy -->
                    @if($storeBrands->isNotEmpty())
                        <div class="space-y-2 pt-4 border-t border-slate-100">
                            <h2 class="text-xs font-semibold text-[#0E1B2E]">{{ $isAr ? 'العلامات التجارية' : 'Brands' }}</h2>
                            <ul class="space-y-0.5 max-h-56 overflow-y-auto pe-1">
                                <li>
                                    <a href="{{ $filterUrl(['brand' => null]) }}"
                                       class="h-8 px-2.5 rounded-lg flex items-center justify-between gap-2 transition-colors {{ empty($activeFilters['brand']) ? 'bg-slate-100 text-[#0E1B2E] font-medium' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0E1B2E]' }}">
                                        <span class="truncate">{{ $isAr ? 'كل الماركات' : 'All brands' }}</span>
                                        <span class="font-mono text-[11px] text-slate-400 tabular-nums">{{ $totalCount }}</span>
                                    </a>
                                </li>
                                @foreach($storeBrands as $brand)
                                    @php $isActiveBrand = ($activeFilters['brand'] ?? null) === $brand->slug; @endphp
                                    <li>
                                        <a href="{{ $filterUrl(['brand' => $brand->slug]) }}"
                                           class="h-8 px-2.5 rounded-lg flex items-center justify-between gap-2 transition-colors {{ $isActiveBrand ? 'bg-amber-50 text-[#0E1B2E] font-medium border-s-2 border-[#E89725]' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0E1B2E]' }}">
                                            <span class="truncate">{{ $brand->name }}</span>
                                            <span class="font-mono text-[11px] {{ $isActiveBrand ? 'text-[#b45309]' : 'text-slate-400' }} tabular-nums">{{ $brand->active_count }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Price Range Filter -->
                    <form method="GET" action="{{ $baseUrl }}" class="space-y-2.5 pt-4 border-t border-slate-100">
                        @if(!empty($activeFilters['q'])) <input type="hidden" name="q" value="{{ $activeFilters['q'] }}"> @endif
                        @if(!empty($activeFilters['category'])) <input type="hidden" name="category" value="{{ $activeFilters['category'] }}"> @endif
                        @if(!empty($activeFilters['brand'])) <input type="hidden" name="brand" value="{{ $activeFilters['brand'] }}"> @endif
                        @if(!empty($activeFilters['condition'])) <input type="hidden" name="condition" value="{{ $activeFilters['condition'] }}"> @endif
                        @if(!empty($activeFilters['in_stock'])) <input type="hidden" name="in_stock" value="1"> @endif
                        @if($currentSort !== 'featured') <input type="hidden" name="sort" value="{{ $currentSort }}"> @endif

                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-semibold text-[#0E1B2E]">{{ $isAr ? 'السعر (ج.م)' : 'Price (EGP)' }}</h2>
                            @if(($storePriceRange['max'] ?? 0) > 0)
                                <span class="text-[11px] font-mono text-slate-400 tabular-nums">
                                    {{ number_format($storePriceRange['min'], 0) }}–{{ number_format($storePriceRange['max'], 0) }}
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" min="0" step="1"
                                   value="{{ $activeFilters['min_price'] }}"
                                   placeholder="{{ $isAr ? 'من' : 'Min' }}"
                                   class="h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs text-[#0E1B2E] font-mono tabular-nums focus:outline-none focus:border-[#E89725] focus:bg-white transition-colors">
                            <input type="number" name="max_price" min="0" step="1"
                                   value="{{ $activeFilters['max_price'] }}"
                                   placeholder="{{ $isAr ? 'إلى' : 'Max' }}"
                                   class="h-9 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs text-[#0E1B2E] font-mono tabular-nums focus:outline-none focus:border-[#E89725] focus:bg-white transition-colors">
                        </div>

                        <button type="submit" class="w-full h-8 rounded-lg bg-[#0E1B2E] hover:bg-[#1a2e4c] text-white text-xs font-medium transition-colors cursor-pointer">
                            {{ $isAr ? 'تطبيق' : 'Apply price' }}
                        </button>
                    </form>

                    <!-- Availability -->
                    <div class="space-y-2 pt-4 border-t border-slate-100">
                        <h2 class="text-xs font-semibold text-[#0E1B2E]">{{ $isAr ? 'التوفر' : 'Availability' }}</h2>
                        <a href="{{ $filterUrl(['in_stock' => !empty($activeFilters['in_stock']) ? null : '1']) }}"
                           class="h-8 px-2.5 rounded-lg flex items-center justify-between gap-2 transition-colors {{ !empty($activeFilters['in_stock']) ? 'bg-amber-50 text-[#0E1B2E] font-medium' : 'text-slate-600 hover:bg-slate-50' }}">
                            <span>{{ $isAr ? 'متوفر بالمخزون فقط' : 'In stock only' }}</span>
                            <span class="w-4 h-4 rounded border flex items-center justify-center {{ !empty($activeFilters['in_stock']) ? 'bg-[#E89725] border-[#E89725] text-[#0E1B2E]' : 'border-slate-300 bg-white' }}">
                                @if(!empty($activeFilters['in_stock']))
                                    <span class="material-symbols-outlined text-[13px]">check</span>
                                @endif
                            </span>
                        </a>
                    </div>

                    <!-- Condition (only shown when store has multiple conditions) -->
                    @if($storeConditions->count() > 1)
                        <div class="space-y-2 pt-4 border-t border-slate-100">
                            <h2 class="text-xs font-semibold text-[#0E1B2E]">{{ $isAr ? 'الحالة' : 'Condition' }}</h2>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($storeConditions as $condKey => $condCount)
                                    @php $isActiveCond = ($activeFilters['condition'] ?? null) === $condKey; @endphp
                                    <a href="{{ $filterUrl(['condition' => $isActiveCond ? null : $condKey]) }}"
                                       class="h-7 px-2.5 rounded-lg border text-[11px] font-medium inline-flex items-center gap-1 transition-colors {{ $isActiveCond ? 'bg-[#0E1B2E] text-white border-[#0E1B2E]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
                                        <span>{{ $conditionLabels[$condKey] ?? ucfirst($condKey) }}</span>
                                        <span class="font-mono opacity-70 tabular-nums">{{ $condCount }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </details>
        </aside>

        <!-- Right Main Catalog -->
        <section class="lg:col-span-9 space-y-4">
            <!-- Toolbar: Search, Count & Sort -->
            <div class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <form method="GET" action="{{ $baseUrl }}" class="flex-1 flex items-center gap-2">
                    @if(!empty($activeFilters['category'])) <input type="hidden" name="category" value="{{ $activeFilters['category'] }}"> @endif
                    @if(!empty($activeFilters['brand'])) <input type="hidden" name="brand" value="{{ $activeFilters['brand'] }}"> @endif
                    @if(!empty($activeFilters['condition'])) <input type="hidden" name="condition" value="{{ $activeFilters['condition'] }}"> @endif
                    @if(!empty($activeFilters['in_stock'])) <input type="hidden" name="in_stock" value="1"> @endif
                    @if($activeFilters['min_price'] !== null && $activeFilters['min_price'] !== '') <input type="hidden" name="min_price" value="{{ $activeFilters['min_price'] }}"> @endif
                    @if($activeFilters['max_price'] !== null && $activeFilters['max_price'] !== '') <input type="hidden" name="max_price" value="{{ $activeFilters['max_price'] }}"> @endif
                    @if($currentSort !== 'featured') <input type="hidden" name="sort" value="{{ $currentSort }}"> @endif

                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 start-0 ps-3 flex items-center text-slate-400 pointer-events-none">
                            <span class="material-symbols-outlined text-[18px]">search</span>
                        </span>
                        <input type="text" name="q" value="{{ $activeFilters['q'] }}"
                               placeholder="{{ $isAr ? 'ابحث داخل المتجر' : 'Search this store' }}"
                               class="w-full h-9 ps-9 pe-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-[#0E1B2E] placeholder-slate-400 focus:outline-none focus:border-[#E89725] focus:bg-white transition-colors">
                    </div>

                    <button type="submit" class="h-9 px-4 rounded-lg bg-[#0E1B2E] hover:bg-[#1a2e4c] text-white text-xs font-medium transition-colors cursor-pointer shrink-0">
                        {{ $isAr ? 'بحث' : 'Search' }}
                    </button>
                </form>

                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                    <span class="text-xs text-slate-500 font-mono tabular-nums whitespace-nowrap">
                        {{ $listings->total() }} {{ $isAr ? 'منتج' : ($listings->total() === 1 ? 'item' : 'items') }}
                    </span>

                    <form method="GET" action="{{ $baseUrl }}" class="flex items-center gap-2">
                        @if(!empty($activeFilters['q'])) <input type="hidden" name="q" value="{{ $activeFilters['q'] }}"> @endif
                        @if(!empty($activeFilters['category'])) <input type="hidden" name="category" value="{{ $activeFilters['category'] }}"> @endif
                        @if(!empty($activeFilters['brand'])) <input type="hidden" name="brand" value="{{ $activeFilters['brand'] }}"> @endif
                        @if(!empty($activeFilters['condition'])) <input type="hidden" name="condition" value="{{ $activeFilters['condition'] }}"> @endif
                        @if(!empty($activeFilters['in_stock'])) <input type="hidden" name="in_stock" value="1"> @endif
                        @if($activeFilters['min_price'] !== null && $activeFilters['min_price'] !== '') <input type="hidden" name="min_price" value="{{ $activeFilters['min_price'] }}"> @endif
                        @if($activeFilters['max_price'] !== null && $activeFilters['max_price'] !== '') <input type="hidden" name="max_price" value="{{ $activeFilters['max_price'] }}"> @endif

                        <label for="store-sort" class="sr-only">{{ $isAr ? 'الترتيب' : 'Sort' }}</label>
                        <select id="store-sort" name="sort" onchange="this.form.submit()"
                                class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-[#0E1B2E] focus:outline-none focus:border-[#E89725] transition-colors cursor-pointer">
                            <option value="featured" {{ $currentSort === 'featured' ? 'selected' : '' }}>{{ $isAr ? 'الأكثر توفراً' : 'Featured' }}</option>
                            <option value="price_asc" {{ $currentSort === 'price_asc' ? 'selected' : '' }}>{{ $isAr ? 'الأقل سعراً' : 'Price: low to high' }}</option>
                            <option value="price_desc" {{ $currentSort === 'price_desc' ? 'selected' : '' }}>{{ $isAr ? 'الأعلى سعراً' : 'Price: high to low' }}</option>
                            <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>{{ $isAr ? 'الأحدث' : 'Newest' }}</option>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Active Filter Chips -->
            @if($hasActiveFilters)
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    @if(!empty($activeFilters['q']))
                        <a href="{{ $filterUrl(['q' => null]) }}" class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors">
                            <span>“{{ $activeFilters['q'] }}”</span>
                            <span class="material-symbols-outlined text-[14px] text-slate-400">close</span>
                        </a>
                    @endif
                    @if($selectedCategoryObj)
                        <a href="{{ $filterUrl(['category' => null]) }}" class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors">
                            <span>{{ $isAr ? $selectedCategoryObj->name_ar : ($selectedCategoryObj->name_en ?? $selectedCategoryObj->name) }}</span>
                            <span class="material-symbols-outlined text-[14px] text-slate-400">close</span>
                        </a>
                    @endif
                    @if($selectedBrandObj)
                        <a href="{{ $filterUrl(['brand' => null]) }}" class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors">
                            <span>{{ $selectedBrandObj->name }}</span>
                            <span class="material-symbols-outlined text-[14px] text-slate-400">close</span>
                        </a>
                    @endif
                    @if(!empty($activeFilters['condition']))
                        <a href="{{ $filterUrl(['condition' => null]) }}" class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors">
                            <span>{{ $conditionLabels[$activeFilters['condition']] ?? ucfirst($activeFilters['condition']) }}</span>
                            <span class="material-symbols-outlined text-[14px] text-slate-400">close</span>
                        </a>
                    @endif
                    @if(!empty($activeFilters['in_stock']))
                        <a href="{{ $filterUrl(['in_stock' => null]) }}" class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors">
                            <span>{{ $isAr ? 'متوفر فقط' : 'In stock' }}</span>
                            <span class="material-symbols-outlined text-[14px] text-slate-400">close</span>
                        </a>
                    @endif
                    @if(($activeFilters['min_price'] !== null && $activeFilters['min_price'] !== '') || ($activeFilters['max_price'] !== null && $activeFilters['max_price'] !== ''))
                        <a href="{{ $filterUrl(['min_price' => null, 'max_price' => null]) }}" class="h-7 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-slate-300 inline-flex items-center gap-1.5 font-mono tabular-nums transition-colors">
                            <span>{{ $activeFilters['min_price'] !== null && $activeFilters['min_price'] !== '' ? number_format((float) $activeFilters['min_price'], 0) : '0' }}–{{ $activeFilters['max_price'] !== null && $activeFilters['max_price'] !== '' ? number_format((float) $activeFilters['max_price'], 0) : '∞' }} EGP</span>
                            <span class="material-symbols-outlined text-[14px] text-slate-400">close</span>
                        </a>
                    @endif
                    <a href="{{ $baseUrl }}" class="text-xs font-medium text-slate-500 hover:text-[#0E1B2E] px-1">
                        {{ $isAr ? 'مسح الكل' : 'Clear all' }}
                    </a>
                </div>
            @endif

            <!-- Product Grid -->
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                @forelse($listings as $listing)
                    @php
                        $prod = $listing->variant?->product;
                        $pTitle = $isAr ? ($prod?->name_ar ?? 'منتج') : ($prod?->name_en ?? $prod?->name_ar ?? 'Product');
                        $bName = $prod?->brand?->name;
                        $isWished = in_array($prod?->id, $wishlistedProductIds ?? [], true);
                        $firstMedia = $listing->media?->first();
                        $imageUrl = $firstMedia
                            ? \App\Services\ProductImageResolver::resolveVariant($firstMedia->object_key, 'card', $firstMedia->variants)
                            : $prod?->primary_image_url;
                        $productUrl = $prod ? route($lp.'products.show', ['slug' => $prod->url_slug, 'store' => $store->slug]) : null;
                        $inStock = (int) $listing->stock_quantity > 0;
                    @endphp
                    <article class="bg-white border border-slate-200 hover:border-slate-300 rounded-xl p-3.5 flex flex-col justify-between transition-colors">
                        <div class="space-y-3">
                            <!-- Media Frame -->
                            @if($productUrl)
                                <a href="{{ $productUrl }}" class="block aspect-[4/3] rounded-lg bg-slate-50 overflow-hidden">
                            @else
                                <div class="aspect-[4/3] rounded-lg bg-slate-50 overflow-hidden">
                            @endif
                                @if($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="{{ $pTitle }}" loading="lazy" class="w-full h-full object-contain p-2">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-xl font-semibold text-slate-300">
                                        {{ strtoupper(mb_substr($bName ?: $pTitle, 0, 2)) }}
                                    </div>
                                @endif
                            @if($productUrl)
                                </a>
                            @else
                                </div>
                            @endif

                            <!-- Meta & Title -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="text-slate-500 truncate">{{ $bName ?: ($prod?->primaryCategory?->name ?? '') }}</span>
                                    @if($inStock)
                                        <span class="inline-flex items-center gap-1 text-emerald-700 shrink-0 tabular-nums">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>{{ $listing->stock_quantity }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 shrink-0">{{ $isAr ? 'نفذ' : 'Out' }}</span>
                                    @endif
                                </div>

                                <h3 class="text-xs sm:text-sm font-medium text-[#0E1B2E] leading-snug line-clamp-2 min-h-[2.5rem]">
                                    @if($productUrl)
                                        <a href="{{ $productUrl }}" class="hover:text-[#b45309] transition-colors">
                                            {{ $pTitle }}
                                        </a>
                                    @else
                                        {{ $pTitle }}
                                    @endif
                                </h3>
                            </div>
                        </div>

                        <!-- Price & Actions -->
                        <div class="mt-3 pt-3 border-t border-slate-100 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm sm:text-base font-semibold text-[#0E1B2E] font-mono tabular-nums">
                                    {{ number_format((float) $listing->price, 2) }} <span class="text-[11px] font-sans font-normal text-slate-500">{{ $listing->currency }}</span>
                                </p>

                                @if($prod)
                                    <form method="POST" action="{{ route($lp.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lp.'login') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $prod->public_id }}">
                                        <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                                        <button type="submit" aria-pressed="{{ $isWished ? 'true' : 'false' }}"
                                                class="w-8 h-8 rounded-lg border border-slate-200 hover:border-slate-300 flex items-center justify-center {{ $isWished ? 'text-rose-500' : 'text-slate-400 hover:text-rose-500' }} transition-colors cursor-pointer"
                                                title="{{ $isAr ? 'حفظ في المفضلة' : 'Save to wishlist' }}">
                                            <span class="material-symbols-outlined text-[16px]" style="{{ $isWished ? "font-variation-settings: 'FILL' 1;" : '' }}">favorite</span>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <form method="POST" action="{{ route($lp.'cart.items.store') }}" data-ajax-cart-form>
                                @csrf
                                <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" @disabled(!$inStock)
                                        class="w-full h-9 rounded-lg text-xs font-semibold bg-[#E89725] hover:bg-[#d88919] disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed text-[#0E1B2E] inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer active:scale-[0.99]">
                                    <span class="material-symbols-outlined text-[16px]">add_shopping_cart</span>
                                    <span>{{ $isAr ? 'أضف للسلة' : 'Add to cart' }}</span>
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full py-12 px-6 text-center rounded-2xl bg-white border border-slate-200 space-y-2.5">
                        <span class="material-symbols-outlined text-3xl text-slate-300">inventory_2</span>
                        <h3 class="text-sm font-semibold text-[#0E1B2E]">{{ $isAr ? 'لا توجد منتجات تطابق الفلاتر الحالية' : 'No items match your filters' }}</h3>
                        <a href="{{ $baseUrl }}" class="inline-flex items-center text-xs font-medium text-[#b45309] hover:underline">
                            {{ $isAr ? 'عرض كل منتجات المتجر' : 'Reset all filters' }}
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            <div class="pt-2">
                {{ $listings->links() }}
            </div>
        </section>
    </div>
</div>
@endsection
