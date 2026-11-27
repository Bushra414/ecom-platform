@extends('store.layout.app')

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
    $catName = $isAr ? $category['name_ar'] : $category['name'];
    $catDeal = $isAr ? ($category['featured_deal_ar'] ?? '') : ($category['featured_deal'] ?? '');
@endphp

@section('title', $catName . ' — Shaabyati Egypt')

@section('content')
<div class="max-w-[1440px] mx-auto px-3 sm:px-gutter-desktop py-space-md">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => __('Home'), 'url' => route($lp.'store.index')],
            ['label' => $catName, 'url' => '']
        ]
    ])

    @if ($category['slug'] === 'electronics')
        @include('store.sections.category-strip')
        @include('store.sections.mobiles-bento')
        @include('store.sections.best-selling-mobiles', ['bestSellingMobiles' => $bestSellingMobiles ?? collect()])
        @include('store.sections.laptops-bento')
    @elseif ($category['slug'] === 'mens-clothing')
        @include('store.sections.fashion-mens', ['categoryListings' => $categoryListings ?? collect()])
    @elseif ($category['slug'] === 'womens-clothing')
        @include('store.sections.fashion-womens', ['categoryListings' => $categoryListings ?? collect()])
    @elseif ($category['slug'] === 'kids-clothing')
        @include('store.sections.fashion-children', ['categoryListings' => $categoryListings ?? collect()])
    @elseif ($category['slug'] === 'fashion-clothing')
        @include('store.sections.fashion-gateway')
    @elseif ($category['slug'] === 'home-appliances')
        @include('store.sections.home-appliances-hub', ['categoryListings' => $categoryListings ?? collect()])
    @endif

    <!-- Subcategories Visual Grid -->
    <div class="my-space-lg">
        <div class="flex items-center justify-between mb-space-md">
            <div>
                <h2 class="font-headline-lg text-headline-lg text-on-surface font-bold">
                    {{ __('Browse by Subcategory') }}
                </h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">
                    {{ __('Select a specialized department to filter models, brands, and price controls') }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-space-md">
            @foreach ($category['subcategories'] as $sub)
                @php
                    $subName = $isAr ? $sub['name_ar'] : $sub['name'];
                @endphp
                <a href="{{ route($lp.'categories.subcategory', ['category' => $category['slug'], 'subcategory' => $sub['slug']]) }}"
                   class="bg-surface-container-lowest hover:bg-surface-container rounded-2xl border border-outline-variant/30 p-space-md flex flex-col items-center text-center transition-all duration-200 hover:-translate-y-1 hover:shadow-md group">
                    <div class="w-24 h-24 rounded-full overflow-hidden bg-surface-container-low mb-space-sm flex items-center justify-center p-2">
                        <img src="{{ $sub['image'] }}" alt="{{ $subName }}" class="w-full h-full object-cover rounded-full group-hover:scale-110 transition-transform">
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface group-hover:text-primary transition-colors font-bold text-center">
                        {{ $subName }}
                    </h3>
                    <span class="text-xs text-outline mt-1 font-medium">
                        {{ number_format($sub['item_count']) }} {{ __('items') }}
                    </span>
                    <span class="mt-2 text-xs text-secondary font-bold inline-flex items-center gap-0.5 group-hover:underline">
                        {{ __('Shop Now') }} <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Featured Deals in Category -->
    @if (!empty($featuredProducts))
        <div class="my-space-xl pt-space-lg border-t border-surface-container">
            <div class="flex items-center justify-between mb-space-md">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-error text-2xl">local_fire_department</span>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface font-bold">
                        {{ __('Featured Deals in') }} {{ $catName }}
                    </h2>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
                @foreach ($featuredProducts as $item)
                    @include('store.components.product-card', ['product' => $item, 'viewMode' => 'grid'])
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
