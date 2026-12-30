@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currentSort = $activeFilters['sort'] ?? 'featured';
    $baseUrl = route($lp.'shops.index');
    $hasFilters = request()->filled('q') || request()->filled('district') || request()->filled('category');
@endphp

@section('title', $isAr ? 'دليل المحلات والمعارض المعتمدة — شعبياتي' : 'Shop Directory & Verified Storefronts — Shaabyati')

@section('content')
<div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $isAr ? 'دليل المحلات' : 'Shops', 'url' => '']
        ]
    ])

    <!-- Quiet Page Header -->
    <header class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="h-1 bg-[#E89725]"></div>
        <div class="p-6 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-1.5 max-w-2xl">
                <p class="text-xs font-medium text-slate-500 font-mono tabular-nums">
                    {{ $stores->total() }} {{ $isAr ? 'متجر موثق' : ($stores->total() === 1 ? 'verified store' : 'verified stores') }}
                </p>
                <h1 class="text-2xl sm:text-3xl font-semibold text-[#0E1B2E] tracking-tight">
                    {{ $isAr ? 'دليل المتاجر' : 'Verified stores' }}
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed">
                    {{ $isAr
                        ? 'تصفح مخزون كل متجر مباشرة واختر الاستلام من الفرع أو التوصيل'
                        : 'Browse each merchant’s catalog directly for counter pickup or doorstep delivery' }}
                </p>
            </div>

            <form method="GET" action="{{ $baseUrl }}" class="w-full lg:w-96 flex items-center gap-2 shrink-0">
                @if(request('district')) <input type="hidden" name="district" value="{{ request('district') }}"> @endif
                @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                @if($currentSort !== 'featured') <input type="hidden" name="sort" value="{{ $currentSort }}"> @endif

                <div class="relative flex-1">
                    <span class="absolute inset-y-0 start-0 ps-3 flex items-center text-slate-400 pointer-events-none">
                        <span class="material-symbols-outlined text-[18px]">search</span>
                    </span>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="{{ $isAr ? 'ابحث باسم المتجر أو الشارع' : 'Search stores or streets' }}"
                           class="w-full h-10 ps-9 pe-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-[#0E1B2E] placeholder-slate-400 focus:outline-none focus:border-[#E89725] focus:bg-white transition-colors">
                </div>

                <button type="submit" class="h-10 px-4 rounded-lg bg-[#E89725] hover:bg-[#d88919] text-[#0E1B2E] text-xs font-semibold transition-colors cursor-pointer shrink-0">
                    {{ $isAr ? 'بحث' : 'Search' }}
                </button>
            </form>
        </div>
    </header>

    <!-- Filter & Sort Bar -->
    <div class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ $baseUrl }}" class="flex flex-wrap items-center gap-2">
            @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
            @if($currentSort !== 'featured') <input type="hidden" name="sort" value="{{ $currentSort }}"> @endif

            <label for="filter-district" class="sr-only">{{ $isAr ? 'السوق' : 'District' }}</label>
            <select id="filter-district" name="district" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-[#0E1B2E] focus:outline-none focus:border-[#E89725] transition-colors cursor-pointer">
                <option value="">{{ $isAr ? 'كل الأسواق' : 'All districts' }}</option>
                @foreach($markets as $m)
                    <option value="{{ $m->slug }}" {{ request('district') === $m->slug ? 'selected' : '' }}>
                        {{ $isAr ? $m->name_ar : ($m->name_en ?? $m->name_ar) }} ({{ $m->stores_count ?? 0 }})
                    </option>
                @endforeach
            </select>

            @if($categories->isNotEmpty())
                <label for="filter-category" class="sr-only">{{ $isAr ? 'التصنيف' : 'Category' }}</label>
                <select id="filter-category" name="category" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-[#0E1B2E] focus:outline-none focus:border-[#E89725] transition-colors cursor-pointer">
                    <option value="">{{ $isAr ? 'كل التخصصات' : 'All categories' }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                            {{ $isAr ? $cat->name_ar : ($cat->name_en ?? $cat->name) }}
                        </option>
                    @endforeach
                </select>
            @endif

            @if($hasFilters)
                <a href="{{ $baseUrl }}" class="h-9 px-2.5 text-xs font-medium text-[#b45309] hover:underline inline-flex items-center">
                    {{ $isAr ? 'مسح الفلاتر' : 'Clear all' }}
                </a>
            @endif
        </form>

        <form method="GET" action="{{ $baseUrl }}" class="flex items-center gap-2 shrink-0">
            @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
            @if(request('district')) <input type="hidden" name="district" value="{{ request('district') }}"> @endif
            @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif

            <label for="shops-sort" class="sr-only">{{ $isAr ? 'الترتيب' : 'Sort' }}</label>
            <select id="shops-sort" name="sort" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-[#0E1B2E] focus:outline-none focus:border-[#E89725] transition-colors cursor-pointer">
                <option value="featured" {{ $currentSort === 'featured' ? 'selected' : '' }}>{{ $isAr ? 'الأكثر منتجات' : 'Most items' }}</option>
                <option value="name_asc" {{ $currentSort === 'name_asc' ? 'selected' : '' }}>{{ $isAr ? 'أبجدياً (أ-ي)' : 'Name: A–Z' }}</option>
                <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>{{ $isAr ? 'الأحدث' : 'Newest' }}</option>
            </select>
        </form>
    </div>

    <!-- Stores Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($stores as $store)
            @php
                $sName = $isAr ? $store->name_ar : ($store->name_en ?? $store->name_ar);
                $dName = $isAr ? ($store->market?->name_ar ?? 'شارع عبد العزيز') : ($store->market?->name_en ?? $store->market?->name_ar ?? 'Cairo');
                $storeUrl = route($lp.'shops.show', ['slug' => $store->slug]);
                $itemCount = (int) ($store->listings_count ?? 0);
                $coverKey = $store->storefront_photo_key
                    ?: $store->interior_photo_key
                    ?: $store->media?->first()?->object_key
                    ?: null;
                $coverUrl = $coverKey ? \App\Services\ProductImageResolver::resolveVariant($coverKey, 'card') : null;
                $logoUrl = $store->logo_key ? \App\Services\ProductImageResolver::resolveVariant($store->logo_key, 'thumbnail') : null;
            @endphp
            <article class="bg-white border border-slate-200 hover:border-slate-300 rounded-xl overflow-hidden flex flex-col justify-between transition-colors">
                <div>
                    <!-- Store Cover Photo -->
                    <a href="{{ $storeUrl }}" class="block aspect-[16/9] bg-slate-100 overflow-hidden relative">
                        @if($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ $sName }}" loading="lazy" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full bg-[#0E1B2E] flex items-center justify-center">
                                @if($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="{{ $sName }}" loading="lazy" class="w-16 h-16 rounded-xl object-contain bg-white p-1.5">
                                @else
                                    <span class="text-2xl font-semibold tracking-wide text-[#E89725]/80">
                                        {{ strtoupper(mb_substr($sName, 0, 2)) }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </a>

                    <div class="p-4 space-y-3">
                        <!-- Identity Row -->
                        <div class="flex items-start gap-3">
                            <a href="{{ $storeUrl }}" class="w-10 h-10 rounded-lg bg-[#0E1B2E] text-[#E89725] text-xs font-semibold flex items-center justify-center shrink-0 overflow-hidden border border-slate-200">
                                @if($logoUrl)
                                    <img src="{{ $logoUrl }}" alt="{{ $sName }}" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    {{ strtoupper(mb_substr($sName, 0, 2)) }}
                                @endif
                            </a>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                    @if($store->market)
                                        <a href="{{ route($lp.'districts.show', ['slug' => $store->market->slug]) }}"
                                           class="hover:text-[#0E1B2E] hover:underline truncate">
                                            {{ $dName }}
                                        </a>
                                    @else
                                        <span>{{ $isAr ? 'متجر موثق' : 'Verified store' }}</span>
                                    @endif
                                </div>
                                <h2 class="text-sm sm:text-base font-semibold text-[#0E1B2E] leading-snug truncate" title="{{ $sName }}">
                                    <a href="{{ $storeUrl }}" class="hover:text-[#b45309] transition-colors">
                                        {{ $sName }}
                                    </a>
                                </h2>
                            </div>
                        </div>

                        <!-- Address -->
                        <p class="text-xs text-slate-500 flex items-center gap-1.5 truncate">
                            <span class="material-symbols-outlined text-[16px] text-slate-400 shrink-0">location_on</span>
                            <span class="truncate">{{ $store->location?->address_text ?? $dName }}</span>
                        </p>

                        @if($store->description)
                            <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed min-h-[2.25rem]">
                                {{ $store->description }}
                            </p>
                        @endif

                        <!-- Categories -->
                        @if($store->categories->isNotEmpty())
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @foreach($store->categories->take(2) as $c)
                                    <a href="{{ $baseUrl }}?category={{ urlencode($c->slug) }}"
                                       class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200/70 text-[11px] text-slate-600 font-medium transition-colors">
                                        {{ $isAr ? $c->name_ar : ($c->name_en ?? $c->name) }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Card Footer -->
                <div class="px-4 pb-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-500 font-mono tabular-nums">
                        {{ $itemCount }} {{ $isAr ? 'منتج' : ($itemCount === 1 ? 'item' : 'items') }}
                    </span>

                    <a href="{{ $storeUrl }}"
                       class="h-8 px-3.5 rounded-lg border border-slate-200 hover:border-[#0E1B2E] hover:bg-[#0E1B2E] text-[#0E1B2E] hover:text-white text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                        <span>{{ $isAr ? 'تصفح المتجر' : 'Visit store' }}</span>
                        <span class="material-symbols-outlined text-[15px] rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full py-12 px-6 text-center rounded-2xl bg-white border border-slate-200 space-y-2.5">
                <span class="material-symbols-outlined text-3xl text-slate-300">storefront</span>
                <h3 class="text-sm font-semibold text-[#0E1B2E]">{{ $isAr ? 'لم يتم العثور على متاجر مطابقة' : 'No matching stores found' }}</h3>
                <p class="text-xs text-slate-500">{{ $isAr ? 'جرب تعديل البحث أو إزالة الفلاتر' : 'Try adjusting your search or clearing filters' }}</p>
                <a href="{{ $baseUrl }}" class="inline-flex items-center text-xs font-medium text-[#b45309] hover:underline">
                    {{ $isAr ? 'مسح كل الفلاتر' : 'Reset filters' }}
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-2">
        {{ $stores->links() }}
    </div>
</div>
@endsection
