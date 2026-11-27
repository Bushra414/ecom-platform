@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currentSort = $activeFilters['sort'] ?? 'featured';
@endphp

@section('title', $isAr ? 'دليل المحلات والمعارض المعتمدة — شعبياتي' : 'Shop Directory & Verified Storefronts — Shaabyati')

@section('content')
<div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-md space-y-8">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $isAr ? 'دليل المحلات' : 'Shop Directory', 'url' => '']
        ]
    ])

    <!-- Hero Banner with Fast Search -->
    <div class="p-8 sm:p-12 rounded-3xl bg-[#0E1B2E] text-white relative overflow-hidden border border-[#1e3557] shadow-md">
        <div class="relative z-10 max-w-3xl space-y-4">
            <div class="flex items-center gap-2">
                <span class="px-3.5 py-1 rounded-full text-xs font-bold bg-[#059669] text-white">
                    {{ $isAr ? '🏪 وضع التسوق من المحل' : '🏪 Shop-Based Shopping Mode' }}
                </span>
                <span class="text-xs text-[#8B9EB7]">{{ $stores->total() }} {{ $isAr ? 'محل ومعرض معتمد' : 'Verified Merchant Stores' }}</span>
            </div>

            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                {{ $isAr ? 'دليل المتاجر والمعارض المعتمدة' : 'Verified Merchant Stores & Direct Counters' }}
            </h1>
            <p class="text-sm sm:text-base text-[#8B9EB7] leading-relaxed">
                {{ $isAr ? 'تسوق مباشرة من فرع المحل المفضل لديك. تصفح مخزون وعروض كل تاجر على حدة دون خلط مع باقي المتاجر، مع إمكانية الاستلام من المعرض أو التوصيل.' : 'Browse and shop directly from individual verified merchant storefronts. Explore exclusive store catalog inventories without mixing offers from other sellers, with counter pickup and fast delivery.' }}
            </p>

            <!-- Search Stores Form -->
            <form method="GET" action="{{ route($lp.'shops.index') }}" class="flex items-stretch rounded-2xl overflow-hidden bg-white/10 border border-white/20 max-w-xl shadow-inner mt-4">
                <div class="flex items-center ps-4 text-slate-300">
                    <span class="material-symbols-outlined text-xl">search</span>
                </div>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="{{ $isAr ? 'ابحث باسم المحل، النشاط، أو الشارع...' : 'Search store name, specialty, or street...' }}"
                       class="w-full px-3 py-3 text-sm text-white placeholder-slate-400 bg-transparent focus:outline-none">
                @if(request('district'))
                    <input type="hidden" name="district" value="{{ request('district') }}">
                @endif
                <button type="submit" class="bg-[#E89725] text-[#0E1B2E] px-6 text-xs font-bold hover:bg-[#f5a438] transition cursor-pointer">
                    {{ $isAr ? 'بحث' : 'Search' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Filter & Sort Bar -->
    <div class="p-4 rounded-2xl bg-surface-container-lowest border border-outline-variant/30 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
        <form method="GET" action="{{ route($lp.'shops.index') }}" class="flex-1 flex flex-wrap items-center gap-2">
            @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif

            <!-- District Filter Dropdown -->
            <div class="flex items-center gap-1">
                <label for="filter-district" class="text-xs text-on-surface-variant font-medium hidden sm:inline">{{ $isAr ? 'الشارع/السوق:' : 'District:' }}</label>
                <select id="filter-district" name="district" onchange="this.form.submit()"
                        class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-3 py-2 text-on-surface font-semibold focus:outline-none">
                    <option value="">{{ $isAr ? 'كل الأسواق والشوارع' : 'All Commercial Districts' }}</option>
                    @foreach($markets as $m)
                        <option value="{{ $m->slug }}" {{ request('district') === $m->slug ? 'selected' : '' }}>
                            {{ $isAr ? $m->name_ar : ($m->name_en ?? $m->name_ar) }} ({{ $m->stores_count ?? 0 }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Category Filter Dropdown -->
            @if($categories->isNotEmpty())
                <div class="flex items-center gap-1">
                    <label for="filter-category" class="text-xs text-on-surface-variant font-medium hidden sm:inline">{{ $isAr ? 'النشاط:' : 'Category:' }}</label>
                    <select id="filter-category" name="category" onchange="this.form.submit()"
                            class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-3 py-2 text-on-surface font-semibold focus:outline-none">
                        <option value="">{{ $isAr ? 'كل التخصصات' : 'All Categories' }}</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                {{ $isAr ? $cat->name_ar : ($cat->name_en ?? $cat->name) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(request('q') || request('district') || request('category'))
                <a href="{{ route($lp.'shops.index') }}" class="text-xs font-bold text-rose-500 hover:underline px-2">
                    {{ $isAr ? 'إلغاء الفلاتر' : 'Clear Filters' }}
                </a>
            @endif
        </form>

        <!-- Sort Control -->
        <form method="GET" class="flex items-center gap-1.5 shrink-0">
            @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
            @if(request('district')) <input type="hidden" name="district" value="{{ request('district') }}"> @endif
            @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif

            <label for="shops-sort" class="text-xs text-on-surface-variant font-medium">{{ $isAr ? 'الترتيب:' : 'Sort:' }}</label>
            <select id="shops-sort" name="sort" onchange="this.form.submit()"
                    class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-2.5 py-1.5 text-on-surface font-semibold focus:outline-none">
                <option value="featured" {{ $currentSort === 'featured' ? 'selected' : '' }}>{{ $isAr ? 'الأكثر منتجات وعروضاً' : 'Most Products' }}</option>
                <option value="name_asc" {{ $currentSort === 'name_asc' ? 'selected' : '' }}>{{ $isAr ? 'أبجدياً (أ-ي)' : 'Alphabetical (A-Z)' }}</option>
                <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>{{ $isAr ? 'الأحدث انضماماً' : 'Newest' }}</option>
            </select>
        </form>
    </div>

    <!-- Stores Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($stores as $store)
            @php
                $sName = $isAr ? $store->name_ar : ($store->name_en ?? $store->name_ar);
                $dName = $isAr ? ($store->market?->name_ar ?? 'شارع عبد العزيز') : ($store->market?->name_en ?? $store->market?->name_ar ?? 'Abdel Aziz Street');
            @endphp
            <div class="p-6 rounded-3xl bg-surface-container-lowest border border-outline-variant/30 hover:border-[#E89725] shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
                <div class="space-y-4">
                    <!-- Top Bar: Badge & District Link -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">verified</span>
                            <span>{{ $isAr ? 'محل موثق' : 'Verified Merchant' }}</span>
                        </span>
                        @if($store->market)
                            <a href="{{ route($lp.'districts.show', ['slug' => $store->market->slug]) }}"
                               class="text-xs font-bold text-[#E89725] bg-[#E89725]/10 px-2.5 py-1 rounded-xl hover:bg-[#E89725]/20 transition flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs">location_city</span>
                                <span class="truncate max-w-[120px]">{{ $dName }}</span>
                            </a>
                        @endif
                    </div>

                    <!-- Store Logo / Initial & Name -->
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-surface-container-low border border-outline-variant/40 flex items-center justify-center text-primary text-xl font-black group-hover:scale-105 transition-transform shrink-0">
                            {{ strtoupper(substr($sName, 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-lg font-extrabold text-[#0E1B2E] group-hover:text-primary transition truncate" title="{{ $sName }}">
                                {{ $sName }}
                            </h2>
                            <p class="text-xs text-on-surface-variant flex items-center gap-1 mt-1 truncate">
                                <span class="material-symbols-outlined text-sm text-[#5D7290]">location_on</span>
                                <span class="truncate">{{ $store->location?->address_text ?? $dName }}</span>
                            </p>
                        </div>
                    </div>

                    @if($store->description)
                        <p class="text-xs text-on-surface-variant line-clamp-2 leading-relaxed">
                            {{ $store->description }}
                        </p>
                    @endif

                    <!-- Categories & Stock Counts -->
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-surface-container text-xs">
                        <div class="flex items-center gap-1 flex-wrap">
                            @foreach($store->categories->take(2) as $c)
                                <span class="px-2 py-0.5 rounded bg-surface-container-low text-[10px] text-on-surface-variant font-medium">
                                    {{ $isAr ? $c->name_ar : ($c->name_en ?? $c->name) }}
                                </span>
                            @endforeach
                        </div>
                        <span class="font-bold text-primary shrink-0">
                            {{ $store->listings_count ?? 0 }} {{ $isAr ? 'عروض نشطة' : 'Active Offers' }}
                        </span>
                    </div>
                </div>

                <!-- Card Actions -->
                <div class="mt-6 pt-4 border-t border-surface-container flex items-center justify-between gap-2">
                    <a href="{{ route($lp.'shops.show', ['slug' => $store->slug]) }}"
                       class="flex-1 py-2.5 px-4 rounded-xl bg-[#0E1B2E] hover:bg-primary-container text-white text-xs font-bold text-center transition shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-base">storefront</span>
                        <span>{{ $isAr ? 'دخول وتصفح المحل' : 'Visit Storefront' }}</span>
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center rounded-3xl bg-surface-container-lowest border border-outline-variant/30 space-y-4">
                <div class="w-14 h-14 mx-auto rounded-full bg-surface-container flex items-center justify-center text-outline">
                    <span class="material-symbols-outlined text-3xl">store_mall_directory</span>
                </div>
                <h3 class="text-base font-bold text-on-surface">{{ $isAr ? 'لم يتم العثور على متاجر مطابقة' : 'No matching stores found' }}</h3>
                <p class="text-xs text-on-surface-variant">{{ $isAr ? 'جرب البحث باسم آخر أو اختر كل الأسواق.' : 'Try adjusting your search query or reset filters.' }}</p>
                <a href="{{ route($lp.'shops.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#E89725] hover:underline">
                    <span>{{ $isAr ? 'إعادة ضبط كل الفلاتر' : 'Reset All Filters' }}</span>
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-4">
        {{ $stores->links() }}
    </div>
</div>
@endsection
