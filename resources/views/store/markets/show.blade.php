@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $districtName = $isAr ? $market->name_ar : ($market->name_en ?? $market->name_ar);
    $activeTab = request('tab', 'products');
    $currentSort = $sort ?? 'featured';
@endphp

@section('title', $districtName . ' — ' . ($isAr ? 'التسوق بالمنطقة | شعبياتي' : 'District Shopping | Shaabyati'))

@section('content')
<div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-md space-y-8">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $isAr ? 'الأسواق والشوارع التجارية' : 'Commercial Districts', 'url' => route($lp.'districts.index')],
            ['label' => $districtName, 'url' => '']
        ]
    ])

    <!-- Street Hub Hero -->
    <div class="p-8 sm:p-12 rounded-3xl bg-[#0E1B2E] text-white border border-[#1e3557] relative overflow-hidden shadow-md space-y-6">
        @if(!empty($market->banner_image_key))
            @php
                $heroBannerUrl = (str_starts_with($market->banner_image_key, 'http://') || str_starts_with($market->banner_image_key, 'https://'))
                    ? $market->banner_image_key
                    : asset('storage/' . ltrim($market->banner_image_key, '/'));
            @endphp
            <img src="{{ $heroBannerUrl }}" alt="{{ $districtName }}" class="absolute inset-0 w-full h-full object-cover opacity-35">
            <div class="absolute inset-0 bg-gradient-to-r from-[#0E1B2E] via-[#0E1B2E]/85 to-[#0E1B2E]/60 rtl:bg-gradient-to-l"></div>
        @endif
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
            <div class="space-y-3 max-w-2xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E89725]/20 text-[#E89725] border border-[#E89725]/40 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#E89725]"></span>
                        <span>{{ $isAr ? 'سوق تجاري متخصص' : 'Commercial District' }}</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/10 text-white border border-white/10">
                        {{ $isAr ? ($market->city?->name_ar ?? 'وسط البلد') : ($market->city?->name_en ?? 'Cairo') }}
                    </span>
                    <span class="text-xs text-[#8B9EB7]">{{ $market->stores_count ?? $stores->count() }} {{ $isAr ? 'محل معتمد بالشارع' : 'Physical Shops' }}</span>
                </div>

                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">{{ $districtName }}</h1>
                <p class="text-sm text-[#8B9EB7] leading-relaxed">
                    {{ $isAr ? ($market->description_ar ?? 'سوق تجاري متخصص يضم مئات المحلات والمعارض المتنافسة بأفضل الأسعار الحقيقية.') : ($market->description_en ?? 'Iconic physical commercial district offering authentic prices directly from local store counters.') }}
                </p>
            </div>

            <!-- District Quick Info Card -->
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] text-xs space-y-2.5 shrink-0 min-w-[260px]">
                <div class="flex items-center gap-2 text-white font-bold">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ $isAr ? 'المحلات مفتوحة اليوم' : 'Stores Open Today' }}</span>
                </div>
                <div class="text-[#8B9EB7] flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-[#E89725]">schedule</span>
                    <span>{{ $market->opening_hours_note ?? ($isAr ? '10:00 صباحاً – 11:30 مساءً' : '10:00 AM – 11:30 PM') }}</span>
                </div>
                <div class="text-[#E89725] text-[11px] font-semibold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">store</span>
                    <span>{{ $isAr ? 'استلام فوري متاح من فروع الشارع' : 'Counter pickup available today' }}</span>
                </div>
                @if($market->latitude && $market->longitude)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $market->latitude }},{{ $market->longitude }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="text-xs font-semibold text-white hover:text-[#E89725] flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-sm text-[#E89725]">map</span>
                        <span>{{ $isAr ? 'موقع السوق على خرائط Google' : 'View Market on Google Maps' }}</span>
                    </a>
                @endif
                <div class="pt-2 border-t border-white/10 flex items-center justify-between">
                    <a href="{{ route($lp.'districts.index') }}" class="text-slate-300 hover:text-white underline text-[11px]">
                        {{ $isAr ? 'تغيير السوق' : 'Change District' }}
                    </a>
                    <a href="{{ route($lp.'shopping_mode.reset') }}" class="text-[#E89725] hover:underline font-bold text-[11px] flex items-center gap-0.5">
                        <span>✕</span>
                        <span>{{ $isAr ? 'العودة للتسوق العام' : 'Exit to General Shopping' }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Sub-Tabs -->
    <div class="flex items-center justify-between gap-4 border-b border-surface-container pb-2 overflow-x-auto scrollbar-none">
        <div class="flex items-center gap-2">
            <!-- Tab 1: District Products -->
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'products']) }}"
               class="px-5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'products' ? 'bg-[#0E1B2E] text-white shadow-xs' : 'bg-surface-container-low text-on-surface hover:bg-surface-container' }}">
                <span class="material-symbols-outlined text-base">inventory_2</span>
                <span>{{ $isAr ? 'منتجات وعروض الشارع' : 'District Products & Deals' }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'products' ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-surface-container text-on-surface' }}">
                    {{ $listings->total() }}
                </span>
            </a>

            <!-- Tab 2: Physical Shops -->
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'stores']) }}"
               class="px-5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'stores' ? 'bg-[#0E1B2E] text-white shadow-xs' : 'bg-surface-container-low text-on-surface hover:bg-surface-container' }}">
                <span class="material-symbols-outlined text-base">storefront</span>
                <span>{{ $isAr ? 'محلات ومعارض الشارع' : 'Verified Shops on Street' }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'stores' ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-surface-container text-on-surface' }}">
                    {{ $stores->count() }}
                </span>
            </a>

            <!-- Tab 3: Specialized Categories -->
            @if($districtCategories->isNotEmpty())
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'categories']) }}"
                   class="px-5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 whitespace-nowrap {{ $activeTab === 'categories' ? 'bg-[#0E1B2E] text-white shadow-xs' : 'bg-surface-container-low text-on-surface hover:bg-surface-container' }}">
                    <span class="material-symbols-outlined text-base">category</span>
                    <span>{{ $isAr ? 'الأقسام المتخصصة' : 'Specialized Categories' }}</span>
                </a>
            @endif
        </div>
    </div>

    <!-- TAB 1 CONTENT: District Products Catalog -->
    @if($activeTab === 'products')
        <div class="space-y-6">
            <!-- Filter Bar & Search within District -->
            <div class="p-4 rounded-2xl bg-surface-container-lowest border border-outline-variant/30 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                <form method="GET" class="flex-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <input type="hidden" name="tab" value="products">

                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 rtl:left-auto rtl:right-0 ps-3 flex items-center text-outline pointer-events-none">
                            <span class="material-symbols-outlined text-lg">search</span>
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="{{ $isAr ? 'ابحث عن منتج داخل ' . $districtName . '...' : 'Search products in ' . $districtName . '...' }}"
                               class="w-full ps-9 pe-3 py-2 text-xs rounded-xl border border-outline-variant/40 bg-surface-container-low text-on-surface focus:outline-none focus:border-primary">
                    </div>

                    @if($districtCategories->isNotEmpty())
                        <select name="category" onchange="this.form.submit()"
                                class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-3 py-2 text-on-surface font-semibold focus:outline-none">
                            <option value="">{{ $isAr ? 'كل الأقسام بالشارع' : 'All Categories in District' }}</option>
                            @foreach($districtCategories as $cat)
                                <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                    {{ $isAr ? $cat->name_ar : ($cat->name_en ?? $cat->name) }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <label class="flex items-center gap-1.5 px-3 py-2 rounded-xl border border-outline-variant/40 bg-surface-container-low text-xs cursor-pointer select-none">
                        <input type="checkbox" name="in_stock" value="1" {{ request('in_stock') ? 'checked' : '' }} onchange="this.form.submit()" class="rounded text-primary">
                        <span class="font-bold text-on-surface">{{ $isAr ? 'المتوفر فقط' : 'In Stock' }}</span>
                    </label>

                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-primary-container transition cursor-pointer">
                        {{ $isAr ? 'تطبيق' : 'Apply' }}
                    </button>
                </form>

                <!-- Sort Control -->
                <form method="GET" class="flex items-center gap-1.5 shrink-0">
                    <input type="hidden" name="tab" value="products">
                    @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
                    @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                    @if(request('in_stock')) <input type="hidden" name="in_stock" value="{{ request('in_stock') }}"> @endif

                    <label for="district-sort" class="text-xs text-on-surface-variant font-medium">{{ $isAr ? 'الترتيب:' : 'Sort by:' }}</label>
                    <select id="district-sort" name="sort" onchange="this.form.submit()"
                            class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-2.5 py-1.5 text-on-surface font-semibold focus:outline-none">
                        <option value="featured" {{ $currentSort === 'featured' ? 'selected' : '' }}>{{ $isAr ? 'الأكثر تميزاً' : 'Featured' }}</option>
                        <option value="price_asc" {{ $currentSort === 'price_asc' ? 'selected' : '' }}>{{ $isAr ? 'الأقل سعراً' : 'Price: Low to High' }}</option>
                        <option value="price_desc" {{ $currentSort === 'price_desc' ? 'selected' : '' }}>{{ $isAr ? 'الأعلى سعراً' : 'Price: High to Low' }}</option>
                        <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>{{ $isAr ? 'الأحدث' : 'Newest' }}</option>
                    </select>
                </form>
            </div>

            <!-- Product Grid -->
            @if($listings->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                    @foreach($listings as $listing)
                        @php
                            $prod = $listing->variant?->product;
                            $pTitle = $isAr ? ($prod?->name_ar ?? 'منتج') : ($prod?->name_en ?? $prod?->name_ar ?? 'Product');
                            $bName = $prod?->brand?->name ?? 'Shaabyati';
                            $storeTitle = $isAr ? ($listing->store?->name_ar ?? 'محل معتمد') : ($listing->store?->name_en ?? $listing->store?->name_ar ?? 'Verified Store');
                        @endphp
                        <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 hover:border-[#E89725] transition-all p-4 shadow-sm hover:shadow-lg flex flex-col justify-between group">
                            <div>
                                <!-- Top Badges -->
                                <div class="flex items-center justify-between gap-1 text-[11px] mb-2">
                                    <span class="font-bold text-primary uppercase">{{ $bName }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold text-[10px]">
                                        {{ $listing->stock_quantity }} {{ $isAr ? 'قطعة' : 'left' }}
                                    </span>
                                </div>

                                <!-- Image / Visual Box -->
                                <div class="aspect-square rounded-xl bg-surface-container-low flex items-center justify-center p-3 mb-3 overflow-hidden relative">
                                    <span class="text-3xl font-black text-[#E89725]/60 group-hover:scale-110 transition-transform">
                                        {{ strtoupper(substr($bName, 0, 2)) }}
                                    </span>
                                    <span class="absolute bottom-2 start-2 text-[10px] font-bold bg-[#0E1B2E] text-white px-2 py-0.5 rounded shadow-xs flex items-center gap-1">
                                        <span class="material-symbols-outlined text-xs">store</span>
                                        <span class="truncate max-w-[120px]">{{ $storeTitle }}</span>
                                    </span>
                                </div>

                                <!-- Product Title -->
                                <h3 class="text-sm font-bold text-on-surface line-clamp-2 group-hover:text-primary transition" title="{{ $pTitle }}">
                                    @if($prod)
                                        <a href="{{ route($lp.'products.show', ['slug' => $prod->url_slug, 'district' => $market->slug]) }}">
                                            {{ $pTitle }}
                                        </a>
                                    @else
                                        {{ $pTitle }}
                                    @endif
                                </h3>
                            </div>

                            <div class="pt-3 border-t border-surface-container mt-3 space-y-2.5">
                                <div class="flex items-baseline justify-between gap-1">
                                    <div class="text-base font-extrabold text-[#E89725]">
                                        {{ number_format($listing->price, 2) }} <span class="text-xs font-normal text-on-surface-variant">{{ $listing->currency }}</span>
                                    </div>
                                    <span class="text-[10px] text-on-surface-variant font-medium">
                                        {{ $listing->condition->value ?? $listing->condition }}
                                    </span>
                                </div>

                                <!-- Add to Cart Button with Direct Store Attribution -->
                                <form method="POST" action="{{ route($lp.'cart.items.store') }}" data-ajax-cart-form>
                                    @csrf
                                    <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-primary hover:bg-primary-container text-on-primary text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-xs cursor-pointer">
                                        <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                        <span>{{ $isAr ? 'إضافة للسلة' : 'Add to Cart' }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="pt-4">
                    {{ $listings->links() }}
                </div>
            @else
                <!-- Empty State -->
                <div class="p-12 text-center rounded-3xl bg-surface-container-lowest border border-outline-variant/30 space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-full bg-surface-container flex items-center justify-center text-outline">
                        <span class="material-symbols-outlined text-3xl">filter_alt_off</span>
                    </div>
                    <h3 class="text-base font-bold text-on-surface">{{ $isAr ? 'لا توجد منتجات تطابق الفلاتر في هذا الشارع حالياً' : 'No products match your filters in this district' }}</h3>
                    <p class="text-xs text-on-surface-variant">{{ $isAr ? 'يمكنك تصفح محلات الشارع بالأسفل أو إعادة ضبط الفلاتر.' : 'Try resetting your search or browse physical stores directly.' }}</p>
                    <a href="{{ route($lp.'districts.show', ['slug' => $market->slug]) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#E89725] hover:underline">
                        <span>{{ $isAr ? 'إعادة ضبط كل الفلاتر' : 'Reset All Filters' }}</span>
                    </a>
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 2 CONTENT: Physical Shops -->
    @if($activeTab === 'stores')
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-extrabold text-[#0E1B2E]">
                        {{ $isAr ? 'محلات ومعارض ' . $districtName : 'Verified Stores on ' . $districtName }}
                    </h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">
                        {{ $isAr ? 'تصفح مخزون وعروض كل محل على حدة مع خيارات الاستلام والتوصيل.' : 'Browse dedicated store inventories with direct counter pickup and fast delivery.' }}
                    </p>
                </div>
                <span class="text-xs font-bold text-[#E89725] bg-[#E89725]/10 px-3 py-1 rounded-xl">
                    {{ $stores->count() }} {{ $isAr ? 'محل معتمد' : 'Verified Stores' }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($stores as $store)
                    <div class="p-6 rounded-3xl bg-surface-container-lowest border border-outline-variant/30 hover:border-[#E89725] shadow-sm hover:shadow-xl transition-all flex flex-col justify-between group">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-xs">verified</span>
                                    <span>{{ $isAr ? 'محل موثق' : 'Verified Merchant' }}</span>
                                </span>
                                <span class="text-xs text-[#E89725] font-bold">
                                    {{ $store->listings_count ?? 0 }} {{ $isAr ? 'عروض' : 'offers' }}
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-[#0E1B2E] group-hover:text-[#E89725] transition">
                                {{ $isAr ? $store->name_ar : ($store->name_en ?? $store->name_ar) }}
                            </h3>

                            <p class="text-xs text-on-surface-variant flex items-start gap-1.5">
                                <span class="material-symbols-outlined text-sm text-[#5D7290] shrink-0 mt-0.5">location_on</span>
                                <span>{{ $store->location?->address_text ?? ($isAr ? $districtName . '، القاهرة' : $districtName . ', Cairo') }}</span>
                            </p>

                            @if($store->categories && $store->categories->isNotEmpty())
                                <div class="flex items-center gap-1 flex-wrap pt-1">
                                    @foreach($store->categories->take(3) as $c)
                                        <span class="px-2 py-0.5 rounded bg-surface-container-low text-[10px] text-on-surface-variant font-medium">
                                            {{ $isAr ? $c->name_ar : ($c->name_en ?? $c->name) }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 pt-4 border-t border-surface-container flex items-center justify-between gap-2">
                            <a href="{{ route($lp.'shops.show', ['slug' => $store->slug]) }}"
                               class="flex-1 py-2 px-3 rounded-xl bg-[#0E1B2E] hover:bg-primary-container text-white text-xs font-bold text-center transition shadow-xs cursor-pointer">
                                <span>{{ $isAr ? 'تصفح مخزون المحل' : 'Visit Storefront' }}</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full p-8 text-center rounded-2xl bg-surface-container-lowest border border-outline-variant/30">
                        <p class="text-xs text-on-surface-variant">{{ $isAr ? 'جاري توثيق المتاجر في هذا الشارع.' : 'Stores are currently onboarding.' }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB 3 CONTENT: Specialized Categories -->
    @if($activeTab === 'categories')
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach($districtCategories as $cat)
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'products', 'category' => $cat->slug]) }}"
                   class="p-4 rounded-2xl bg-surface-container-lowest border border-outline-variant/30 hover:border-[#E89725] text-center space-y-2 transition shadow-xs hover:shadow-md group">
                    <div class="w-12 h-12 mx-auto rounded-xl bg-surface-container-low flex items-center justify-center text-primary group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-2xl text-[#E89725]">category</span>
                    </div>
                    <div class="font-bold text-xs text-on-surface group-hover:text-[#E89725] transition">
                        {{ $isAr ? $cat->name_ar : ($cat->name_en ?? $cat->name) }}
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
