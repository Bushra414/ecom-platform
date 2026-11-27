@extends('store.layout.app')

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
    $catName = $isAr ? $category['name_ar'] : $category['name'];
    $subName = $isAr ? $subcategory['name_ar'] : $subcategory['name'];
@endphp

@section('title', $subName . ' — ' . $catName . ' | Shaabyati Egypt')

@section('content')
<div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-md">
    @php
        $breadcrumbItems = [
            ['label' => __('Home'), 'url' => route($lp.'store.index')],
        ];
        if (!empty($breadcrumbs) && count($breadcrumbs) > 0) {
            $lastIndex = count($breadcrumbs) - 1;
            foreach ($breadcrumbs as $i => $crumb) {
                $crumbName = $isAr ? ($crumb['name_ar'] ?: $crumb['name_en']) : ($crumb['name_en'] ?: $crumb['name_ar']);
                $isLast = ($i === $lastIndex);
                $url = '';
                if (!$isLast) {
                    $url = ($i === 0)
                        ? route($lp.'categories.show', ['category' => $crumb['slug']])
                        : route($lp.'categories.subcategory', ['category' => $breadcrumbs[0]['slug'], 'subcategory' => $crumb['slug']]);
                }
                $breadcrumbItems[] = ['label' => $crumbName, 'url' => $url];
            }
        } else {
            $breadcrumbItems[] = ['label' => $catName, 'url' => route($lp.'categories.show', ['category' => $category['slug']])];
            $breadcrumbItems[] = ['label' => $subName, 'url' => ''];
        }
    @endphp

    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => $breadcrumbItems
    ])

    <!-- Page Title & Quick Summary Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-sm mb-space-md pb-space-sm border-b border-surface-container">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">
                {{ $subName }}
            </h1>
            <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                {{ __('Official Egypt Retail & Verified Merchant Offers with Fast Cairo & Nationwide Delivery') }}
            </p>
        </div>
        <div class="flex items-center gap-space-xs text-xs font-semibold text-secondary-container bg-primary px-3 py-1.5 rounded-lg shrink-0">
            <span class="material-symbols-outlined text-sm">verified_user</span>
            <span class="text-on-primary">{{ __('100% Genuine Authorized Products') }}</span>
        </div>
    </div>

    <!-- Main Two-Column Layout (Faceted Sidebar + Product Listing) -->
    <div class="flex items-start gap-space-lg">
        <!-- Desktop Filters Sidebar (Left Column, 280px) -->
        <div class="hidden lg:block w-72 shrink-0 sticky top-28 max-h-[calc(100vh-8rem)] overflow-y-auto overscroll-contain pe-1">
            @include('store.components.filters', [
                'category' => $category,
                'subcategory' => $subcategory,
                'facets' => $facets,
                'activeFilters' => $activeFilters
            ])
        </div>

        <!-- Product Listing & Controls (Right Column, Flexible) -->
        <div class="flex-1 min-w-0 relative min-h-[300px]">
            <x-shaabyati-loader variant="table" id="products-catalog-loader" :hidden="true" />

            <!-- Shopping Toolbar (Sort, View Mode, Results Count, Active Tags) -->
            @include('store.components.toolbar', [
                'pagination' => $pagination,
                'activeFilters' => $activeFilters,
                'currentSort' => $currentSort,
                'viewMode' => $viewMode
            ])

            <!-- Product Grid / List Container -->
            @if (!empty($products) && count($products) > 0)
                <div id="products-container" class="product-grid-container grid {{ $viewMode === 'list' ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4' }} gap-space-md">
                    @foreach ($products as $product)
                        @include('store.components.product-card', [
                            'product' => $product,
                            'viewMode' => $viewMode
                        ])
                    @endforeach
                </div>

                <!-- Pagination Component -->
                @include('store.components.pagination', ['pagination' => $pagination])
            @else
                <!-- Empty State (No matching filters) -->
                <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 p-space-xl text-center my-space-lg shadow-sm">
                    <div class="w-16 h-16 rounded-full bg-surface-container mx-auto flex items-center justify-center text-outline mb-space-md">
                        <span class="material-symbols-outlined text-3xl">filter_alt_off</span>
                    </div>
                    <h2 class="font-headline-md text-headline-md text-on-surface font-bold">
                        {{ __('No products match your selected filters') }}
                    </h2>
                    <p class="font-body-md text-body-md text-on-surface-variant max-w-md mx-auto mt-space-xs">
                        {{ __('Try adjusting or clearing your price range, brand filters, or rating thresholds to see more products.') }}
                    </p>
                    <div class="mt-space-md">
                        <a href="{{ route($lp.'categories.subcategory', ['category' => $category['slug'], 'subcategory' => $subcategory['slug']]) }}"
                           class="inline-flex items-center gap-1.5 px-space-lg py-2 rounded-xl bg-primary text-on-primary font-label-button text-label-button hover:bg-primary-container transition-colors shadow-sm">
                            <span class="material-symbols-outlined text-base">refresh</span>
                            <span>{{ __('Reset All Filters') }}</span>
                        </a>
                    </div>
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
        'category' => $category,
        'subcategory' => $subcategory,
        'facets' => $facets,
        'activeFilters' => $activeFilters
    ])
</div>
@endsection
