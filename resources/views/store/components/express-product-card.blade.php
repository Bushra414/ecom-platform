@props([
    'listing',
    'badgeText' => null,
    'storeCount' => 1,
])

@php
    $isArabic = app()->getLocale() === 'ar';
    $localePrefix = $isArabic ? 'ar.' : '';
    $product = $listing->variant?->product;
    $title = $isArabic
        ? ($product?->name_ar ?? $product?->name_en ?? __('Product'))
        : ($product?->name_en ?? $product?->name_ar ?? __('Product'));
    $brand = $product?->brand?->name ?? '';
    $firstMedia = $listing->media->first();
    $imageUrl = \App\Services\ProductImageResolver::resolveVariant(
        $firstMedia?->object_key,
        'card',
        $firstMedia?->variants,
        'https://images.unsplash.com/photo-1511707171634-5f897ff02543?w=600&auto=format&fit=crop&q=80'
    );
    $price = number_format((float) $listing->price);
    $hasDiscount = $listing->compare_at_price && (float) $listing->compare_at_price > (float) $listing->price;
    $originalPrice = $hasDiscount ? number_format((float) $listing->compare_at_price) : null;
    $discountPercentage = $hasDiscount
        ? (int) round((((float) $listing->compare_at_price - (float) $listing->price) / (float) $listing->compare_at_price) * 100)
        : null;
    $productUrl = $product ? route($localePrefix.'products.show', $product->url_slug) : '#';
    $averageRating = $product?->rating_avg ?? null;
    $reviewCount = $product?->review_count ?? null;
    $inStock = ($listing->stock_quantity ?? 1) > 0;

    // Extract up to 2 concise spec pills from variant option_signature (e.g. "storage:256gb|ram:8gb")
    $specPills = [];
    $optionSignature = (string) ($listing->variant?->option_signature ?? '');
    if ($optionSignature !== '') {
        foreach (explode('|', $optionSignature) as $specItem) {
            $specParts = explode(':', $specItem, 2);
            if (count($specParts) === 2 && trim($specParts[1]) !== '' && strtolower(trim($specParts[0])) !== 'color') {
                $specPills[] = strtoupper(str_replace('_', ' ', trim($specParts[1])));
            }
            if (count($specPills) >= 2) {
                break;
            }
        }
    }
@endphp

<article class="bg-white rounded-xl border border-slate-200/80 hover:border-slate-300 hover:shadow-md transition-all duration-200 p-2.5 flex flex-col justify-between group h-full">
    <!-- Top Media Box -->
    <div>
        <div class="relative w-full aspect-[4/4.3] bg-[#F7F8FA] rounded-lg overflow-hidden flex items-center justify-center p-3">
            <!-- Top-Left Badge -->
            @if ($badgeText)
                <span class="absolute top-2 left-2 rtl:left-auto rtl:right-2 z-10 bg-[#065F46] text-white text-[9px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full shadow-xs">
                    {{ $badgeText }}
                </span>
            @elseif ($discountPercentage)
                <span class="absolute top-2 left-2 rtl:left-auto rtl:right-2 z-10 bg-emerald-700 text-white text-[9px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full shadow-xs">
                    -{{ $discountPercentage }}%
                </span>
            @endif

            <!-- Top-Right Wishlist Button -->
            @if ($product)
                <form method="POST" action="{{ route($localePrefix.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($localePrefix.'login') }}" class="absolute top-2 right-2 rtl:right-auto rtl:left-2 z-10">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->public_id }}">
                    <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                    <button type="submit" aria-label="{{ __('Save to Wishlist') }}"
                        class="w-7 h-7 rounded-full bg-white/95 hover:bg-white text-slate-400 hover:text-rose-600 flex items-center justify-center shadow-xs border border-slate-200/70 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">favorite</span>
                    </button>
                </form>
            @endif

            <!-- Product Image -->
            <a href="{{ $productUrl }}" class="w-full h-full flex items-center justify-center">
                <img src="{{ $imageUrl }}" alt="{{ $title }}" loading="lazy"
                    class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300">
            </a>

            <!-- Bottom-Right Floating Quick Add (+) -->
            <form method="POST" action="{{ route($localePrefix.'cart.items.store') }}" data-ajax-cart-form class="absolute bottom-2 right-2 rtl:right-auto rtl:left-2 z-10">
                @csrf
                <input type="hidden" name="listing_id" value="{{ $listing->public_id }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" aria-label="{{ __('Add to Cart') }}" title="{{ __('Add to Cart') }}"
                    class="w-7 h-7 rounded-lg bg-white hover:bg-primary text-primary hover:text-white border border-slate-200 shadow-sm flex items-center justify-center transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[17px] font-bold">add</span>
                </button>
            </form>
        </div>

        <!-- Title & Rating -->
        <div class="mt-2.5 px-0.5">
            @if ($brand)
                <span class="block text-[10px] font-semibold text-slate-400 uppercase tracking-wider truncate">{{ $brand }}</span>
            @endif
            <h3 class="text-xs font-semibold text-slate-900 line-clamp-2 leading-snug min-h-[2.25rem] mt-0.5">
                <a href="{{ $productUrl }}" class="hover:text-primary transition-colors">{{ $title }}</a>
            </h3>

            @if ($averageRating && $reviewCount)
                <div class="flex items-center gap-1 mt-1.5 text-[11px]">
                    <span class="inline-flex items-center gap-0.5 font-bold text-emerald-700">
                        <span class="material-symbols-outlined text-[13px] material-symbols-fill">star</span>
                        <span>{{ number_format((float) $averageRating, 1) }}</span>
                    </span>
                    <span class="text-slate-400 tabular-nums">({{ $reviewCount }})</span>
                </div>
            @endif

            @if ($storeCount > 1)
                <p class="text-[11px] font-semibold text-primary mt-1">
                    {{ $isArabic ? "متوفر في {$storeCount} متاجر" : "Available at {$storeCount} stores" }}
                </p>
            @elseif (! $inStock)
                <p class="text-[11px] font-semibold text-error mt-1">
                    {{ __('Out of Stock') }}
                </p>
            @endif
        </div>
    </div>

    <!-- Price, Specs & Express Footer -->
    <div class="mt-2 px-0.5 pt-1.5 border-t border-slate-100">
        <div class="flex items-baseline gap-1.5 flex-wrap tabular-nums">
            <span class="text-sm font-extrabold text-slate-900">
                <span class="text-[10px] font-semibold text-slate-500">EGP</span> {{ $price }}
            </span>
            @if ($originalPrice)
                <span class="text-[11px] text-slate-400 line-through">{{ $originalPrice }}</span>
            @endif
            @if ($discountPercentage)
                <span class="text-[11px] font-bold text-emerald-600">{{ $discountPercentage }}%</span>
            @endif
        </div>

        @if (! empty($specPills))
            <div class="flex items-center gap-1 flex-wrap mt-1.5">
                @foreach ($specPills as $pill)
                    <span class="text-[10px] font-bold text-slate-800 bg-amber-100/80 border border-amber-200/70 px-1.5 py-0.5 rounded">
                        {{ $pill }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="mt-2">
            <span class="inline-flex items-center gap-1 bg-secondary-container/25 text-[#4a2a00] text-[10px] font-extrabold px-2 py-0.5 rounded-full">
                <span class="material-symbols-outlined text-[12px] text-[#D77A0A]">bolt</span>
                <span>{{ __('Shaabyati Express') }}</span>
            </span>
        </div>
    </div>
</article>
