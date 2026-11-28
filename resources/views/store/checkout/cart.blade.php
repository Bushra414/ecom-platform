@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'سلة التسوق — شعبياتي' : 'Shopping Cart — Shaabyati')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $stores = $cartSummary['stores'];
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Header & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-outline-variant/30">
        <div>
            <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1.5">
                <a href="{{ route($lp.'store.index') }}" class="hover:text-primary font-semibold">{{ $isAr ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <span class="text-on-surface font-semibold">{{ $isAr ? 'سلة التسوق' : 'Shopping Cart' }}</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0E1B2E]">
                {{ $isAr ? 'سلة التسوق' : 'Shopping Cart' }}
                @if($cartSummary['item_count'] > 0)
                    <span class="text-base font-bold text-[#E89725] ms-2">
                        ({{ $cartSummary['item_count'] }} {{ $isAr ? 'قطعة' : Str::plural('item', $cartSummary['item_count']) }})
                    </span>
                @endif
            </h1>
        </div>

        @if($stores->isNotEmpty())
            <form method="POST" action="{{ route($lp.'cart.clear') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold transition cursor-pointer">
                    <span class="material-symbols-outlined text-base">delete_sweep</span>
                    <span>{{ $isAr ? 'إفراغ السلة' : 'Clear Cart' }}</span>
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-2">
            <span class="material-symbols-outlined text-rose-600">error</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <p class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-rose-600">warning</span>
                    <span>{{ $error }}</span>
                </p>
            @endforeach
        </div>
    @endif

    @if($stores->isEmpty())
        <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-12 text-center shadow-sm space-y-5">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#0E1B2E]/5 flex items-center justify-center text-[#E89725]">
                <span class="material-symbols-outlined text-4xl">shopping_cart</span>
            </div>
            <div class="space-y-2 max-w-md mx-auto">
                <h2 class="text-xl font-bold text-[#0E1B2E]">
                    {{ $isAr ? 'سلة التسوق فارغة حالياً' : 'Your shopping cart is empty' }}
                </h2>
                <p class="text-sm text-on-surface-variant">
                    {{ $isAr ? 'استكشف آلاف العروض من المتاجر الموثقة في أشهر الأسواق التجارية بمصر.' : 'Discover live merchant offers across Egypt\'s top commercial districts and markets.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <a href="{{ route($lp.'store.index') }}" class="px-6 py-3 rounded-xl bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] font-bold text-sm transition shadow-sm">
                    {{ $isAr ? 'تصفح العروض الآن' : 'Explore Marketplace' }}
                </a>
                <a href="{{ route($lp.'shops.index') }}" class="px-6 py-3 rounded-xl border border-outline-variant/50 text-[#0E1B2E] hover:bg-surface-container-low font-bold text-sm transition">
                    {{ $isAr ? 'تصفح المحلات' : 'Browse Stores' }}
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Multi-Store Cart Groups -->
            <div class="lg:col-span-8 space-y-5">
                @foreach($stores as $storeGroup)
                    @php
                        $storeObj = $storeGroup['store'];
                        $storeTitle = $isAr ? $storeGroup['store_name_ar'] : $storeGroup['store_name_en'];
                        $marketTitle = $isAr ? $storeGroup['market_name_ar'] : $storeGroup['market_name_en'];
                    @endphp
                    <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl overflow-hidden shadow-sm">
                        <div class="bg-[#0E1B2E] text-white px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-[#E89725]/20 text-[#E89725] flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-xl">storefront</span>
                                </div>
                                <div>
                                    @if($storeObj && $storeObj->slug)
                                        <a href="{{ route($lp.'shops.show', $storeObj->slug) }}" class="font-bold text-sm hover:text-[#E89725] transition flex items-center gap-1.5">
                                            <span>{{ $storeTitle }}</span>
                                            <span class="material-symbols-outlined text-xs">open_in_new</span>
                                        </a>
                                    @else
                                        <span class="font-bold text-sm">{{ $storeTitle }}</span>
                                    @endif
                                    @if($marketTitle)
                                        <div class="flex items-center gap-1 text-xs text-slate-300 mt-0.5">
                                            <span class="material-symbols-outlined text-xs text-[#E89725]">location_city</span>
                                            @if($storeObj?->market?->slug)
                                                <a href="{{ route($lp.'districts.show', $storeObj->market->slug) }}" class="text-[#8B9EB7] hover:text-[#E89725] underline">
                                                    {{ $marketTitle }}
                                                </a>
                                            @else
                                                <span>{{ $marketTitle }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <span class="text-xs font-bold px-3 py-1 rounded-full bg-white/10 text-slate-100">
                                {{ $isAr ? 'إجمالي المتجر:' : 'Store Subtotal:' }}
                                <span class="text-[#E89725] ms-1">EGP {{ number_format($storeGroup['subtotal'], 2) }}</span>
                            </span>
                        </div>

                        <div class="divide-y divide-outline-variant/20">
                            @foreach($storeGroup['items'] as $item)
                                @php
                                    $cartItem = $item['cart_item'];
                                    $listing = $item['listing'];
                                    $product = $item['product'];
                                    $productName = $product
                                        ? ($isAr ? ($product->name_ar ?: $product->name_en) : ($product->name_en ?: $product->name_ar))
                                        : ($isAr ? 'منتج غير متاح' : 'Unavailable Product');
                                    $firstListingMedia = $listing?->media?->first();
                                    $mediaUrl = $firstListingMedia
                                        ? \App\Services\ProductImageResolver::resolveVariant($firstListingMedia->object_key, 'thumbnail', $firstListingMedia->variants)
                                        : $product?->primary_image_url;
                                @endphp
                                <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $item['has_issue'] ? 'bg-rose-50/50' : '' }}">
                                    <div class="flex items-start gap-4 min-w-0 flex-1">
                                        <div class="w-20 h-20 rounded-2xl bg-surface-container-low border border-outline-variant/20 flex items-center justify-center overflow-hidden shrink-0">
                                            @if($mediaUrl)
                                                <img src="{{ $mediaUrl }}" alt="{{ $productName }}" class="w-full h-full object-cover">
                                            @else
                                                <span class="material-symbols-outlined text-3xl text-outline">inventory_2</span>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1 space-y-1">
                                            @if($product)
                                                <a href="{{ route($lp.'products.show', $product->url_slug) }}" class="font-bold text-sm sm:text-base text-[#0E1B2E] hover:text-[#E89725] transition line-clamp-2">
                                                    {{ $productName }}
                                                </a>
                                            @else
                                                <p class="font-bold text-sm text-[#0E1B2E]">{{ $productName }}</p>
                                            @endif

                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-on-surface-variant">
                                                @php $selColor = $item['selected_color'] ?? $cartItem->selected_color; @endphp
                                                @if(!empty($selColor) && (!empty($selColor['name']) || !empty($selColor['hex'])))
                                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-surface-container-low text-on-surface font-semibold text-[11px] border border-outline-variant/30">
                                                        @if(!empty($selColor['hex']))
                                                            <span class="w-3 h-3 rounded-full border border-black/10 shadow-xs" style="background-color: {{ $selColor['hex'] }}"></span>
                                                        @endif
                                                        <span>{{ $selColor['name'] ?? '' }}</span>
                                                    </span>
                                                @endif
                                                @if($listing?->variant?->variant_name)
                                                    <span>{{ $listing->variant->variant_name }}</span>
                                                @endif
                                                @if($listing?->condition)
                                                    <span class="px-2 py-0.5 rounded bg-surface-container-low text-on-surface font-semibold uppercase text-[10px]">
                                                        {{ $listing->condition }}
                                                    </span>
                                                @endif
                                                <span class="font-semibold text-[#0E1B2E]">
                                                    {{ number_format($item['unit_price'], 2) }} {{ $cartSummary['currency'] }}
                                                </span>
                                            </div>

                                            @if($item['price_changed'])
                                                <p class="text-xs font-semibold text-amber-700 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-sm">info</span>
                                                    <span>
                                                        {{ $isAr ? 'تم تحديث السعر من' : 'Price updated from' }}
                                                        {{ number_format($item['snapshot_price'], 2) }} {{ $cartSummary['currency'] }}
                                                    </span>
                                                </p>
                                            @endif

                                            @if($item['has_issue'])
                                                <p class="text-xs font-bold text-rose-600 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-sm">warning</span>
                                                    <span>{{ $item['issue_message'] }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                                        <!-- Quantity Form -->
                                        <form method="POST" action="{{ route($lp.'cart.items.update', $cartItem->id) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <label for="qty-{{ $cartItem->id }}" class="sr-only">{{ $isAr ? 'الكمية' : 'Quantity' }}</label>
                                            <input id="qty-{{ $cartItem->id }}" type="number" name="quantity" min="0" max="{{ max($item['stock_available'], $item['quantity']) }}" value="{{ $item['quantity'] }}"
                                                   class="w-16 rounded-xl border-outline-variant/50 text-center text-sm font-bold text-[#0E1B2E] focus:ring-[#E89725] focus:border-[#E89725]">
                                            <button type="submit" class="px-3 py-2 rounded-xl bg-surface-container-low hover:bg-[#0E1B2E] hover:text-white text-xs font-bold text-[#0E1B2E] transition cursor-pointer">
                                                {{ $isAr ? 'تحديث' : 'Update' }}
                                            </button>
                                        </form>

                                        <div class="text-end min-w-[90px]">
                                            <p class="font-extrabold text-sm sm:text-base text-[#0E1B2E]">
                                                {{ number_format($item['line_total'], 2) }} <span class="text-xs font-normal">{{ $cartSummary['currency'] }}</span>
                                            </p>
                                        </div>

                                        <!-- Remove Item -->
                                        <form method="POST" action="{{ route($lp.'cart.items.destroy', $cartItem->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 rounded-xl text-on-surface-variant hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer" aria-label="{{ $isAr ? 'حذف' : 'Remove item' }}">
                                                <span class="material-symbols-outlined text-xl">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Cart Summary Column -->
            <div class="lg:col-span-4 bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-6 shadow-sm space-y-5 lg:sticky lg:top-24">
                <h2 class="text-lg font-extrabold text-[#0E1B2E] pb-3 border-b border-outline-variant/20">
                    {{ $isAr ? 'ملخص سلة التسوق' : 'Cart Summary' }}
                </h2>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-on-surface-variant">{{ $isAr ? 'عدد المتاجر' : 'Merchant Shipments' }}</span>
                        <span class="font-bold text-[#0E1B2E]">{{ $stores->count() }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-on-surface-variant">{{ $isAr ? 'إجمالي المنتجات' : 'Items Subtotal' }}</span>
                        <span class="font-bold text-[#0E1B2E]">{{ $cartSummary['currency'] }} {{ number_format($cartSummary['subtotal'], 2) }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 text-xs text-on-surface-variant pt-2 border-t border-outline-variant/20">
                        <span class="material-symbols-outlined text-base text-[#E89725] shrink-0">local_shipping</span>
                        <span>
                            {{ $isAr
                                ? 'يتم احتساب رسوم التوصيل حسب المسافة عند إتمام الطلب، أو مجاناً عند اختيار الاستلام من المتجر.'
                                : 'Exact distance delivery fees (or free Store Pickup counter selection) are calculated at checkout.' }}
                        </span>
                    </div>
                </div>

                @if($cartSummary['has_blocking_issues'])
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 font-semibold">
                        {{ $isAr
                            ? 'يرجى تعديل الكميات أو حذف الأصناف غير المتوفرة قبل إتمام الطلب.'
                            : 'Please adjust quantities or remove unavailable items before proceeding to checkout.' }}
                    </div>
                    <span class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm bg-gray-200 text-gray-500 flex items-center justify-center gap-2 cursor-not-allowed">
                        <span>{{ $isAr ? 'المتابعة لإتمام الطلب' : 'Proceed to Checkout' }}</span>
                    </span>
                @else
                    <a href="{{ route($lp.'checkout.index') }}"
                       class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center justify-center gap-2">
                        <span>{{ $isAr ? 'المتابعة لإتمام الطلب' : 'Proceed to Checkout' }}</span>
                        <span class="material-symbols-outlined text-lg rtl-flip">arrow_forward</span>
                    </a>
                @endif

                <a href="{{ route($lp.'store.index') }}" class="block text-center text-xs font-bold text-on-surface-variant hover:text-[#0E1B2E] transition">
                    {{ $isAr ? 'مواصلة التسوق' : 'Continue Shopping' }}
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
