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
    @elseif (!empty($category['subcategories']))
        <div class="my-space-md grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($category['subcategories'] as $sub)
                <a href="{{ route($lp.'categories.subcategory', ['category' => $category['slug'], 'subcategory' => $sub['slug']]) }}"
                   class="p-4 rounded-xl bg-surface-container-lowest border border-outline-variant hover:border-primary transition text-center flex flex-col items-center gap-2">
                    <span class="font-semibold text-sm text-on-surface">{{ $isAr ? ($sub['name_ar'] ?? $sub['name']) : $sub['name'] }}</span>
                </a>
            @endforeach
        </div>
    @endif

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
