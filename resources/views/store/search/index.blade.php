@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $isBrandMode = ($mode ?? 'search') === 'brand' && !empty($brandModel);

    $formAction = $isBrandMode
        ? route($lp.'brands.show', ['slug' => $brandModel->slug])
        : route($lp.'search.index');

    $clearUrl = $isBrandMode
        ? route($lp.'brands.show', ['slug' => $brandModel->slug])
        : (!empty($query) ? route($lp.'search.index', ['q' => $query]) : route($lp.'search.index'));

    $totalCount = $pagination['total'] ?? 0;

    if ($isBrandMode) {
        $pageTitle = $brandModel->name . ' — ' . ($isAr ? 'منتجات الماركة الرسمية' : 'Official Brand Catalog');
    } elseif (!empty($query)) {
        $pageTitle = ($isAr ? 'نتائج البحث عن: ' : 'Search results for ') . '"' . $query . '"';
    } else {
        $pageTitle = $isAr ? 'تصفح جميع المنتجات' : 'Browse All Products';
    }

    $breadcrumbItems = [
        ['label' => __('Home'), 'url' => route($lp.'store.index')],
    ];
    if ($isBrandMode) {
        $breadcrumbItems[] = ['label' => $isAr ? 'الماركات' : 'Brands', 'url' => route($lp.'search.index')];
        $breadcrumbItems[] = ['label' => $brandModel->name, 'url' => ''];
    } else {
        $breadcrumbItems[] = ['label' => $isAr ? 'نتائج البحث' : 'Search Results', 'url' => ''];
    }

    $brandLogoPath = $isBrandMode ? 'images/brands/' . $brandModel->slug . '.svg' : null;
    $hasBrandLogo = $brandLogoPath && file_exists(public_path($brandLogoPath));
@endphp

@section('title', $pageTitle . ' | Shaabyati')

@section('content')
<div class="max-w-[1440px] mx-auto px-3 sm:px-6 py-space-md">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', ['items' => $breadcrumbItems])

    <!-- Search / Brand Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5 pb-4 border-b border-slate-200">
        <div class="flex items-center gap-4">
            @if ($isBrandMode && $hasBrandLogo)
                <div class="w-16 h-16 rounded-2xl bg-white border border-slate-200 p-2.5 flex items-center justify-center shrink-0 shadow-xs">
                    <img src="{{ asset($brandLogoPath) }}" alt="{{ $brandModel->name }}" class="max-w-full max-h-full object-contain">
                </div>
            @endif
            <div>
                @if ($isBrandMode)
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                        <span class="material-symbols-outlined text-xs">verified</span>
                        <span>{{ $isAr ? 'متجر الماركة الرسمي' : 'Official Brand Catalog' }}</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#091426] tracking-tight">
                        {{ $brandModel->name }}
                    </h1>
                @elseif (!empty($query))
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                        {{ $isAr ? 'نتائج البحث في المنصة' : 'Marketplace Search Results' }}
                    </span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#091426] tracking-tight">
                        {{ $isAr ? 'نتائج البحث عن' : 'Results for' }}
                        <span class="text-[#D77A0A]">"{{ $query }}"</span>
                    </h1>
                @else
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                        {{ $isAr ? 'دليل المنتجات' : 'Marketplace Catalog' }}
                    </span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#091426] tracking-tight">
                        {{ $isAr ? 'جميع المنتجات المتاحة' : 'All Marketplace Products' }}
                    </h1>
                @endif
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5 tabular-nums">
                    <strong class="text-[#091426]">{{ $totalCount }}</strong>
                    {{ $isAr ? 'منتج متاح من متاجر موثقة' : 'matching products from verified merchants' }}
                    @if (!empty($facets['inferred_category']))
                        <span class="text-slate-400 mx-1">•</span>
                        <span class="text-[#091426] font-semibold">
                            {{ $isAr ? $facets['inferred_category']['name_ar'] : $facets['inferred_category']['name_en'] }}
                        </span>
                    @endif
                </p>
            </div>
        </div>

        @if ($isBrandMode)
            <form method="GET" action="{{ $formAction }}" class="flex items-stretch rounded-xl overflow-hidden bg-white border border-slate-200 shadow-xs max-w-xs w-full">
                <input type="text"
                       name="q"
                       value="{{ $query }}"
                       placeholder="{{ $isAr ? "ابحث داخل منتجات {$brandModel->name}..." : "Search within {$brandModel->name}..." }}"
                       class="w-full px-3.5 py-2 text-xs text-[#091426] bg-transparent focus:outline-none">
                <button type="submit" class="px-3.5 bg-[#091426] hover:bg-[#182a45] text-white flex items-center justify-center cursor-pointer transition-colors">
                    <span class="material-symbols-outlined text-base">search</span>
                </button>
            </form>
        @endif
    </div>

    <!-- Brand Discovery Strip (surfaces full brand catalogs when searching) -->
    @if (!$isBrandMode && isset($matchedBrands) && $matchedBrands->isNotEmpty())
        <div class="mb-5 p-3.5 rounded-xl bg-white border border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs font-semibold text-[#091426]">
                <span class="material-symbols-outlined text-[#FEA619] text-lg">verified</span>
                <span>{{ $isAr ? 'استكشف جميع منتجات الماركة:' : 'Browse full official brand catalog:' }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($matchedBrands as $mBrand)
                    <a href="{{ route($lp.'brands.show', ['slug' => $mBrand->slug]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#091426] hover:bg-[#FEA619] text-white hover:text-[#091426] text-xs font-bold transition-colors">
                        <span>{{ $mBrand->name }}</span>
                        @if ($mBrand->products_count > 0)
                            <span class="opacity-75 text-[10px]">({{ $mBrand->products_count }})</span>
                        @endif
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Main Two-Column Layout (Category-Aware Filter Sidebar + Product Grid) -->
    <div class="flex items-start gap-space-lg">
        <!-- Desktop Filters Sidebar -->
        <div class="hidden lg:block w-72 shrink-0 sticky top-28 max-h-[calc(100vh-8rem)] overflow-y-auto overscroll-contain pe-1">
            @include('store.components.filters', [
                'category' => null,
                'subcategory' => null,
                'facets' => $facets,
                'activeFilters' => $activeFilters,
                'formAction' => $formAction,
                'clearUrl' => $clearUrl,
                'hideBrands' => $isBrandMode,
            ])
        </div>

        <!-- Product Listing & Controls -->
        <div class="flex-1 min-w-0 relative min-h-[320px]">
            <x-shaabyati-loader variant="table" id="products-catalog-loader" :hidden="true" />

            <!-- Shopping Toolbar (Sort, View Mode, Results Count, Active Filter Chips) -->
            @include('store.components.toolbar', [
                'pagination' => $pagination,
                'activeFilters' => $activeFilters,
                'currentSort' => $currentSort,
                'viewMode' => $viewMode,
                'clearUrl' => $clearUrl,
                'showRelevance' => !$isBrandMode && !empty($query),
            ])

            <!-- Product Grid / List -->
            @if (!empty($products) && count($products) > 0)
                <div id="products-container" class="product-grid-container grid {{ $viewMode === 'list' ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4' }} gap-space-md">
                    @foreach ($products as $product)
                        @include('store.components.product-card', [
                            'product' => $product,
                            'viewMode' => $viewMode
                        ])
                    @endforeach
                </div>

                <!-- Pagination -->
                @include('store.components.pagination', ['pagination' => $pagination])
            @else
                <!-- Empty State with Helpful Alternatives -->
                <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center my-4 shadow-xs">
                    <div class="w-16 h-16 rounded-full bg-slate-100 mx-auto flex items-center justify-center text-slate-400 mb-4">
                        <span class="material-symbols-outlined text-3xl">search_off</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#091426]">
                        {{ $isAr ? 'لم يتم العثور على منتجات مطابقة' : 'No matching products found' }}
                    </h2>
                    <p class="text-sm text-slate-500 max-w-md mx-auto mt-1.5">
                        {{ $isAr ? 'جرب تعديل كلمات البحث أو مسح بعض الفلاتر المحددة لعرض المزيد من المنتجات.' : 'Try adjusting your search keywords, clearing active filters, or exploring popular categories and brands below.' }}
                    </p>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                        <a href="{{ $clearUrl }}"
                           class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#091426] hover:bg-[#182a45] text-white text-xs font-bold transition-colors">
                            <span class="material-symbols-outlined text-base">refresh</span>
                            <span>{{ __('Reset All Filters') }}</span>
                        </a>
                        <a href="{{ route($lp.'store.index') }}"
                           class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#FEA619] hover:bg-[#f59c0c] text-[#091426] text-xs font-bold transition-colors">
                            <span>{{ $isAr ? 'العودة للرئيسية' : 'Back to Homepage' }}</span>
                        </a>
                    </div>

                    @if (isset($suggestedCategories) && $suggestedCategories->isNotEmpty())
                        <div class="mt-8 pt-6 border-t border-slate-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">
                                {{ $isAr ? 'تصفح الأقسام الشائعة' : 'Popular Categories' }}
                            </p>
                            <div class="flex flex-wrap justify-center gap-2">
                                @foreach ($suggestedCategories as $sCat)
                                    <a href="{{ route($lp.'categories.show', ['category' => $sCat->slug]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-[#091426] text-[#091426] hover:text-white border border-slate-200 text-xs font-semibold transition-colors">
                                        {{ $isAr ? ($sCat->name_ar ?: $sCat->name_en) : ($sCat->name_en ?: $sCat->name_ar) }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (isset($suggestedBrands) && $suggestedBrands->isNotEmpty())
                        <div class="mt-5">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">
                                {{ $isAr ? 'الماركات الرسمية' : 'Official Brands' }}
                            </p>
                            <div class="flex flex-wrap justify-center gap-2">
                                @foreach ($suggestedBrands as $sBrand)
                                    <a href="{{ route($lp.'brands.show', ['slug' => $sBrand->slug]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-slate-50 hover:bg-[#FEA619] text-[#091426] border border-slate-200 text-xs font-semibold transition-colors">
                                        {{ $sBrand->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Mobile Filters Drawer & Backdrop -->
<div id="mobile-filters-backdrop" class="fixed inset-0 bg-primary/60 backdrop-blur-sm z-50 hidden transition-opacity lg:hidden"></div>
<div id="mobile-filters-drawer" class="fixed inset-y-0 left-0 rtl:left-auto rtl:right-0 max-w-xs w-full bg-surface z-50 p-space-md overflow-y-auto shadow-2xl hidden transition-transform lg:hidden">
    <div class="flex items-center justify-between pb-space-sm border-b border-surface-container mb-space-md">
        <h3 class="font-headline-md text-headline-md text-on-surface font-bold flex items-center gap-1.5">
            <span class="material-symbols-outlined text-primary">tune</span>
            <span>{{ __('Filter Products') }}</span>
        </h3>
        <button type="button" id="close-filters-btn" class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high flex items-center justify-center text-on-surface">
            <span class="material-symbols-outlined text-xl">close</span>
        </button>
    </div>

    @include('store.components.filters', [
        'category' => null,
        'subcategory' => null,
        'facets' => $facets,
        'activeFilters' => $activeFilters,
        'formAction' => $formAction,
        'clearUrl' => $clearUrl,
        'hideBrands' => $isBrandMode,
    ])
</div>
@endsection
