@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $deals = isset($featuredListings) && $featuredListings->isNotEmpty() ? $featuredListings : collect();
    $spotlight = $deals->first();
    $compactDeals = $deals->slice(1, 4);
    $storeCounts = $storeCountsByProduct ?? [];
@endphp

<!-- Today's Deals & Featured Offers -->
<section id="deals" class="w-full max-w-[1440px] mx-auto px-3 sm:px-6 py-5">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4 pb-2.5 border-b border-slate-200">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-[#FEA619]">
                {{ __("Today's Deals") }}
            </span>
            <h2 class="text-lg sm:text-xl font-bold text-[#091426] leading-snug">
                {{ __('Mega Deals & Featured Offers') }}
            </h2>
        </div>
        <a class="text-xs font-semibold text-[#091426] hover:text-[#FEA619] inline-flex items-center gap-1 transition-colors"
           href="{{ route($lp.'categories.show', ['category' => 'electronics']) }}">
            <span>{{ __('View All Deals') }}</span>
            <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
        </a>
    </div>

    @if($spotlight)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3.5">
            @php
                $sProduct = $spotlight->variant?->product;
                $sTitle = $isAr ? ($sProduct?->name_ar ?? $sProduct?->name_en) : ($sProduct?->name_en ?? $sProduct?->name_ar);
                $sBrand = $sProduct?->brand?->name ?? '';
                $sMedia = $spotlight->media->first();
                $sImg = \App\Services\ProductImageResolver::resolveVariant(
                    $sMedia?->object_key,
                    'card',
                    $sMedia?->variants,
                    'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?w=800&auto=format&fit=crop&q=80'
                );
                $sPrice = number_format((float) $spotlight->price);
                $sOrigPrice = $spotlight->compare_at_price && $spotlight->compare_at_price > $spotlight->price ? number_format((float) $spotlight->compare_at_price) : null;
                $sDiscount = $spotlight->compare_at_price && $spotlight->compare_at_price > $spotlight->price
                    ? (int) round((($spotlight->compare_at_price - $spotlight->price) / $spotlight->compare_at_price) * 100)
                    : null;
                $sStore = $spotlight->store;
                $sStoreName = $sStore ? ($isAr ? $sStore->name_ar : ($sStore->name_en ?? $sStore->name_ar)) : null;
                $sStoreCount = $sProduct ? ($storeCounts[$sProduct->id] ?? 1) : 1;
                $sUrl = $sProduct ? route($lp.'products.show', $sProduct->url_slug) : '#';
            @endphp

            <!-- Spotlight Deal (2 cols) -->
            <article class="lg:col-span-2 bg-white rounded-xl p-4 border border-slate-200 hover:border-slate-300 flex flex-col justify-between transition-colors group">
                <div class="relative w-full aspect-[4/3] bg-slate-50 rounded-lg overflow-hidden flex items-center justify-center mb-3 p-4">
                    <a href="{{ $sUrl }}" class="w-full h-full flex items-center justify-center">
                        <img class="w-full h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300"
                             alt="{{ $sTitle }}" src="{{ $sImg }}" loading="lazy">
                    </a>
                    @if($sDiscount)
                        <span class="absolute top-2.5 left-2.5 rtl:left-auto rtl:right-2.5 bg-emerald-700 text-white text-[11px] font-bold px-2 py-0.5 rounded">
                            -{{ $sDiscount }}%
                        </span>
                    @endif
                    @if($sProduct)
                        <form method="POST" action="{{ route($lp.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lp.'login') }}" class="absolute top-2.5 right-2.5 rtl:right-auto rtl:left-2.5 z-10">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $sProduct->public_id }}">
                            <input type="hidden" name="listing_id" value="{{ $spotlight->public_id }}">
                            <button type="submit" aria-label="{{ __('Save to Wishlist') }}"
                                class="w-8 h-8 rounded-full bg-white/95 hover:bg-white flex items-center justify-center text-slate-400 hover:text-rose-600 border border-slate-200 transition-colors cursor-pointer">
                                <span class="material-symbols-outlined text-base">favorite</span>
                            </button>
                        </form>
                    @endif
                </div>

                <div class="flex-1 flex flex-col justify-between gap-2">
                    <div>
                        @if($sBrand)
                            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ $sBrand }}</span>
                        @endif
                        <h3 class="text-sm font-bold text-[#091426] line-clamp-2 leading-snug mt-0.5">
                            <a href="{{ $sUrl }}" class="hover:underline">{{ $sTitle }}</a>
                        </h3>
                        @if($sStoreCount > 1)
                            <p class="text-[11px] font-semibold text-[#091426] mt-1">
                                {{ $isAr ? "متوفر في {$sStoreCount} متاجر" : "Available at {$sStoreCount} stores" }}
                            </p>
                        @elseif($sStoreName)
                            <p class="text-[11px] text-slate-500 mt-1 truncate">{{ $sStoreName }}</p>
                        @endif
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-baseline gap-2 tabular-nums">
                            <span class="text-lg font-extrabold text-[#091426]">EGP {{ $sPrice }}</span>
                            @if($sOrigPrice)
                                <span class="text-xs text-slate-400 line-through">EGP {{ $sOrigPrice }}</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route($lp.'cart.items.store') }}" data-ajax-cart-form>
                            @csrf
                            <input type="hidden" name="listing_id" value="{{ $spotlight->public_id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="bg-[#091426] hover:bg-[#132238] text-white text-xs font-bold px-3.5 py-2 rounded-lg transition-colors cursor-pointer">
                                {{ __('Add to Cart') }}
                            </button>
                        </form>
                    </div>
                </div>
            </article>

            <!-- 4 Compact Deal Cards -->
            @foreach($compactDeals as $deal)
                @php
                    $dProduct = $deal->variant?->product;
                    $dStoreCount = $dProduct ? ($storeCounts[$dProduct->id] ?? 1) : 1;
                @endphp
                <div class="lg:col-span-1 h-full">
                    @include('store.components.express-product-card', [
                        'listing' => $deal,
                        'storeCount' => $dStoreCount,
                    ])
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white rounded-xl p-8 border border-slate-200 text-center text-slate-500 text-sm">
            {{ __('No active promotional deals right now. Check back soon!') }}
        </div>
    @endif
</section>
