@extends('store.layout.app')

@php
    $isArabic = app()->getLocale() === 'ar';
    $localePrefix = $isArabic ? 'ar.' : '';
    $productTitle = $product->name;
    $brandName = $product->brand?->name ?? '';

    $bestOffer = $preferredOffer ?? $offers->first();
    $colorOptions = isset($colorAvailability) && $colorAvailability->isNotEmpty()
        ? $colorAvailability->values()
        : collect();

    if ($colorOptions->isEmpty() && ! empty($product->colors) && is_array($product->colors)) {
        $colorOptions = collect($product->colors)->map(function ($colorItem) use ($bestOffer) {
            $stock = isset($colorItem['stock']) ? (int) $colorItem['stock'] : ($bestOffer?->stock_quantity ?? 0);
            return [
                'name' => is_array($colorItem) ? ($colorItem['name'] ?? 'Standard') : 'Standard',
                'hex' => is_array($colorItem) ? ($colorItem['hex'] ?? '#1E293B') : '#1E293B',
                'stock' => $stock,
                'in_stock' => $stock > 0,
                'listing_id' => $bestOffer?->public_id,
            ];
        })->filter(fn ($colorItem) => ! empty($colorItem['hex']))->values();
    }

    if ($colorOptions->isEmpty() && $product->variants->isNotEmpty()) {
        $colorOptions = $product->variants
            ->filter(fn ($variant) => ! empty($variant->color_hex))
            ->unique('color_hex')
            ->map(function ($variant) use ($bestOffer) {
                $stock = $bestOffer?->stock_quantity ?? 0;
                return [
                    'name' => $variant->color_name ?? 'Standard',
                    'hex' => $variant->color_hex,
                    'stock' => $stock,
                    'in_stock' => $stock > 0,
                    'listing_id' => $bestOffer?->public_id,
                ];
            })->values();
    }

    $initialColor = $colorOptions->firstWhere('in_stock', true) ?? $colorOptions->first();

    // Media resolution
    $allMediaItems = $offers->pluck('media')->flatten()->unique('object_key')->filter()->values();
    $firstMediaItem = $bestOffer?->media?->first() ?? $allMediaItems->first();
    $primaryMedia = $firstMediaItem
        ? \App\Services\ProductImageResolver::resolveVariant($firstMediaItem->object_key, 'detail', $firstMediaItem->variants)
        : $product->primary_image_url;
    $primarySrcset = $firstMediaItem
        ? \App\Services\ProductImageResolver::resolveSrcset($firstMediaItem->object_key, $firstMediaItem->variants)
        : '';
    $primaryZoomUrl = $firstMediaItem
        ? \App\Services\ProductImageResolver::resolveVariant($firstMediaItem->object_key, 'zoom', $firstMediaItem->variants)
        : $primaryMedia;

    // Review metrics
    $reviewsPaginator = $reviewSummary['reviews'];
    $totalReviewsCount = (int) ($reviewSummary['total_reviews'] ?? 0);
    $averageRating = (float) ($reviewSummary['average_rating'] ?? 0.0);
    $distribution = $reviewSummary['distribution'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

    // Pricing metrics
    $effectivePrice = $bestOffer ? (float) ($bestOffer->effective_price ?? $bestOffer->price ?? 0) : 0;
    $originalPrice = $bestOffer ? (float) ($bestOffer->price ?? 0) : 0;
    $discountPercentage = (int) ($bestOffer->discount_percentage ?? 0);
    $currency = $bestOffer->currency ?? 'EGP';

    // Concise key spec strip (e.g. "64GB | 5200mAh")
    $quickSpecs = $product->attributeValues
        ->take(2)
        ->map(fn ($av) => trim((string) $av->display_value))
        ->filter()
        ->values();

    // Delivery estimate window
    $deliveryDateLabel = now()->addDays(2)->translatedFormat('j M');
    $otherOffersCount = max(0, $offers->count() - ($bestOffer ? 1 : 0));
    $isInitiallyAvailable = ! $colorOptions->isNotEmpty() || ! empty($initialColor['in_stock']);
@endphp

@section('title', $productTitle . ' — ' . ($isArabic ? 'شعبياتي' : 'Shaabyati'))

@section('content')
<div class="bg-white border-b border-slate-100">
    <div class="max-w-[1440px] mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-6">

        <!-- Breadcrumb Bar -->
        <nav class="flex items-center gap-1.5 text-[11px] sm:text-xs text-slate-500 flex-wrap" aria-label="Breadcrumb">
            <a href="{{ route($localePrefix.'store.index') }}" class="hover:text-[#091426] transition-colors">
                {{ $isArabic ? 'الرئيسية' : 'Home' }}
            </a>
            @if($product->primaryCategory)
                @if($product->primaryCategory->parent)
                    <span class="material-symbols-outlined text-[14px] text-slate-400 rtl-flip">chevron_right</span>
                    <a href="{{ route($localePrefix.'categories.show', ['category' => $product->primaryCategory->parent->slug]) }}" class="hover:text-[#091426] transition-colors">
                        {{ $product->primaryCategory->parent->name }}
                    </a>
                    <span class="material-symbols-outlined text-[14px] text-slate-400 rtl-flip">chevron_right</span>
                    <a href="{{ route($localePrefix.'categories.subcategory', ['category' => $product->primaryCategory->parent->slug, 'subcategory' => $product->primaryCategory->slug]) }}" class="hover:text-[#091426] transition-colors">
                        {{ $product->primaryCategory->name }}
                    </a>
                @else
                    <span class="material-symbols-outlined text-[14px] text-slate-400 rtl-flip">chevron_right</span>
                    <a href="{{ route($localePrefix.'categories.show', ['category' => $product->primaryCategory->slug]) }}" class="hover:text-[#091426] transition-colors">
                        {{ $product->primaryCategory->name }}
                    </a>
                @endif
            @endif
            <span class="material-symbols-outlined text-[14px] text-slate-400 rtl-flip">chevron_right</span>
            <span class="text-slate-900 font-semibold truncate max-w-xs sm:max-w-md">{{ $productTitle }}</span>
        </nav>

        <!-- Context Banner (Store / District Shopping Mode) -->
        @if(! empty($contextStore))
            <div class="px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs flex items-center justify-between text-emerald-900">
                <span class="flex items-center gap-2 font-bold">
                    <span class="material-symbols-outlined text-base text-emerald-700">storefront</span>
                    <span>{{ $isArabic ? 'عرض مخصص من متجر: ' . $contextStore->name : 'Offer from store: ' . $contextStore->name }}</span>
                </span>
                <a href="{{ route($localePrefix.'shops.show', ['slug' => $contextStore->slug]) }}" class="underline font-bold text-emerald-700 hover:text-emerald-900">
                    {{ $isArabic ? 'العودة للمتجر' : 'Back to Store' }}
                </a>
            </div>
        @elseif(! empty($contextDistrict))
            <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs flex items-center justify-between text-amber-950">
                <span class="flex items-center gap-2 font-bold">
                    <span class="material-symbols-outlined text-base text-amber-700">location_city</span>
                    <span>{{ $isArabic ? 'عروض سوق: ' . $contextDistrict->name : 'District offers in: ' . $contextDistrict->name }}</span>
                </span>
                <a href="{{ route($localePrefix.'districts.show', ['slug' => $contextDistrict->slug]) }}" class="underline font-bold text-amber-800 hover:text-amber-950">
                    {{ $isArabic ? 'العودة للسوق' : 'Back to District' }}
                </a>
            </div>
        @endif

        <!-- =============================================================== -->
        <!-- NOON-STYLE 3-COLUMN DESKTOP PDP GRID                            -->
        <!-- =============================================================== -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 xl:gap-8 items-start">

            <!-- COLUMN 1: STICKY VERTICAL-THUMBNAIL MEDIA GALLERY (5 Cols) -->
            <div class="lg:col-span-5 lg:sticky lg:top-28 space-y-3">
                <div class="flex flex-col-reverse sm:flex-row gap-3 items-stretch">
                    <!-- Vertical Thumbnail Strip (Desktop) / Horizontal Strip (Mobile) -->
                    @if($allMediaItems->count() > 1)
                        <div class="flex sm:flex-col gap-2 overflow-x-auto sm:overflow-y-auto sm:max-h-[460px] pb-1 sm:pb-0 shrink-0 no-scrollbar">
                            @foreach($allMediaItems->take(8) as $index => $mediaItem)
                                @php
                                    $thumbUrl = \App\Services\ProductImageResolver::resolveVariant($mediaItem->object_key, 'thumbnail', $mediaItem->variants);
                                    $detailUrl = \App\Services\ProductImageResolver::resolveVariant($mediaItem->object_key, 'detail', $mediaItem->variants);
                                @endphp
                                <button type="button"
                                        data-thumb-url="{{ $detailUrl }}"
                                        class="gallery-thumb-btn w-14 h-14 sm:w-[58px] sm:h-[58px] rounded-xl border bg-[#F7F8FA] p-1.5 overflow-hidden transition-all cursor-pointer shrink-0 {{ $index === 0 ? 'border-[#091426] ring-1 ring-[#091426]' : 'border-slate-200 hover:border-slate-400' }}">
                                    <img src="{{ $thumbUrl }}"
                                         alt="{{ $productTitle }}"
                                         loading="lazy"
                                         class="w-full h-full object-contain mix-blend-multiply"
                                         onerror="this.onerror=null; this.src='{{ \App\Services\ProductImageResolver::defaultPlaceholder() }}';">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <!-- Main Image Stage -->
                    <div class="relative flex-1 bg-[#F7F8FA] rounded-2xl border border-slate-100 flex items-center justify-center p-6 sm:p-8 min-h-[340px] sm:min-h-[440px] aspect-[4/4.3] overflow-hidden group">
                        <!-- Floating Wishlist Heart -->
                        <form method="POST"
                              action="{{ route($localePrefix.'customer.wishlist.toggle') }}"
                              data-ajax-wishlist-form
                              data-login-url="{{ route($localePrefix.'login') }}"
                              class="absolute top-3 end-3 z-10">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->public_id }}">
                            @if($bestOffer)
                                <input type="hidden" name="listing_id" value="{{ $bestOffer->public_id }}">
                            @endif
                            <button type="submit"
                                    aria-label="{{ __('Save to Wishlist') }}"
                                    aria-pressed="{{ ! empty($isWishlisted) ? 'true' : 'false' }}"
                                    class="w-9 h-9 rounded-full bg-white hover:bg-slate-50 border border-slate-200/80 shadow-xs flex items-center justify-center transition-colors cursor-pointer {{ ! empty($isWishlisted) ? 'text-rose-600' : 'text-slate-400 hover:text-rose-600' }}">
                                <span class="material-symbols-outlined text-[19px]" style="{{ ! empty($isWishlisted) ? "font-variation-settings: 'FILL' 1;" : '' }}">favorite</span>
                            </button>
                        </form>

                        @if($primaryMedia)
                            <img id="main-product-image"
                                 src="{{ $primaryMedia }}"
                                 @if(! empty($primarySrcset)) srcset="{{ $primarySrcset }}" sizes="(max-width: 768px) 92vw, 46vw" @endif
                                 data-zoom-url="{{ $primaryZoomUrl }}"
                                 alt="{{ $productTitle }}"
                                 loading="eager"
                                 class="max-h-[380px] max-w-full object-contain mix-blend-multiply transition-transform duration-300 group-hover:scale-105 cursor-zoom-in"
                                 onerror="this.onerror=null; this.src='{{ \App\Services\ProductImageResolver::defaultPlaceholder() }}';">
                            <button type="button"
                                    id="pdp-zoom-trigger"
                                    aria-label="{{ $isArabic ? 'تكبير الصورة' : 'Zoom image' }}"
                                    class="absolute bottom-3 end-3 w-8 h-8 rounded-full bg-white/90 hover:bg-white border border-slate-200 shadow-xs flex items-center justify-center text-slate-600 hover:text-[#091426] transition cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]">zoom_in</span>
                            </button>
                        @else
                            <div class="flex flex-col items-center justify-center gap-2 text-slate-400">
                                <span class="material-symbols-outlined text-6xl">devices</span>
                                <span class="text-sm font-bold uppercase tracking-wider">{{ $brandName ?: 'Shaabyati' }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                @if($product->model)
                    <p class="text-[11px] text-center text-slate-400 font-mono">
                        {{ $isArabic ? 'رقم الموديل:' : 'Model:' }} {{ $product->model }}
                    </p>
                @endif
            </div>

            <!-- COLUMN 2: PRODUCT IDENTITY, VARIANTS, PROMOTIONS & OVERVIEW (4 Cols) -->
            <div class="lg:col-span-4 space-y-4">
                <!-- Brand, Title & Ratings -->
                <div class="space-y-1.5">
                    @if($brandName && $product->brand?->slug)
                        <a href="{{ route($localePrefix.'brands.show', ['slug' => $product->brand->slug]) }}"
                           class="inline-flex items-center gap-0.5 text-xs font-bold text-[#1D4ED8] hover:underline uppercase tracking-wide">
                            <span>{{ $brandName }}</span>
                            <span class="material-symbols-outlined text-[14px] rtl-flip">chevron_right</span>
                        </a>
                    @elseif($brandName)
                        <a href="{{ route($localePrefix.'search.index', ['q' => $brandName]) }}"
                           class="inline-flex items-center gap-0.5 text-xs font-bold text-[#1D4ED8] hover:underline uppercase tracking-wide">
                            <span>{{ $brandName }}</span>
                            <span class="material-symbols-outlined text-[14px] rtl-flip">chevron_right</span>
                        </a>
                    @endif

                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-snug">
                        {{ $productTitle }}
                    </h1>

                    <div class="flex items-center gap-2 flex-wrap pt-0.5">
                        <a href="#customer-reviews" class="inline-flex items-center gap-1 text-xs group">
                            <span class="font-extrabold text-slate-900 tabular-nums">{{ number_format($averageRating, 1) }}</span>
                            <span class="inline-flex items-center text-emerald-600">
                                @for($star = 1; $star <= 5; $star++)
                                    <span class="material-symbols-outlined text-[14px] {{ $star <= round($averageRating) ? 'material-symbols-fill' : 'text-slate-300' }}">star</span>
                                @endfor
                            </span>
                            <span class="text-[#1D4ED8] underline font-semibold group-hover:text-[#091426] tabular-nums">
                                {{ $totalReviewsCount }} {{ $isArabic ? 'تقييم' : Str::plural('Rating', $totalReviewsCount) }}
                            </span>
                        </a>
                    </div>
                </div>

                <!-- Price Block & Quick Specs -->
                @if($bestOffer)
                    <div class="space-y-1.5 pb-2 border-b border-slate-100">
                        <div class="flex items-baseline gap-2 flex-wrap tabular-nums">
                            <span class="text-2xl font-black text-slate-900">
                                <span class="text-xs font-bold text-slate-500">{{ $currency }}</span>
                                {{ number_format($effectivePrice, 2) }}
                            </span>

                            @if($discountPercentage > 0 && $originalPrice > $effectivePrice)
                                <span class="text-sm text-slate-400 line-through">
                                    {{ number_format($originalPrice, 2) }}
                                </span>
                                <span class="text-xs font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                    {{ $discountPercentage }}% {{ $isArabic ? 'خصم' : 'OFF' }}
                                </span>
                            @endif

                            <span class="text-[11px] font-semibold text-emerald-700">
                                {{ $isArabic ? 'شامل الضريبة' : 'VAT Inclusive' }}
                            </span>
                        </div>

                        @if($quickSpecs->isNotEmpty())
                            <p class="text-xs font-semibold text-slate-600">
                                {{ $quickSpecs->implode(' | ') }}
                            </p>
                        @endif
                    </div>

                    <!-- Best Seller / Category Rank Pill -->
                    @if($product->primaryCategory)
                        <a href="{{ $product->primaryCategory->parent
                            ? route($localePrefix.'categories.subcategory', ['category' => $product->primaryCategory->parent->slug, 'subcategory' => $product->primaryCategory->slug])
                            : route($localePrefix.'categories.show', ['category' => $product->primaryCategory->slug]) }}"
                           class="flex items-center justify-between px-3 py-2 rounded-xl border border-slate-200 hover:border-slate-300 bg-white text-xs transition-colors">
                            <span class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 font-extrabold text-[10px] px-2 py-0.5 rounded-full">
                                    <span class="material-symbols-outlined text-[12px]">workspace_premium</span>
                                    {{ $isArabic ? 'الأكثر مبيعاً' : 'Best Seller' }}
                                </span>
                                <span class="text-slate-600">
                                    {{ $isArabic ? 'في' : 'in' }}
                                    <strong class="text-[#1D4ED8] underline">{{ $product->primaryCategory->name }}</strong>
                                </span>
                            </span>
                            <span class="material-symbols-outlined text-base text-slate-400 rtl-flip">chevron_right</span>
                        </a>
                    @endif

                    <!-- Delivery Information Card -->
                    <div class="space-y-1.5">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            {{ $isArabic ? 'معلومات التوصيل' : 'Delivery Information' }}
                        </span>
                        <div class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border border-slate-200 bg-white text-xs">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-1 bg-[#FEA619]/25 text-[#4a2a00] font-extrabold text-[10px] px-2 py-0.5 rounded">
                                    <span class="material-symbols-outlined text-[12px] text-[#D77A0A]">bolt</span>
                                    {{ $isArabic ? 'إكسبرس' : 'express' }}
                                </span>
                                <span class="font-bold text-slate-900">
                                    {{ $isArabic ? "احصل عليه بحلول {$deliveryDateLabel}" : "Get it by {$deliveryDateLabel}" }}
                                </span>
                            </div>
                            <span class="text-[11px] font-bold text-[#D97706] shrink-0 tabular-nums">
                                {{ $isArabic ? 'اطلب خلال 4 س 30 د' : 'Order in 4h 30m' }}
                            </span>
                        </div>
                    </div>

                    <!-- Payment Methods Info (COD & In-Store Cash) -->
                    <div class="space-y-1.5">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            {{ $isArabic ? 'طرق الدفع المتاحة' : 'Accepted Payment Methods' }}
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div class="px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-200/70 text-[11px] text-slate-700 leading-snug flex items-center gap-2">
                                <span class="material-symbols-outlined text-base text-emerald-700 shrink-0">local_atm</span>
                                <span>{{ $isArabic ? 'الدفع نقداً عند الاستلام (COD)' : 'Cash on Delivery (COD)' }}</span>
                            </div>
                            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-700 leading-snug flex items-center gap-2">
                                <span class="material-symbols-outlined text-base text-[#091426] shrink-0">store</span>
                                <span>{{ $isArabic ? 'الدفع نقداً داخل المحل عند الاستلام' : 'Cash at Store Counter on Pickup' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Adaptive Non-Color Variant Selectors (Size, Storage, Edition) -->
                    @if(! empty($variantOptionGroups))
                        <div class="space-y-3 pt-1">
                            @foreach($variantOptionGroups as $groupKey => $group)
                                <div class="space-y-1.5">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        {{ $group['label'] }}
                                    </span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($group['options'] as $optionIndex => $option)
                                            @php $isFirstOption = $optionIndex === array_key_first($group['options']); @endphp
                                            <button type="button"
                                                    data-variant-option-btn
                                                    data-listing-id="{{ $option['listing_id'] }}"
                                                    class="px-3 py-1.5 rounded-lg border text-xs font-bold transition-all cursor-pointer {{ $isFirstOption ? 'border-[#091426] bg-[#091426]/5 text-[#091426] ring-1 ring-[#091426]' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400' }} {{ ! $option['in_stock'] ? 'opacity-50 line-through' : '' }}">
                                                {{ $option['value'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <!-- Color Selector (Swatch Cards) -->
                    @if($colorOptions->isNotEmpty())
                        <div class="space-y-2 pt-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                    {{ $isArabic ? 'اللون:' : 'Color:' }}
                                    <strong id="selected-color-label" class="text-slate-900 ms-1">{{ $initialColor['name'] ?? '' }}</strong>
                                </span>
                                <span id="selected-color-stock-badge"
                                      class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ (! empty($initialColor['in_stock'])) ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ (! empty($initialColor['in_stock'])) ? ($isArabic ? 'متوفر (' . $initialColor['stock'] . ')' : 'In Stock (' . $initialColor['stock'] . ')') : ($isArabic ? 'غير متوفر' : 'Out of Stock') }}
                                </span>
                            </div>

                            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ $isArabic ? 'اختيار لون المنتج' : 'Select product color' }}">
                                @foreach($colorOptions as $colorOption)
                                    @php
                                        $isSelected = $initialColor && $initialColor['hex'] === $colorOption['hex'];
                                        $isColorInStock = ! empty($colorOption['in_stock']);
                                    @endphp
                                    <button type="button"
                                            data-color-btn
                                            data-color-name="{{ $colorOption['name'] }}"
                                            data-color-hex="{{ $colorOption['hex'] }}"
                                            data-color-stock="{{ $colorOption['stock'] }}"
                                            data-color-listing="{{ $colorOption['listing_id'] }}"
                                            data-in-stock="{{ $isColorInStock ? 'true' : 'false' }}"
                                            aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                                            class="color-swatch-btn flex items-center gap-2 px-3 py-2 rounded-xl border text-xs transition-all cursor-pointer {{ $isSelected ? 'border-[#091426] bg-[#091426]/5 ring-1 ring-[#091426]' : 'border-slate-200 bg-white hover:border-slate-400' }} {{ ! $isColorInStock ? 'opacity-55' : '' }}">
                                        <span class="w-4 h-4 rounded-full border border-black/15 shrink-0 relative" style="background-color: {{ $colorOption['hex'] }}">
                                            @if(! $isColorInStock)
                                                <span class="absolute inset-0 flex items-center justify-center text-rose-600 text-[10px] font-bold">×</span>
                                            @endif
                                        </span>
                                        <span class="font-semibold text-slate-800 {{ ! $isColorInStock ? 'line-through text-slate-400' : '' }}">
                                            {{ $colorOption['name'] }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Delivery Subsidy Highlight -->
                    <div class="rounded-2xl bg-gradient-to-r from-[#091426] to-[#132238] text-white p-4 flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="inline-block text-[10px] font-extrabold uppercase tracking-wider text-[#FEA619]">
                                {{ $isArabic ? 'دعم التوصيل من شعبياتي' : 'Shaabyati Delivery Support' }}
                            </span>
                            <p class="text-sm font-extrabold leading-tight">
                                {{ $isArabic ? 'دعم مباشر على رسوم الشحن حسب قيمة الطلب' : 'Platform-subsidized doorstep delivery or free pickup' }}
                            </p>
                        </div>
                        <span class="material-symbols-outlined text-3xl text-[#FEA619] shrink-0">local_shipping</span>
                    </div>

                    <!-- Frequently Bought Together Module -->
                    @include('store.products.partials._frequently-bought-together', [
                        'product' => $product,
                        'bestOffer' => $bestOffer,
                        'primaryMedia' => $primaryMedia,
                        'productTitle' => $productTitle,
                        'relatedAccessories' => $relatedAccessories,
                        'similarProducts' => $similarProducts,
                        'isArabic' => $isArabic,
                        'localePrefix' => $localePrefix,
                    ])
                @endif

                <!-- Product Overview: AI Summary, Description & Highlights, Grouped Specifications -->
                @include('store.products.partials._overview', [
                    'product' => $product,
                    'bestOffer' => $bestOffer,
                    'brandName' => $brandName,
                    'initialColor' => $initialColor,
                    'groupedSpecs' => $groupedSpecs ?? collect(),
                    'isArabic' => $isArabic,
                ])
            </div>

            <!-- COLUMN 3: STICKY BUY-BOX & TRUST SIDEBAR (3 Cols) -->
            <aside class="lg:col-span-3 lg:sticky lg:top-28 space-y-3.5">
                @if($bestOffer)
                    <!-- Seller Card -->
                    <div class="rounded-2xl bg-white border border-slate-200 divide-y divide-slate-100 overflow-hidden">
                        <div class="p-3.5 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-[#091426] text-[#FEA619] flex items-center justify-center font-extrabold text-sm shrink-0">
                                {{ strtoupper(mb_substr($bestOffer->store?->name ?? ($bestOffer->merchant?->display_name ?? 'S'), 0, 2)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] text-slate-500">
                                    {{ $isArabic ? 'يُباع بواسطة' : 'Sold by' }}
                                    @if($bestOffer->store)
                                        <a href="{{ route($localePrefix.'shops.show', ['slug' => $bestOffer->store->slug]) }}"
                                           class="font-extrabold text-[#1D4ED8] hover:underline">
                                            {{ $bestOffer->store->name }}
                                        </a>
                                    @else
                                        <strong class="text-slate-900">{{ $bestOffer->merchant?->display_name }}</strong>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                    <span class="inline-flex items-center gap-0.5 font-bold text-emerald-700">
                                        <span class="material-symbols-outlined text-[12px] material-symbols-fill">star</span>
                                        {{ number_format(max(4.2, $averageRating), 1) }}
                                    </span>
                                    <span>·</span>
                                    <span class="truncate">{{ $bestOffer->store?->market?->name ?? ($isArabic ? 'شارع عبد العزيز' : 'Abdel Aziz Street') }}</span>
                                </div>
                            </div>
                        </div>

                        @if($otherOffersCount > 0)
                            <a href="#other-offers"
                               class="px-3.5 py-2.5 flex items-center justify-between text-xs font-bold text-slate-800 hover:bg-slate-50 transition-colors">
                                <span>
                                    {{ $isArabic ? "{$otherOffersCount} عروض أخرى من بائعين آخرين" : "{$otherOffersCount} offers from other sellers" }}
                                </span>
                                <span class="material-symbols-outlined text-base text-slate-400 rtl-flip">chevron_right</span>
                            </a>
                        @endif
                    </div>

                    <!-- "Know before you buy" Trust Card -->
                    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                        <div class="px-3.5 py-2.5 bg-[#FFFBEB] border-b border-amber-100">
                            <h3 class="text-xs font-extrabold text-slate-900">
                                {{ $isArabic ? 'اعرف قبل الشراء' : 'Know before you buy' }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                {{ $isArabic ? 'تحقق مما يشمله هذا المنتج' : 'Check what is covered with this item' }}
                            </p>
                        </div>

                        <div class="divide-y divide-slate-100 text-xs">
                            <div class="px-3.5 py-2.5 flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-base text-[#1D4ED8] shrink-0">assignment_return</span>
                                <span class="text-slate-700 font-medium flex-1">
                                    {{ $isArabic ? 'استرجاع مجاني خلال 14 يوماً' : 'Free return within 14 days' }}
                                </span>
                            </div>
                            <div class="px-3.5 py-2.5 flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-base text-[#1D4ED8] shrink-0">verified_user</span>
                                <span class="text-slate-700 font-medium flex-1">
                                    {{ $bestOffer->warranty ? ($isArabic ? ($bestOffer->warranty->terms_ar ?: $bestOffer->warranty->terms_en) : ($bestOffer->warranty->terms_en ?: $bestOffer->warranty->terms_ar)) : ($isArabic ? 'ضمان تجاري معتمد' : 'Authorized Commercial Warranty') }}
                                </span>
                            </div>
                            <div class="px-3.5 py-2.5 flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-base text-[#1D4ED8] shrink-0">local_shipping</span>
                                <span class="text-slate-700 font-medium flex-1">
                                    {{ $isArabic ? 'استلام مجاني من المحل أو توصيل منزلي' : 'Free counter pickup or Cash on Delivery' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Quantity + Primary Action Stack -->
                    <div class="rounded-2xl bg-white border border-slate-200 p-3.5 space-y-2.5">
                        <form method="POST" action="{{ route($localePrefix.'cart.items.store') }}" data-ajax-cart-form class="space-y-2.5">
                            @csrf
                            <input type="hidden" name="listing_id" class="input-selected-listing-id" value="{{ $initialColor['listing_id'] ?? $bestOffer->public_id }}">
                            <input type="hidden" name="selected_color[name]" class="input-selected-color-name" value="{{ $initialColor['name'] ?? '' }}">
                            <input type="hidden" name="selected_color[hex]" class="input-selected-color-hex" value="{{ $initialColor['hex'] ?? '' }}">

                            <div class="flex items-center gap-2">
                                <label for="best-offer-qty" class="sr-only">{{ $isArabic ? 'الكمية' : 'Qty' }}</label>
                                <input id="best-offer-qty"
                                       type="number"
                                       name="quantity"
                                       value="1"
                                       min="1"
                                       max="{{ max(1, $initialColor['stock'] ?? $bestOffer->stock_quantity) }}"
                                       class="w-16 h-11 rounded-xl border border-slate-200 bg-[#F7F8FA] text-center text-sm font-extrabold text-slate-900 focus:ring-[#091426] focus:border-[#091426] tabular-nums">

                                <button type="submit"
                                        id="btn-add-to-cart"
                                        {{ ! $isInitiallyAvailable ? 'disabled' : '' }}
                                        class="flex-1 h-11 px-4 rounded-xl font-extrabold text-xs uppercase tracking-wide bg-[#091426] hover:bg-[#132238] disabled:bg-slate-300 disabled:cursor-not-allowed text-white transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer {{ ! $isInitiallyAvailable ? 'opacity-50 cursor-not-allowed' : '' }}">
                                    <span class="material-symbols-outlined text-[18px]">shopping_cart</span>
                                    <span id="btn-add-to-cart-text">
                                        {{ ! $isInitiallyAvailable ? ($isArabic ? 'غير متوفر' : 'Out of Stock') : ($isArabic ? 'أضف إلى السلة' : 'Add to Cart') }}
                                    </span>
                                </button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route($localePrefix.'cart.items.store') }}" data-redirect-on-buy-now="true">
                            @csrf
                            <input type="hidden" name="listing_id" class="input-selected-listing-id" value="{{ $initialColor['listing_id'] ?? $bestOffer->public_id }}">
                            <input type="hidden" name="selected_color[name]" class="input-selected-color-name" value="{{ $initialColor['name'] ?? '' }}">
                            <input type="hidden" name="selected_color[hex]" class="input-selected-color-hex" value="{{ $initialColor['hex'] ?? '' }}">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="redirect_to_checkout" value="1">
                            <button type="submit"
                                    id="btn-buy-now"
                                    {{ ! $isInitiallyAvailable ? 'disabled' : '' }}
                                    class="w-full h-10 px-4 rounded-xl font-extrabold text-xs uppercase tracking-wide bg-[#FEA619] hover:bg-[#f59e0b] disabled:bg-slate-300 disabled:cursor-not-allowed text-[#091426] transition-colors cursor-pointer {{ ! $isInitiallyAvailable ? 'opacity-50 cursor-not-allowed' : '' }}">
                                {{ $isArabic ? 'اشترِ الآن' : 'Buy Now' }}
                            </button>
                        </form>
                    </div>
                @else
                    <div class="rounded-2xl bg-white border border-slate-200 p-6 text-center space-y-3">
                        <p class="text-xs font-semibold text-slate-500">
                            {{ $isArabic ? 'لا توجد عروض أسعار نشطة حالياً لهذا المنتج.' : 'No active store offers currently available for this product.' }}
                        </p>
                        <form method="POST" action="{{ route($localePrefix.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($localePrefix.'login') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->public_id }}">
                            <button type="submit"
                                    aria-pressed="{{ ! empty($isWishlisted) ? 'true' : 'false' }}"
                                    class="w-full py-2.5 px-4 rounded-xl font-bold text-xs border border-slate-200 hover:border-[#091426] text-slate-800 transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                <span class="material-symbols-outlined text-base">favorite</span>
                                <span>{{ $isArabic ? 'متابعة في المفضلة' : 'Save to Wishlist' }}</span>
                            </button>
                        </form>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</div>

<!-- =============================================================== -->
<!-- LOWER FULL-WIDTH SECTIONS: OFFERS, SIMILAR PRODUCTS & REVIEWS   -->
<!-- =============================================================== -->
<div class="max-w-[1440px] mx-auto px-3 sm:px-6 py-8 space-y-10">

    <!-- Other Seller Offers Comparison -->
    @if($offers->count() > 1)
        <section id="other-offers" class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">
                    {{ $isArabic ? 'عروض أخرى من متاجر الشارع التجاري' : 'Other Seller Offers' }}
                </h2>
                <span class="text-xs font-bold text-slate-500 tabular-nums">
                    {{ $offers->count() }} {{ $isArabic ? 'عروض متوفرة' : 'Offers Available' }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @foreach($offers as $offer)
                    @php
                        $offerEffective = (float) ($offer->effective_price ?? $offer->price ?? 0);
                    @endphp
                    <div class="rounded-2xl bg-white border border-slate-200 p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="text-sm font-extrabold text-slate-900 truncate">
                                {{ $offer->store?->name ?? $offer->merchant?->display_name }}
                            </div>
                            <div class="text-[11px] text-slate-500 flex items-center gap-2">
                                <span>{{ $offer->store?->market?->name ?? ($isArabic ? 'شارع عبد العزيز' : 'Abdel Aziz Street') }}</span>
                                <span>·</span>
                                <span class="capitalize">{{ $offer->condition->value ?? $offer->condition }}</span>
                            </div>
                            <div class="text-base font-black text-[#091426] tabular-nums">
                                {{ $offer->currency }} {{ number_format($offerEffective, 2) }}
                            </div>
                        </div>

                        <form method="POST" action="{{ route($localePrefix.'cart.items.store') }}" data-ajax-cart-form class="shrink-0">
                            @csrf
                            <input type="hidden" name="listing_id" value="{{ $offer->public_id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-xl bg-[#091426] hover:bg-[#132238] text-white text-xs font-bold transition-colors cursor-pointer">
                                {{ $isArabic ? 'أضف للسلة' : 'Add to Cart' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Similar Products & Alternatives -->
    @if(isset($similarProducts) && $similarProducts->isNotEmpty())
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">
                        {{ $isArabic ? 'منتجات مشابهة قد تعجبك' : 'Similar Products & Alternatives' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $isArabic ? 'بدائل مقاربة بنفس الفئة من محلات الشارع التجاري.' : 'Comparable items in the same category across verified stores.' }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                @foreach($similarProducts as $similarProduct)
                    @php
                        $similarListing = $similarProduct->variants
                            ->flatMap->listings
                            ->where('status', \App\Modules\Listings\Enums\ListingStatus::Active)
                            ->sortBy('price')
                            ->first();
                        $similarStoreCount = $similarProduct->variants
                            ->flatMap->listings
                            ->where('status', \App\Modules\Listings\Enums\ListingStatus::Active)
                            ->pluck('store_id')
                            ->unique()
                            ->count();
                    @endphp
                    @if($similarListing)
                        @include('store.components.express-product-card', [
                            'listing' => $similarListing,
                            'storeCount' => max(1, $similarStoreCount),
                        ])
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    <!-- Verified Customer Reviews Section -->
    <section id="customer-reviews" class="space-y-5 pt-4 border-t border-slate-200">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">
                    {{ $isArabic ? 'تقييمات المشترين الموثقة' : 'Verified Customer Reviews' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $isArabic ? 'تقييمات حقيقية من عملاء استلموا هذا المنتج من متاجر شعبياتي.' : 'Published only from confirmed, delivered purchases on Shaabyati.' }}
                </p>
            </div>
            <a href="{{ auth()->check() ? route($localePrefix.'customer.reviews.index') : route($localePrefix.'login') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold border border-slate-300 text-slate-800 hover:border-[#091426] hover:bg-[#091426] hover:text-white transition self-start sm:self-auto">
                <span class="material-symbols-outlined text-base">rate_review</span>
                <span>{{ $isArabic ? 'اكتب تقييمك من مشترياتك' : 'Review from My Orders' }}</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 p-5 rounded-2xl bg-white border border-slate-200 space-y-4">
                <div class="flex items-center gap-4">
                    <div class="text-4xl font-black text-slate-900 tabular-nums">{{ number_format($averageRating, 1) }}</div>
                    <div>
                        <div class="flex items-center gap-0.5 text-emerald-600">
                            @for($star = 1; $star <= 5; $star++)
                                <span class="material-symbols-outlined text-base {{ $star <= round($averageRating) ? 'material-symbols-fill' : 'text-slate-300' }}">star</span>
                            @endfor
                        </div>
                        <p class="text-xs text-slate-500 mt-1 tabular-nums">
                            {{ $totalReviewsCount }} {{ $isArabic ? 'تقييم موثق' : Str::plural('verified review', $totalReviewsCount) }}
                        </p>
                    </div>
                </div>

                <div class="space-y-2 pt-3 border-t border-slate-100">
                    @for($star = 5; $star >= 1; $star--)
                        @php
                            $countForStar = (int) ($distribution[$star] ?? 0);
                            $starPct = $totalReviewsCount > 0 ? round(($countForStar / $totalReviewsCount) * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-2 text-xs tabular-nums">
                            <span class="w-8 font-bold text-slate-700">{{ $star }} ★</span>
                            <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $starPct }}%"></div>
                            </div>
                            <span class="w-8 text-end text-slate-400">{{ $countForStar }}</span>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="lg:col-span-8 space-y-3">
                @forelse($reviewsPaginator as $review)
                    <div class="p-5 rounded-2xl bg-white border border-slate-200 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <div class="flex items-center text-emerald-600">
                                    @for($s = 1; $s <= 5; $s++)
                                        <span class="material-symbols-outlined text-base {{ $s <= $review->rating ? 'material-symbols-fill' : 'text-slate-300' }}">star</span>
                                    @endfor
                                </div>
                                @if($review->title)
                                    <h3 class="font-bold text-sm text-slate-900">{{ $review->title }}</h3>
                                @endif
                            </div>
                            @if($review->is_verified_purchase)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ $isArabic ? 'شراء موثق' : 'Verified Purchase' }}
                                </span>
                            @endif
                        </div>

                        @if($review->comment)
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $review->comment }}</p>
                        @endif

                        <div class="text-[11px] text-slate-400 flex flex-wrap items-center gap-2 pt-1">
                            <span class="font-semibold text-slate-700">{{ $review->user?->name ?? ($isArabic ? 'عميل شعبياتي' : 'Shaabyati Shopper') }}</span>
                            @if($review->store)
                                <span>·</span>
                                <span>{{ $review->store->name }}</span>
                            @endif
                            <span>·</span>
                            <span>{{ $review->created_at?->format('M d, Y') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-8 rounded-2xl bg-white border border-slate-200 text-center text-sm text-slate-500">
                        {{ $isArabic ? 'لا توجد تقييمات لهذا المنتج حتى الآن.' : 'No verified customer reviews yet for this product.' }}
                    </div>
                @endforelse

                @if($reviewsPaginator->hasPages())
                    <div class="pt-2">{{ $reviewsPaginator->links() }}</div>
                @endif
            </div>
        </div>
    </section>
</div>

<!-- Image Zoom Lightbox Modal -->
<div id="pdp-zoom-modal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="{{ $productTitle }}">
    <div class="relative max-w-4xl w-full bg-white rounded-2xl p-6 shadow-xl flex items-center justify-center">
        <button type="button" id="pdp-zoom-close" aria-label="{{ $isArabic ? 'إغلاق' : 'Close' }}"
                class="absolute top-3 end-3 w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer">
            <span class="material-symbols-outlined text-lg">close</span>
        </button>
        <img id="pdp-zoom-image" src="" alt="{{ $productTitle }}" class="max-h-[80vh] max-w-full object-contain">
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Vertical Thumbnail Gallery Switcher & Zoom Lightbox
    const mainImage = document.getElementById('main-product-image');
    const zoomTrigger = document.getElementById('pdp-zoom-trigger');
    const zoomModal = document.getElementById('pdp-zoom-modal');
    const zoomImage = document.getElementById('pdp-zoom-image');
    const zoomClose = document.getElementById('pdp-zoom-close');

    function openZoomModal() {
        if (!zoomModal || !zoomImage || !mainImage) return;
        zoomImage.src = mainImage.src;
        zoomModal.classList.remove('hidden');
    }

    if (mainImage) {
        mainImage.addEventListener('click', openZoomModal);
    }
    if (zoomTrigger) {
        zoomTrigger.addEventListener('click', openZoomModal);
    }
    if (zoomClose && zoomModal) {
        zoomClose.addEventListener('click', () => zoomModal.classList.add('hidden'));
        zoomModal.addEventListener('click', (e) => {
            if (e.target === zoomModal) zoomModal.classList.add('hidden');
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') zoomModal.classList.add('hidden');
        });
    }

    const thumbButtons = document.querySelectorAll('.gallery-thumb-btn');
    thumbButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const targetUrl = this.dataset.thumbUrl;
            if (mainImage && targetUrl) {
                mainImage.src = targetUrl;
            }
            thumbButtons.forEach(function (b) {
                b.classList.remove('border-[#091426]', 'ring-1', 'ring-[#091426]');
                b.classList.add('border-slate-200');
            });
            this.classList.remove('border-slate-200');
            this.classList.add('border-[#091426]', 'ring-1', 'ring-[#091426]');
        });
    });

    // 2. Color Swatch Selection
    const colorButtons = document.querySelectorAll('[data-color-btn]');
    const colorLabel = document.getElementById('selected-color-label');
    const colorBadge = document.getElementById('selected-color-stock-badge');
    const nameInputs = document.querySelectorAll('.input-selected-color-name');
    const hexInputs = document.querySelectorAll('.input-selected-color-hex');
    const listingInputs = document.querySelectorAll('.input-selected-listing-id');
    const qtyInput = document.getElementById('best-offer-qty');
    const btnAddToCart = document.getElementById('btn-add-to-cart');
    const btnAddToCartText = document.getElementById('btn-add-to-cart-text');
    const btnBuyNow = document.getElementById('btn-buy-now');

    colorButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const name = this.dataset.colorName;
            const hex = this.dataset.colorHex;
            const stock = parseInt(this.dataset.colorStock, 10) || 0;
            const listingId = this.dataset.colorListing;
            const inStock = this.dataset.inStock === 'true';

            colorButtons.forEach(function (b) {
                b.setAttribute('aria-checked', 'false');
                b.classList.remove('border-[#091426]', 'bg-[#091426]/5', 'ring-1', 'ring-[#091426]');
                b.classList.add('border-slate-200');
            });

            this.setAttribute('aria-checked', 'true');
            this.classList.remove('border-slate-200');
            this.classList.add('border-[#091426]', 'bg-[#091426]/5', 'ring-1', 'ring-[#091426]');

            if (colorLabel) colorLabel.textContent = name;

            if (colorBadge) {
                if (inStock) {
                    colorBadge.textContent = '{{ $isArabic ? "متوفر" : "In Stock" }} (' + stock + ')';
                    colorBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700';
                } else {
                    colorBadge.textContent = '{{ $isArabic ? "غير متوفر" : "Out of Stock" }}';
                    colorBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700';
                }
            }

            nameInputs.forEach(function (input) { input.value = name; });
            hexInputs.forEach(function (input) { input.value = hex; });
            if (listingId) {
                listingInputs.forEach(function (input) { input.value = listingId; });
            }

            if (qtyInput) {
                qtyInput.max = Math.max(1, stock);
                if (parseInt(qtyInput.value, 10) > stock) {
                    qtyInput.value = Math.max(1, stock);
                }
            }

            if (btnAddToCart) {
                btnAddToCart.disabled = !inStock;
                btnAddToCart.classList.toggle('opacity-50', !inStock);
                btnAddToCart.classList.toggle('cursor-not-allowed', !inStock);
                if (btnAddToCartText) {
                    btnAddToCartText.textContent = inStock
                        ? '{{ $isArabic ? "أضف إلى السلة" : "Add to Cart" }}'
                        : '{{ $isArabic ? "غير متوفر" : "Out of Stock" }}';
                }
            }

            if (btnBuyNow) {
                btnBuyNow.disabled = !inStock;
                btnBuyNow.classList.toggle('opacity-50', !inStock);
                btnBuyNow.classList.toggle('cursor-not-allowed', !inStock);
            }
        });
    });

    // 3. Variant Option Pills (Size / Storage / Edition)
    const variantOptionButtons = document.querySelectorAll('[data-variant-option-btn]');
    variantOptionButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const container = this.parentElement;
            if (container) {
                container.querySelectorAll('[data-variant-option-btn]').forEach(function (b) {
                    b.classList.remove('border-[#091426]', 'bg-[#091426]/5', 'text-[#091426]', 'ring-1', 'ring-[#091426]');
                    b.classList.add('border-slate-200', 'bg-white', 'text-slate-700');
                });
            }
            this.classList.remove('border-slate-200', 'bg-white', 'text-slate-700');
            this.classList.add('border-[#091426]', 'bg-[#091426]/5', 'text-[#091426]', 'ring-1', 'ring-[#091426]');

            const listingId = this.dataset.listingId;
            if (listingId) {
                listingInputs.forEach(function (input) { input.value = listingId; });
            }
        });
    });

    // 4. Overview Read More / Read Less Toggles
    const descBtn = document.getElementById('pdp-read-more-desc-btn');
    const descText = document.getElementById('pdp-description-text');
    const extraHighlights = document.querySelectorAll('.pdp-extra-highlight');
    if (descBtn && descText) {
        let descExpanded = false;
        descBtn.addEventListener('click', function () {
            descExpanded = !descExpanded;
            descText.classList.toggle('line-clamp-3', !descExpanded);
            extraHighlights.forEach(function (item) {
                item.classList.toggle('hidden', !descExpanded);
            });
            descBtn.querySelector('.material-symbols-outlined').textContent = descExpanded ? 'remove' : 'add';
            descBtn.querySelector('span:last-child').textContent = descExpanded
                ? '{{ $isArabic ? "عرض أقل" : "READ LESS" }}'
                : '{{ $isArabic ? "اقرأ المزيد" : "READ MORE" }}';
        });
    }

    const specsBtn = document.getElementById('pdp-read-more-specs-btn');
    const extraSpecs = document.querySelectorAll('.pdp-extra-spec');
    if (specsBtn && extraSpecs.length > 0) {
        let specsExpanded = false;
        specsBtn.addEventListener('click', function () {
            specsExpanded = !specsExpanded;
            extraSpecs.forEach(function (item) {
                item.classList.toggle('hidden', !specsExpanded);
            });
            specsBtn.querySelector('.material-symbols-outlined').textContent = specsExpanded ? 'remove' : 'add';
            specsBtn.querySelector('span:last-child').textContent = specsExpanded
                ? '{{ $isArabic ? "عرض أقل" : "READ LESS" }}'
                : '{{ $isArabic ? "عرض كل المواصفات" : "READ MORE" }}';
        });
    }

    // 5. Frequently Bought Together Bundle Logic
    const fbtSection = document.getElementById('fbt-bundle-section');
    const fbtBtn = document.getElementById('fbt-buy-together-btn');
    const fbtCheckboxes = document.querySelectorAll('.fbt-item-checkbox');

    function updateFbtSummary() {
        if (!fbtBtn) return;
        let count = 0;
        let total = 0;
        fbtCheckboxes.forEach(function (cb) {
            if (cb.checked) {
                count++;
                total += parseFloat(cb.dataset.price || '0');
            }
        });
        fbtBtn.disabled = count === 0;
        fbtBtn.classList.toggle('opacity-50', count === 0);
        const formattedTotal = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        fbtBtn.textContent = @json($isArabic)
            ? 'اشترِ ' + count + ' معاً مقابل ' + formattedTotal + ' ج.م'
            : 'BUY ' + count + ' TOGETHER FOR EGP ' + formattedTotal;
    }

    fbtCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', updateFbtSummary);
    });

    if (fbtBtn && fbtSection) {
        fbtBtn.addEventListener('click', async function () {
            const cartUrl = fbtSection.dataset.cartUrl;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const selectedIds = Array.from(fbtCheckboxes)
                .filter(function (cb) { return cb.checked && cb.dataset.listingId; })
                .map(function (cb) { return cb.dataset.listingId; });

            if (selectedIds.length === 0 || !cartUrl) return;

            const originalLabel = fbtBtn.textContent;
            fbtBtn.disabled = true;
            fbtBtn.textContent = '{{ $isArabic ? "جاري الإضافة..." : "ADDING TO CART..." }}';

            try {
                for (const listingId of selectedIds) {
                    const formData = new FormData();
                    formData.append('listing_id', listingId);
                    formData.append('quantity', '1');
                    await fetch(cartUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                }
                fbtBtn.textContent = '{{ $isArabic ? "تمت الإضافة إلى السلة ✓" : "ADDED TO CART ✓" }}';
                setTimeout(function () {
                    fbtBtn.disabled = false;
                    fbtBtn.textContent = originalLabel;
                }, 2000);
            } catch (err) {
                fbtBtn.disabled = false;
                fbtBtn.textContent = originalLabel;
            }
        });
    }
});
</script>
@endsection
