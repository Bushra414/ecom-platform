@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $storeName = $isAr ? $store->name_ar : ($store->name_en ?? $store->name_ar);
    $districtName = $isAr ? ($store->market?->name_ar ?? 'شارع عبد العزيز') : ($store->market?->name_en ?? $store->market?->name_ar ?? 'Commercial District');
    $currentSort = $activeFilters['sort'] ?? 'featured';
@endphp

@section('title', $storeName . ' — ' . ($isAr ? 'المتجر المعتمد | شعبياتي' : 'Storefront | Shaabyati'))

@section('content')
<div class="max-w-[1440px] mx-auto px-gutter-desktop py-space-md space-y-8">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $isAr ? 'دليل المحلات' : 'Shop Directory', 'url' => route($lp.'shops.index')],
            ['label' => $storeName, 'url' => '']
        ]
    ])

    <!-- Dedicated Store Profile Header Card -->
    <div class="p-8 sm:p-10 rounded-3xl bg-[#0E1B2E] text-white border border-[#1e3557] shadow-md flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative overflow-hidden">
        <div class="flex items-start gap-5 relative z-10">
            <div class="w-20 h-20 rounded-2xl bg-[#132238] border border-white/20 text-[#E89725] text-2xl font-black flex items-center justify-center shrink-0 shadow-inner">
                {{ strtoupper(substr($storeName, 0, 2)) }}
            </div>
            <div class="space-y-2">
                <div class="flex items-center gap-2 flex-wrap">
                    @if($store->status === \App\Modules\Stores\Enums\StoreStatus::Inactive)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                            {{ $isAr ? 'متوقف مؤقتاً' : 'Temporarily Closed' }}
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">verified</span>
                            <span>{{ $isAr ? 'محل معتمد وموثق' : 'Verified Merchant' }}</span>
                        </span>
                    @endif

                    @if($store->market)
                        <a href="{{ route($lp.'districts.show', ['slug' => $store->market->slug]) }}"
                           class="text-xs font-bold text-[#E89725] bg-[#E89725]/15 px-2.5 py-0.5 rounded-lg hover:bg-[#E89725]/30 transition flex items-center gap-1"
                           title="{{ $isAr ? 'عرض كل محلات هذا السوق التجاري' : 'View all stores in this district' }}">
                            <span class="material-symbols-outlined text-xs">location_city</span>
                            <span>{{ $districtName }}</span>
                        </a>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">{{ $storeName }}</h1>

                <p class="text-xs text-[#8B9EB7] flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm text-[#E89725]">location_on</span>
                    <span>{{ $store->location?->address_text ?? ($districtName . ($isAr ? '، القاهرة' : ', Cairo')) }}</span>
                </p>

                @if($store->description)
                    <p class="text-xs text-slate-300 max-w-xl line-clamp-2 leading-relaxed pt-1">
                        {{ $store->description }}
                    </p>
                @endif
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 self-stretch md:self-center shrink-0 relative z-10">
            @if($store->location?->latitude && $store->location?->longitude)
                <a href="https://www.google.com/maps/search/?api=1&query={{ $store->location->latitude }},{{ $store->location->longitude }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2.5 rounded-xl font-bold text-xs bg-white/10 hover:bg-white/20 text-white transition flex items-center justify-center gap-1.5 border border-white/10 cursor-pointer"
                   title="{{ $isAr ? 'فتح الموقع في خرائط Google' : 'Open in Google Maps' }}">
                    <span class="material-symbols-outlined text-sm text-[#E89725]">map</span>
                    <span>{{ $isAr ? 'الاتجاهات في الخريطة' : 'Google Maps' }}</span>
                </a>
            @endif

            <a href="{{ route($lp.'shops.index') }}"
               class="px-4 py-2.5 rounded-xl font-bold text-xs bg-white/10 hover:bg-white/20 text-white transition flex items-center justify-center gap-1.5 border border-white/10">
                <span class="material-symbols-outlined text-sm">store</span>
                <span>{{ $isAr ? 'دليل المحلات' : 'All Shops' }}</span>
            </a>

            <a href="{{ route($lp.'shopping_mode.reset') }}"
               class="px-4 py-2.5 rounded-xl font-bold text-xs bg-[#E89725]/20 hover:bg-[#E89725]/30 text-[#E89725] transition flex items-center justify-center gap-1 border border-[#E89725]/40"
               title="{{ $isAr ? 'العودة للتسوق العام' : 'Exit to General Shopping' }}">
                <span>✕</span>
                <span>{{ $isAr ? 'التسوق العام' : 'General Shopping' }}</span>
            </a>
        </div>
    </div>

    @if($store->status === \App\Modules\Stores\Enums\StoreStatus::Inactive)
        <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-800 dark:text-amber-300 text-xs flex items-center gap-3">
            <span class="material-symbols-outlined text-xl text-amber-500">info</span>
            <div>
                <p class="font-bold">{{ $isAr ? 'هذا المتجر متوقف مؤقتاً عن استقبال الطلبات الجديدة.' : 'This store is temporarily paused and cannot accept new orders right now.' }}</p>
                <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-0.5">
                    {{ $isAr ? 'يمكنك تصفح المعروضات أو العودة إلى التسوق العام.' : 'You can browse products or return to general shopping.' }}
                </p>
            </div>
        </div>
    @endif

    <!-- In-Store Shopping Controls & Search -->
    <div class="p-4 rounded-2xl bg-surface-container-lowest border border-outline-variant/30 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
        <form method="GET" class="flex-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 rtl:left-auto rtl:right-0 ps-3 flex items-center text-outline pointer-events-none">
                    <span class="material-symbols-outlined text-lg">search</span>
                </span>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="{{ $isAr ? 'ابحث داخل مخزون ' . $storeName . '...' : 'Search within ' . $storeName . ' catalog...' }}"
                       class="w-full ps-9 pe-3 py-2 text-xs rounded-xl border border-outline-variant/40 bg-surface-container-low text-on-surface focus:outline-none focus:border-primary">
            </div>

            @if(isset($storeCategories) && $storeCategories->isNotEmpty())
                <select name="category" onchange="this.form.submit()"
                        class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-3 py-2 text-on-surface font-semibold focus:outline-none">
                    <option value="">{{ $isAr ? 'كل أقسام المحل' : 'All Store Categories' }}</option>
                    @foreach($storeCategories as $cat)
                        <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                            {{ $isAr ? $cat->name_ar : ($cat->name_en ?? $cat->name) }}
                        </option>
                    @endforeach
                </select>
            @endif

            <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-primary-container transition cursor-pointer">
                {{ $isAr ? 'بحث' : 'Search' }}
            </button>
            @if(request('q') || request('category'))
                <a href="{{ route($lp.'shops.show', ['slug' => $store->slug]) }}" class="text-xs font-bold text-rose-500 hover:underline px-2 flex items-center">
                    {{ $isAr ? 'إلغاء' : 'Clear' }}
                </a>
            @endif
        </form>

        <!-- Sort Control -->
        <form method="GET" class="flex items-center gap-1.5 shrink-0">
            @if(request('q')) <input type="hidden" name="q" value="{{ request('q') }}"> @endif
            @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif

            <label for="store-sort" class="text-xs text-on-surface-variant font-medium">{{ $isAr ? 'الترتيب:' : 'Sort:' }}</label>
            <select id="store-sort" name="sort" onchange="this.form.submit()"
                    class="text-xs bg-surface-container-low border border-outline-variant/40 rounded-xl px-2.5 py-1.5 text-on-surface font-semibold focus:outline-none">
                <option value="featured" {{ $currentSort === 'featured' ? 'selected' : '' }}>{{ $isAr ? 'الأكثر تميزاً' : 'Featured' }}</option>
                <option value="price_asc" {{ $currentSort === 'price_asc' ? 'selected' : '' }}>{{ $isAr ? 'الأقل سعراً' : 'Price: Low to High' }}</option>
                <option value="price_desc" {{ $currentSort === 'price_desc' ? 'selected' : '' }}>{{ $isAr ? 'الأعلى سعراً' : 'Price: High to Low' }}</option>
                <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>{{ $isAr ? 'الأحدث' : 'Newest' }}</option>
            </select>
        </form>
    </div>

    <!-- Store Catalog Listings -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-extrabold text-[#0E1B2E]">
                    {{ $isAr ? 'عروض ومخزون المحل المتاحة للشراء' : 'Available Offers in this Store' }}
                </h2>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    {{ $isAr ? 'تصفح منتجات هذا المحل حصراً دون خلط مع أي تاجر آخر.' : 'Products fulfilled exclusively by this verified store counter.' }}
                </p>
            </div>
            <span class="text-xs text-[#E89725] bg-[#E89725]/10 px-3 py-1 rounded-xl font-bold">
                {{ $listings->total() }} {{ $isAr ? 'عرض متاح' : 'Offers' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @forelse($listings as $listing)
                @php
                    $prod = $listing->variant?->product;
                    $pTitle = $isAr ? ($prod?->name_ar ?? 'منتج') : ($prod?->name_en ?? $prod?->name_ar ?? 'Product');
                    $bName = $prod?->brand?->name ?? 'Shaabyati';
                    $isWished = in_array($prod?->id, $wishlistedProductIds ?? [], true);
                @endphp
                <div class="p-5 rounded-3xl bg-surface-container-lowest border border-outline-variant/30 hover:border-[#E89725] transition-all flex flex-col justify-between group shadow-sm hover:shadow-lg">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-primary uppercase text-[11px]">{{ $bName }}</span>
                            <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-2 py-0.5 rounded">
                                {{ $listing->stock_quantity }} {{ $isAr ? 'قطعة بالفرع' : 'in stock' }}
                            </span>
                        </div>

                        <!-- Visual Initial Box -->
                        <div class="aspect-square rounded-2xl bg-surface-container-low flex items-center justify-center p-3 overflow-hidden group-hover:scale-102 transition-transform">
                            <span class="text-3xl font-black text-[#E89725]/60">
                                {{ strtoupper(substr($bName, 0, 2)) }}
                            </span>
                        </div>

                        <h3 class="text-sm font-bold text-on-surface line-clamp-2 group-hover:text-primary transition" title="{{ $pTitle }}">
                            @if($prod)
                                <a href="{{ route($lp.'products.show', ['slug' => $prod->url_slug, 'store' => $store->slug]) }}">
                                    {{ $pTitle }}
                                </a>
                            @else
                                {{ $pTitle }}
                            @endif
                        </h3>
                    </div>

                    <div class="mt-4 pt-3 border-t border-surface-container space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-base font-extrabold text-[#E89725]">
                                {{ number_format($listing->price, 2) }} <span class="text-xs font-normal text-on-surface-variant">{{ $listing->currency }}</span>
                            </div>

                            @if($prod)
                                <form method="POST" action="{{ route($lp.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lp.'login') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $prod->public_id }}">
                                    <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                                    <button type="submit" aria-pressed="{{ $isWished ? 'true' : 'false' }}"
                                            class="p-1.5 rounded-lg border border-outline-variant/40 {{ $isWished ? 'text-rose-500' : 'text-outline hover:text-rose-500' }} transition cursor-pointer"
                                            title="{{ $isAr ? 'حفظ في المفضلة' : 'Save to Wishlist' }}">
                                        <span class="material-symbols-outlined text-base" style="{{ $isWished ? "font-variation-settings: 'FILL' 1;" : '' }}">favorite</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <!-- Add to Cart Form -->
                        <form method="POST" action="{{ route($lp.'cart.items.store') }}" data-ajax-cart-form>
                            @csrf
                            <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit"
                                    class="w-full px-3 py-2 rounded-xl text-xs font-bold bg-[#E89725] text-[#0E1B2E] hover:bg-[#f5a438] transition flex items-center justify-center gap-1 cursor-pointer shadow-xs">
                                <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                <span>{{ $isAr ? 'إضافة إلى السلة' : 'Add to Cart' }}</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-full p-12 text-center rounded-3xl bg-surface-container-lowest border border-outline-variant/30 space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-full bg-surface-container flex items-center justify-center text-outline">
                        <span class="material-symbols-outlined text-3xl">inventory_2</span>
                    </div>
                    <h3 class="text-base font-bold text-on-surface">{{ $isAr ? 'لا توجد منتجات تطابق البحث في هذا المحل حالياً' : 'No products match your search in this store' }}</h3>
                    <a href="{{ route($lp.'shops.show', ['slug' => $store->slug]) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#E89725] hover:underline">
                        <span>{{ $isAr ? 'إعادة ضبط البحث' : 'Reset Store Search' }}</span>
                    </a>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-4">
            {{ $listings->links() }}
        </div>
    </div>
</div>
@endsection
