@php
    $bundleSource = ($relatedAccessories ?? collect())->isNotEmpty()
        ? $relatedAccessories
        : ($similarProducts ?? collect());

    $bundleItems = collect();

    if ($bestOffer) {
        $mainEffectivePrice = (float) ($bestOffer->effective_price ?? $bestOffer->price ?? 0);
        $bundleItems->push([
            'listing_id' => $bestOffer->public_id,
            'title' => $productTitle,
            'price' => $mainEffectivePrice,
            'image' => $primaryMedia ?: \App\Services\ProductImageResolver::defaultPlaceholder(),
            'url' => route($localePrefix.'products.show', $product->url_slug),
            'fulfillment' => 'express',
            'is_current' => true,
        ]);
    }

    foreach ($bundleSource->take(3) as $addonProduct) {
        $addonListing = $addonProduct->variants
            ->flatMap->listings
            ->where('status', \App\Modules\Listings\Enums\ListingStatus::Active)
            ->sortBy('price')
            ->first();

        if (! $addonListing) {
            continue;
        }

        $addonMedia = $addonListing->media->firstWhere('object_key');
        $addonImage = $addonMedia
            ? \App\Services\ProductImageResolver::resolve($addonMedia->object_key)
            : ($addonProduct->primary_image_url ?: \App\Services\ProductImageResolver::defaultPlaceholder());

        $bundleItems->push([
            'listing_id' => $addonListing->public_id,
            'title' => $addonProduct->name,
            'price' => (float) ($addonListing->effective_price ?? $addonListing->price ?? 0),
            'image' => $addonImage,
            'url' => route($localePrefix.'products.show', $addonProduct->url_slug),
            'fulfillment' => ($addonListing->store?->market_id) ? 'market' : 'express',
            'is_current' => false,
        ]);
    }

    $initialBundleTotal = $bundleItems->sum('price');
    $initialBundleCount = $bundleItems->count();
@endphp

@if($bundleItems->count() >= 2)
    <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3" id="fbt-bundle-section" data-cart-url="{{ route($localePrefix.'cart.items.store') }}">
        <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
            {{ $isArabic ? 'يُشترى معاً بشكل متكرر' : 'Frequently Bought Together' }}
        </h3>

        <div class="flex items-stretch gap-1.5 overflow-x-auto pb-1 no-scrollbar">
            @foreach($bundleItems as $index => $item)
                @if($index > 0)
                    <div class="flex items-center justify-center shrink-0 px-0.5 text-slate-400 font-bold text-base">+</div>
                @endif
                <div class="relative flex-1 min-w-[118px] max-w-[148px] rounded-xl border border-slate-200 bg-white p-2 flex flex-col justify-between gap-2 transition-colors fbt-item-card"
                     data-fbt-card>
                    <label class="absolute top-1.5 start-1.5 z-10 cursor-pointer">
                        <input type="checkbox"
                               checked
                               class="fbt-item-checkbox w-4 h-4 rounded border-slate-300 text-[#091426] focus:ring-[#091426] cursor-pointer"
                               data-listing-id="{{ $item['listing_id'] }}"
                               data-price="{{ $item['price'] }}">
                    </label>

                    <a href="{{ $item['url'] }}" class="block h-20 w-full bg-[#F7F8FA] rounded-lg p-1.5 flex items-center justify-center">
                        <img src="{{ $item['image'] }}"
                             alt="{{ $item['title'] }}"
                             loading="lazy"
                             class="max-h-full max-w-full object-contain mix-blend-multiply"
                             onerror="this.onerror=null; this.src='{{ \App\Services\ProductImageResolver::defaultPlaceholder() }}';">
                    </a>

                    <div class="space-y-1">
                        <div class="text-xs font-extrabold text-slate-900 tabular-nums">
                            <span class="text-[10px] font-semibold text-slate-500">EGP</span> {{ number_format($item['price'], 2) }}
                        </div>
                        <a href="{{ $item['url'] }}" class="block text-[11px] text-slate-600 hover:text-[#091426] line-clamp-2 leading-snug">
                            {{ $item['title'] }}
                        </a>
                        <div>
                            @if($item['fulfillment'] === 'market')
                                <span class="inline-flex items-center gap-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-extrabold px-1.5 py-0.5 rounded">
                                    {{ $isArabic ? 'سوق' : 'market' }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-0.5 bg-[#FEA619]/25 text-[#4a2a00] text-[9px] font-extrabold px-1.5 py-0.5 rounded">
                                    {{ $isArabic ? 'إكسبرس' : 'express' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button"
                id="fbt-buy-together-btn"
                class="w-full py-2.5 px-4 rounded-xl border-2 border-[#091426] text-[#091426] hover:bg-[#091426] hover:text-white font-extrabold text-xs uppercase tracking-wide transition-colors cursor-pointer tabular-nums">
            {{ $isArabic
                ? "اشترِ {$initialBundleCount} معاً مقابل " . number_format($initialBundleTotal, 2) . ' ج.م'
                : "BUY {$initialBundleCount} TOGETHER FOR EGP " . number_format($initialBundleTotal, 2) }}
        </button>
    </section>
@endif
