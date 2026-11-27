@props([
    'product',
    'viewMode' => 'grid' // 'grid' | 'list'
])

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $title = $isAr && !empty($product['title_ar']) ? $product['title_ar'] : $product['title'];
    $badge = $isAr && !empty($product['badge_ar']) ? $product['badge_ar'] : ($product['badge'] ?? null);
    $price = number_format($product['price']);
    $origPrice = !empty($product['original_price']) ? number_format($product['original_price']) : null;
    $productPublicId = $product['public_id'] ?? null;
    $productRouteKey = $product['slug'] ?? $productPublicId;
    $listingPublicId = $product['listing_id'] ?? null;
@endphp

<div class="store-product-card {{ $viewMode === 'list' ? 'store-card-list' : 'store-card-grid' }} group bg-surface-container-lowest rounded-xl overflow-hidden border border-outline-variant/30 hover:border-secondary-container/80 transition-all duration-200 product-card-hover shadow-sm flex flex-col justify-between">
    <!-- Card Top Container (Image + Badges) -->
    <div class="relative overflow-hidden bg-surface-container-low flex items-center justify-center p-space-md aspect-[4/3]">
        <!-- Promo Badge -->
        @if ($badge)
            <span class="absolute top-space-sm left-space-sm rtl:left-auto rtl:right-space-sm z-10 bg-error text-on-error font-label-badge text-label-badge px-2 py-0.5 rounded shadow-sm uppercase">
                {{ $badge }}
            </span>
        @elseif (!empty($product['discount_pct']))
            <span class="absolute top-space-sm left-space-sm rtl:left-auto rtl:right-space-sm z-10 bg-secondary-container text-on-secondary-container font-label-badge text-label-badge px-2 py-0.5 rounded shadow-sm font-bold">
                -{{ $product['discount_pct'] }}%
            </span>
        @endif

        <!-- Favorite Button -->
        @if(!empty($productPublicId))
            <form method="POST" action="{{ route($lp.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lp.'login') }}" class="absolute top-space-sm right-space-sm rtl:right-auto rtl:left-space-sm z-10">
                @csrf
                <input type="hidden" name="product_id" value="{{ $productPublicId }}">
                @if(!empty($listingPublicId))
                    <input type="hidden" name="listing_id" value="{{ $listingPublicId }}">
                @endif
                <button type="submit" aria-label="{{ __('Save to Wishlist') }}" class="w-8 h-8 rounded-full bg-surface-container-lowest/80 backdrop-blur hover:bg-surface-container-lowest text-on-surface hover:text-error flex items-center justify-center transition-colors shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-lg">favorite</span>
                </button>
            </form>
        @else
            <button type="button" aria-label="{{ __('Save to Wishlist') }}" class="absolute top-space-sm right-space-sm rtl:right-auto rtl:left-space-sm z-10 w-8 h-8 rounded-full bg-surface-container-lowest/80 backdrop-blur hover:bg-surface-container-lowest text-on-surface hover:text-error flex items-center justify-center transition-colors shadow-sm">
                <span class="material-symbols-outlined text-lg">favorite</span>
            </button>
        @endif

        <!-- Product Image -->
        @if($productRouteKey)
            <a href="{{ route($lp.'products.show', $productRouteKey) }}" class="w-full h-full flex items-center justify-center">
                <img src="{{ $product['image'] }}" alt="{{ $title }}" class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300" loading="lazy">
            </a>
        @else
            <img src="{{ $product['image'] }}" alt="{{ $title }}" class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300" loading="lazy">
        @endif
    </div>

    <!-- Card Content Details -->
    <div class="p-space-md flex-1 flex flex-col justify-between gap-space-xs">
        <div>
            <!-- Brand & Express Tag -->
            <div class="flex items-center justify-between gap-1 text-body-sm text-on-surface-variant">
                @if (!empty($product['brand_slug']))
                    <a href="{{ route($lp.'brands.show', ['slug' => $product['brand_slug']]) }}"
                       class="font-semibold text-primary hover:text-[#FEA619] uppercase text-[11px] tracking-wider transition-colors">
                        {{ $product['brand'] }}
                    </a>
                @else
                    <span class="font-semibold text-primary uppercase text-[11px] tracking-wider">{{ $product['brand'] }}</span>
                @endif
                @if (!empty($product['express_delivery']))
                    <span class="inline-flex items-center gap-0.5 text-secondary font-bold text-[10px]">
                        <span class="material-symbols-outlined text-xs">local_shipping</span>Shaabyati Express
                    </span>
                @endif
            </div>

            <!-- Product Title -->
            <h3 class="font-headline-sm text-headline-sm text-on-surface line-clamp-2 mt-1 hover:text-primary transition-colors cursor-pointer" title="{{ $title }}">
                @if($productRouteKey)
                    <a href="{{ route($lp.'products.show', $productRouteKey) }}" class="hover:text-primary transition-colors">
                        {{ $title }}
                    </a>
                @else
                    {{ $title }}
                @endif
            </h3>

            <!-- Star Rating & Review Count -->
            <div class="flex items-center gap-1 mt-1.5">
                <div class="flex items-center text-secondary-container text-xs">
                    <span class="material-symbols-outlined text-sm font-fill">star</span>
                </div>
                <span class="font-bold text-xs text-on-surface">{{ number_format($product['rating'], 1) }}</span>
                <span class="text-xs text-outline">({{ $product['review_count'] }})</span>
            </div>

            <!-- Merchant & Commercial District Attribution -->
            @if(!empty($product['store_name']) || !empty($product['store']))
                @php
                    $cardStoreName = $product['store_name'] ?? ($product['store']['name'] ?? null);
                    $cardStoreSlug = $product['store_slug'] ?? ($product['store']['slug'] ?? null);
                    $cardDistName = $product['district_name'] ?? ($product['store']['district'] ?? null);
                    $cardDistSlug = $product['district_slug'] ?? ($product['store']['district_slug'] ?? null);
                @endphp
                @if($cardStoreName)
                    <div class="text-[11px] text-on-surface-variant flex items-center gap-1 mt-1 truncate">
                        <span class="material-symbols-outlined text-[13px] text-[#E89725]">storefront</span>
                        @if($cardStoreSlug)
                            <a href="{{ route($lp.'shops.show', ['slug' => $cardStoreSlug]) }}" class="hover:text-primary hover:underline truncate font-medium">
                                {{ $cardStoreName }}
                            </a>
                        @else
                            <span class="truncate font-medium">{{ $cardStoreName }}</span>
                        @endif
                        @if($cardDistName)
                            <span class="text-outline">•</span>
                            @if($cardDistSlug)
                                <a href="{{ route($lp.'districts.show', ['slug' => $cardDistSlug]) }}" class="hover:text-primary hover:underline text-outline truncate">
                                    {{ $cardDistName }}
                                </a>
                            @else
                                <span class="text-outline truncate">{{ $cardDistName }}</span>
                            @endif
                        @endif
                    </div>
                @endif
            @endif
        </div>

        <div class="pt-space-sm border-t border-surface-container mt-space-sm">
            <!-- Price Display -->
            <div class="flex items-baseline gap-space-xs flex-wrap">
                <span class="font-price-lg text-price-lg text-on-surface font-extrabold">{{ $price }} <span class="text-xs font-normal">EGP</span></span>
                @if ($origPrice)
                    <span class="text-xs text-outline line-through">{{ $origPrice }} EGP</span>
                @endif
            </div>

            <!-- Installment Tag -->
            @if (!empty($product['installment_monthly']))
                <p class="text-[11px] text-on-tertiary-container font-medium mt-0.5 flex items-center gap-0.5">
                    <span class="material-symbols-outlined text-xs">credit_card</span>
                    {{ __('From') }} {{ number_format($product['installment_monthly']) }} {{ __('EGP/mo (0% Interest)') }}
                </p>
            @endif

            <!-- Quick Add Action -->
            <!-- Action Button -->
            <div class="mt-space-sm flex items-center gap-space-xs">
                @if(!empty($listingPublicId))
                    <form method="POST" action="{{ route($lp.'cart.items.store') }}" data-ajax-cart-form class="flex-1 flex">
                        @csrf
                        <input type="hidden" name="listing_id" value="{{ $listingPublicId }}">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" class="flex-1 bg-primary hover:bg-primary-container text-on-primary font-label-button text-label-button py-2 px-space-sm rounded-lg transition-colors flex items-center justify-center gap-1 shadow-sm cursor-pointer">
                            <span class="material-symbols-outlined text-base">add_shopping_cart</span>
                            <span>{{ __('Add to Cart') }}</span>
                        </button>
                    </form>
                @else
                    <button type="button" class="flex-1 bg-primary hover:bg-primary-container text-on-primary font-label-button text-label-button py-2 px-space-sm rounded-lg transition-colors flex items-center justify-center gap-1 shadow-sm">
                        <span class="material-symbols-outlined text-base">add_shopping_cart</span>
                        <span>{{ __('Add to Cart') }}</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
