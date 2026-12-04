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
