@extends('store.layout.app')

@section('title', __('All Categories & Departments — Shaabyati Egypt'))

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
@endphp

@section('content')
<div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-md">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => __('All Categories'), 'url' => '']
        ]
    ])

    <!-- Page Header & Search Banner -->
    <div class="bg-gradient-to-r from-primary via-primary-container to-secondary/30 rounded-2xl p-space-lg sm:p-space-xl text-on-primary my-space-md shadow-md relative overflow-hidden">
        <div class="max-w-2xl relative z-10">
            <span class="inline-block px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-badge text-label-badge font-bold uppercase tracking-wider mb-space-xs">
                {{ __('Platform Taxonomy Directory') }}
            </span>
            <h1 class="font-headline-xl text-headline-xl text-on-primary tracking-tight font-extrabold">
                {{ __('Browse All Departments & Categories') }}
            </h1>
            <p class="font-body-lg text-body-lg text-on-primary-container mt-space-sm leading-relaxed">
                {{ __('Discover genuine authorized products across electronics, fashion, home appliances, furniture, and authentic beauty products with official Egypt brand warranties.') }}
            </p>
        </div>
        <div class="absolute -right-10 -bottom-10 w-72 h-72 rounded-full bg-secondary-container/20 blur-3xl pointer-events-none"></div>
    </div>

    <!-- Departments Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg my-space-lg">
        @foreach ($categories as $cat)
            @php
                $catName = $isAr ? $cat['name_ar'] : $cat['name'];
                $catDeal = $isAr ? ($cat['featured_deal_ar'] ?? '') : ($cat['featured_deal'] ?? '');
            @endphp
            <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 overflow-hidden shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between group">
                <!-- Top Cover & Icon -->
                <div class="relative h-44 overflow-hidden bg-surface-container-low">
                    <img src="{{ $cat['image'] }}" alt="{{ $catName }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    <div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/30 to-transparent"></div>
                    <div class="absolute bottom-space-md left-space-md rtl:left-auto rtl:right-space-md flex items-center gap-2">
                        <div class="w-10 h-10 rounded-xl bg-surface-container-lowest/90 backdrop-blur flex items-center justify-center text-primary shadow-sm">
                            <span class="material-symbols-outlined text-2xl">{{ $cat['icon'] }}</span>
                        </div>
                        <div>
                            <h2 class="font-headline-md text-headline-md text-on-primary font-bold">
                                {{ $catName }}
                            </h2>
                            <span class="text-xs text-on-primary-container font-medium">
                                {{ number_format($cat['item_count']) }} {{ __('products') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Subcategories Link List -->
                <div class="p-space-lg flex-1 flex flex-col justify-between">
                    <div>
                        <h3 class="text-xs font-bold text-outline uppercase tracking-wider mb-space-sm">
                            {{ __('Popular Subcategories') }}
                        </h3>
                        <ul class="space-y-2">
                            @foreach ($cat['subcategories'] as $sub)
                                @php
                                    $subName = $isAr ? $sub['name_ar'] : $sub['name'];
                                @endphp
                                <li>
                                    <a href="{{ route($lp.'categories.subcategory', ['category' => $cat['slug'], 'subcategory' => $sub['slug']]) }}"
                                       class="flex items-center justify-between py-1 px-2 rounded-lg hover:bg-surface-container transition-colors group/sub text-body-sm text-on-surface">
                                        <span class="font-medium group-hover/sub:text-primary group-hover/sub:translate-x-1 rtl:group-hover/sub:-translate-x-1 transition-transform">
                                            {{ $subName }}
                                        </span>
                                        <span class="text-xs text-outline font-normal">
                                            {{ number_format($sub['item_count']) }}
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <!-- Card Footer Action -->
                    <div class="pt-space-md border-t border-surface-container mt-space-md">
                        @if ($catDeal)
                            <p class="text-[11px] text-secondary font-semibold mb-space-sm flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">local_fire_department</span>
                                {{ $catDeal }}
                            </p>
                        @endif
                        <a href="{{ route($lp.'categories.show', ['category' => $cat['slug']]) }}"
                           class="w-full py-2 px-space-md bg-surface-container-low hover:bg-primary hover:text-on-primary text-primary font-label-button text-label-button rounded-xl transition-colors flex items-center justify-center gap-1.5 shadow-sm">
                            <span>{{ __('Explore') }} {{ $catName }}</span>
                            <span class="material-symbols-outlined text-sm rtl-flip">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
