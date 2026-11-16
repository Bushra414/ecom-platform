@extends('store.layout.app')

@section('title', (app()->getLocale() === 'ar' ? $product->name_ar : ($product->name_en ?? $product->name_ar)) . ' — شعبياتي')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-[#8B9EB7]">
        <a href="{{ url('/') }}" class="hover:text-primary transition">{{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Home' }}</a>
        <span>/</span>
        <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'categories') }}" class="hover:text-primary transition">{{ app()->getLocale() === 'ar' ? 'الأقسام' : 'Categories' }}</a>
        <span>/</span>
        <span class="text-gray-900 dark:text-white font-bold">{{ $product->name_ar }}</span>
    </div>

    <!-- Product Top Section: Canonical Details & Featured Buy-Box -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Gallery / Product Visuals -->
        <div class="lg:col-span-6 p-8 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] flex flex-col items-center justify-center min-h-[380px] shadow-sm">
            <div class="w-32 h-32 rounded-3xl bg-gray-50 dark:bg-[#0a1424] border border-gray-100 dark:border-[#1e3557] flex items-center justify-center text-[#E89725] text-4xl font-extrabold shadow-inner">
                {{ strtoupper(substr($product->brand?->name ?? 'PR', 0, 2)) }}
            </div>
            <div class="mt-6 text-center">
                <span class="text-xs font-bold text-[#E89725] uppercase tracking-wider">{{ $product->brand?->name }}</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $product->name_ar }}</h1>
                <p class="text-xs text-gray-400 dark:text-[#8B9EB7] mt-1 font-mono">Model: {{ $product->model ?? 'N/A' }}</p>

                @php
                    $colors = collect();
                    if (!empty($product->colors) && is_array($product->colors)) {
                        $colors = collect($product->colors)->map(fn($c) => (object)[
                            'color_hex' => $c['hex'] ?? null,
                            'color_name' => $c['name'] ?? null,
                        ])->filter(fn($c) => !empty($c->color_hex));
                    }
                    if ($colors->isEmpty()) {
                        $colors = $product->variants->filter(fn($v) => !empty($v->color_hex))->unique('color_hex');
                    }
                @endphp
                @if($colors->isNotEmpty())
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <span class="text-xs text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'الألوان المتوفرة:' : 'Available Colors:' }}</span>
                        @foreach($colors as $c)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gray-100 dark:bg-[#0a1424] border border-gray-200 dark:border-[#1e3557] text-[11px] text-gray-700 dark:text-gray-300 shadow-sm" title="{{ $c->color_name }}">
                                <span class="w-3.5 h-3.5 rounded-full border border-black/10 shadow-inner" style="background-color: {{ $c->color_hex }}"></span>
                                <span>{{ $c->color_name }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Featured Buy-Box & Best Price -->
        <div class="lg:col-span-6 p-8 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-6 shadow-sm">
            @php
                $bestOffer = $offers->first();
            @endphp

            @if($bestOffer)
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E89725]/10 text-[#E89725] border border-[#E89725]/30">
                            {{ app()->getLocale() === 'ar' ? 'أفضل سعر متوفر في الشارع التجاري' : 'Best Street Price' }}
                        </span>
                        <span class="text-xs text-emerald-500 font-bold flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ app()->getLocale() === 'ar' ? 'متوفر بالمخزون' : 'In Stock' }}
                        </span>
                    </div>

                    <div>
                        <div class="text-3xl sm:text-4xl font-black text-[#E89725]">
                            {{ number_format($bestOffer->price, 2) }} <span class="text-base text-gray-500 dark:text-[#8B9EB7] font-semibold">{{ $bestOffer->currency }}</span>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-[#8B9EB7] mt-1">
                            {{ app()->getLocale() === 'ar' ? 'يباع بواسطة محل:' : 'Sold by:' }}
                            <strong class="text-gray-900 dark:text-white">{{ $bestOffer->store?->name_ar ?? $bestOffer->merchant?->display_name }}</strong>
                            <span class="text-[#E89725]">({{ $bestOffer->store?->market?->name_ar ?? 'شارع عبد العزيز' }})</span>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-[#0a1424] border border-gray-100 dark:border-[#1e3557] space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'حالة السلعة:' : 'Condition:' }}</span>
                            <span class="font-bold text-gray-900 dark:text-white capitalize">{{ $bestOffer->condition->value ?? $bestOffer->condition }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'الضمان:' : 'Warranty:' }}</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $bestOffer->warranty?->terms_ar ?? 'ضمان تجاري معتمد' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'خيارات الاستلام:' : 'Fulfillment:' }}</span>
                            <span class="font-bold text-emerald-500">{{ app()->getLocale() === 'ar' ? 'استلام فوري من المحل (0 ج.م) أو توصيل منزلي' : 'Counter pickup (Free) or Delivery' }}</span>
                        </div>
                    </div>

                    @php $lpRoute = app()->getLocale() === 'ar' ? 'ar.' : ''; @endphp
                    <div class="pt-2 space-y-3">
                        <form method="POST" action="{{ route($lpRoute.'cart.items.store') }}" data-ajax-cart-form class="space-y-3">
                            @csrf
                            <input type="hidden" name="listing_id" value="{{ $bestOffer->public_id }}">
                            <div class="flex items-center gap-3">
                                <label for="best-offer-qty" class="text-xs font-bold text-gray-500 dark:text-[#8B9EB7]">
                                    {{ app()->getLocale() === 'ar' ? 'الكمية:' : 'Qty:' }}
                                </label>
                                <input id="best-offer-qty" type="number" name="quantity" value="1" min="1" max="{{ max(1, $bestOffer->stock_quantity) }}"
                                       class="w-20 rounded-xl border-gray-200 dark:border-[#1e3557] dark:bg-[#0a1424] text-center text-sm font-bold text-gray-900 dark:text-white focus:ring-[#E89725] focus:border-[#E89725]">
                                <button type="submit"
                                        class="flex-1 py-3.5 px-6 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center justify-center gap-2 cursor-pointer">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="9" cy="21" r="1"></circle>
                                        <circle cx="20" cy="21" r="1"></circle>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                    </svg>
                                    <span>{{ app()->getLocale() === 'ar' ? 'إضافة إلى سلة الشراء' : 'Add to Cart' }}</span>
                                </button>
                            </div>
                        </form>

                        <div class="grid grid-cols-2 gap-3">
                            <form method="POST" action="{{ route($lpRoute.'cart.items.store') }}" data-redirect-on-buy-now="true">
                                @csrf
                                <input type="hidden" name="listing_id" value="{{ $bestOffer->public_id }}">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="redirect_to_checkout" value="1">
                                <button type="submit" class="w-full py-3 px-4 rounded-2xl font-bold text-xs bg-[#0E1B2E] hover:bg-[#1a2e4c] text-white transition shadow-sm cursor-pointer">
                                    {{ app()->getLocale() === 'ar' ? 'اشتري الآن' : 'Buy Now' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route($lpRoute.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lpRoute.'login') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->public_id }}">
                                <input type="hidden" name="listing_id" value="{{ $bestOffer->public_id }}">
                                <button type="submit" aria-pressed="{{ !empty($isWishlisted) ? 'true' : 'false' }}"
                                        class="w-full py-3 px-4 rounded-2xl font-bold text-xs border border-gray-200 dark:border-[#1e3557] {{ !empty($isWishlisted) ? 'text-rose-500 border-rose-300' : 'text-gray-700 dark:text-gray-200 hover:border-[#E89725]' }} transition flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-base" style="{{ !empty($isWishlisted) ? "font-variation-settings: 'FILL' 1;" : '' }}">favorite</span>
                                    <span>{{ app()->getLocale() === 'ar' ? (!empty($isWishlisted) ? 'في المفضلة' : 'حفظ للمفضلة') : (!empty($isWishlisted) ? 'Saved' : 'Save to Wishlist') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                @php $lpRoute = app()->getLocale() === 'ar' ? 'ar.' : ''; @endphp
                <div class="p-8 text-center space-y-4">
                    <p class="text-sm text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد عروض أسعار نشطة حالياً لهذا المنتج.' : 'No active store offers currently available for this product.' }}</p>
                    <form method="POST" action="{{ route($lpRoute.'customer.wishlist.toggle') }}" data-ajax-wishlist-form data-login-url="{{ route($lpRoute.'login') }}" class="inline-block">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->public_id }}">
                        <button type="submit" aria-pressed="{{ !empty($isWishlisted) ? 'true' : 'false' }}"
                                class="px-5 py-2.5 rounded-2xl font-bold text-xs border border-gray-200 dark:border-[#1e3557] {{ !empty($isWishlisted) ? 'text-rose-500 border-rose-300' : 'text-gray-700 dark:text-gray-200 hover:border-[#E89725]' }} transition inline-flex items-center gap-1.5 cursor-pointer">
                            <span class="material-symbols-outlined text-base" style="{{ !empty($isWishlisted) ? "font-variation-settings: 'FILL' 1;" : '' }}">favorite</span>
                            <span>{{ app()->getLocale() === 'ar' ? 'متابعة في المفضلة' : 'Save to Wishlist' }}</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Multi-Store Offers Comparison Table (C-07 Core Spec) -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ app()->getLocale() === 'ar' ? 'مقارنة عروض ومحلات الشارع التجاري' : 'Compare Offers from Street Stores' }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-[#8B9EB7] mt-0.5">
                    {{ app()->getLocale() === 'ar' ? 'قارن أسعار المحلات المختلفة في شارع عبد العزيز لنفس المنتج بدقة واختر الأنسب لك.' : 'Compare authentic prices, warranties, and stock across verified physical stores.' }}
                </p>
            </div>
            <span class="text-xs font-bold text-[#E89725] bg-[#E89725]/10 px-3 py-1 rounded-xl">
                {{ $offers->count() }} {{ app()->getLocale() === 'ar' ? 'محلات تبيع هذا المنتج' : 'Store Offers' }}
            </span>
        </div>

        <div class="overflow-x-auto rounded-3xl border border-gray-100 dark:border-[#1e3557] bg-white dark:bg-[#132238] shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 dark:bg-[#0a1424] text-gray-500 dark:text-[#8B9EB7] uppercase text-[11px] border-b border-gray-100 dark:border-[#1e3557]">
                    <tr>
                        <th class="px-6 py-4 font-bold">{{ app()->getLocale() === 'ar' ? 'المحل والشارع التجاري' : 'Store & District' }}</th>
                        <th class="px-6 py-4 font-bold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Condition' }}</th>
                        <th class="px-6 py-4 font-bold">{{ app()->getLocale() === 'ar' ? 'الضمان' : 'Warranty' }}</th>
                        <th class="px-6 py-4 font-bold">{{ app()->getLocale() === 'ar' ? 'المخزون' : 'Availability' }}</th>
                        <th class="px-6 py-4 font-bold">{{ app()->getLocale() === 'ar' ? 'السعر' : 'Price' }}</th>
                        <th class="px-6 py-4 font-bold text-right">{{ app()->getLocale() === 'ar' ? 'الشراء' : 'Action' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-[#1e3557] text-gray-900 dark:text-white">
                    @forelse($offers as $offer)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-[#182a45]/50 transition">
                            <td class="px-6 py-4">
                                <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'stores/' . $offer->store?->slug) }}"
                                   class="font-bold text-sm hover:text-[#E89725] transition block">
                                    {{ $offer->store?->name_ar ?? $offer->merchant?->display_name }}
                                </a>
                                <span class="text-[11px] text-gray-400 dark:text-[#8B9EB7]">
                                    {{ $offer->store?->market?->name_ar ?? 'شارع عبد العزيز' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 capitalize font-semibold">
                                <div>{{ $offer->condition->value ?? $offer->condition }}</div>
                                @if($offer->variant?->color_hex)
                                    <div class="flex items-center gap-1.5 mt-1 text-[11px] text-gray-500 dark:text-[#8B9EB7] font-normal">
                                        <span class="w-3 h-3 rounded-full border border-white/20 shrink-0" style="background-color: {{ $offer->variant->color_hex }}"></span>
                                        <span>{{ $offer->variant->color_name }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-[#8B9EB7]">
                                {{ $offer->warranty?->terms_ar ?? 'ضمان معتمد' }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-emerald-500 font-bold">
                                    {{ $offer->stock_quantity }} {{ app()->getLocale() === 'ar' ? 'قطعة متوفرة' : 'in stock' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-extrabold text-[#E89725] text-base">
                                {{ number_format($offer->price, 2) }} {{ $offer->currency }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @php $lpOfferRoute = app()->getLocale() === 'ar' ? 'ar.' : ''; @endphp
                                <form method="POST" action="{{ route($lpOfferRoute.'cart.items.store') }}" data-ajax-cart-form class="inline-block">
                                    @csrf
                                    <input type="hidden" name="listing_id" value="{{ $offer->public_id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm inline-flex items-center gap-1 cursor-pointer">
                                        <span>{{ app()->getLocale() === 'ar' ? 'شراء من هذا المحل' : 'Buy from Store' }}</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-400 dark:text-[#8B9EB7]">
                                {{ app()->getLocale() === 'ar' ? 'لا توجد عروض أسعار أخرى متاحة حالياً.' : 'No other store offers available.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Verified Customer Reviews Section -->
    <div id="customer-reviews" class="space-y-6 pt-4 border-t border-gray-100 dark:border-[#1e3557]">
        @php
            $isArReviews = app()->getLocale() === 'ar';
            $lpReview = $isArReviews ? 'ar.' : '';
            $reviewsPaginator = $reviewSummary['reviews'];
            $totalReviewsCount = (int) ($reviewSummary['total_reviews'] ?? 0);
            $averageRating = (float) ($reviewSummary['average_rating'] ?? 0.0);
            $distribution = $reviewSummary['distribution'] ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        @endphp

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $isArReviews ? 'تقييمات المشترين الموثقة' : 'Verified Customer Reviews' }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-[#8B9EB7] mt-0.5">
                    {{ $isArReviews ? 'تقييمات حقيقية من عملاء استلموا هذا المنتج من متاجر شعبياتي.' : 'Published only from confirmed, delivered purchases on Shaabyati.' }}
                </p>
            </div>
            <a href="{{ auth()->check() ? route($lpReview.'customer.reviews.index') : route($lpReview.'login') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold border border-[#E89725]/40 text-[#E89725] hover:bg-[#E89725] hover:text-[#0E1B2E] transition self-start sm:self-auto">
                <span class="material-symbols-outlined text-base">rate_review</span>
                <span>{{ $isArReviews ? 'اكتب تقييمك من مشترياتك' : 'Review from My Orders' }}</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] space-y-4 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="text-4xl font-black text-[#E89725]">{{ number_format($averageRating, 1) }}</div>
                    <div>
                        <div class="flex items-center gap-0.5 text-[#E89725]">
                            @for($star = 1; $star <= 5; $star++)
                                <span class="material-symbols-outlined text-base" style="{{ $star <= round($averageRating) ? "font-variation-settings: 'FILL' 1;" : '' }}">star</span>
                            @endfor
                        </div>
                        <p class="text-xs text-gray-500 dark:text-[#8B9EB7] mt-1">
                            {{ $totalReviewsCount }} {{ $isArReviews ? 'تقييم موثق' : Str::plural('verified review', $totalReviewsCount) }}
                        </p>
                    </div>
                </div>

                <div class="space-y-2 pt-2 border-t border-gray-100 dark:border-[#1e3557]">
                    @for($star = 5; $star >= 1; $star--)
                        @php
                            $countForStar = (int) ($distribution[$star] ?? 0);
                            $pct = $totalReviewsCount > 0 ? round(($countForStar / $totalReviewsCount) * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-2 text-xs">
                            <span class="w-8 font-bold text-gray-700 dark:text-gray-200">{{ $star }} ★</span>
                            <div class="flex-1 h-2 rounded-full bg-gray-100 dark:bg-[#0a1424] overflow-hidden">
                                <div class="h-full bg-[#E89725] rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="w-8 text-end text-gray-400 dark:text-[#8B9EB7]">{{ $countForStar }}</span>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="lg:col-span-8 space-y-4">
                @forelse($reviewsPaginator as $review)
                    <div class="p-6 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] shadow-sm space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <div class="flex items-center text-[#E89725]">
                                    @for($s = 1; $s <= 5; $s++)
                                        <span class="material-symbols-outlined text-base" style="{{ $s <= $review->rating ? "font-variation-settings: 'FILL' 1;" : '' }}">star</span>
                                    @endfor
                                </div>
                                @if($review->title)
                                    <h3 class="font-bold text-sm text-gray-900 dark:text-white">{{ $review->title }}</h3>
                                @endif
                            </div>
                            @if($review->is_verified_purchase)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">
                                    {{ $isArReviews ? 'شراء موثق' : 'Verified Purchase' }}
                                </span>
                            @endif
                        </div>

                        @if($review->comment)
                            <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $review->comment }}</p>
                        @endif

                        <div class="text-[11px] text-gray-400 dark:text-[#8B9EB7] flex flex-wrap items-center gap-2 pt-1">
                            <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $review->user?->name ?? ($isArReviews ? 'عميل شعبياتي' : 'Shaabyati Shopper') }}</span>
                            @if($review->store)
                                <span>·</span>
                                <span>{{ $isArReviews ? ($review->store->name_ar ?? $review->store->name_en) : ($review->store->name_en ?? $review->store->name_ar) }}</span>
                            @endif
                            <span>·</span>
                            <span>{{ $review->created_at?->format('M d, Y') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-8 rounded-3xl bg-white dark:bg-[#132238] border border-gray-100 dark:border-[#1e3557] text-center text-sm text-gray-400 dark:text-[#8B9EB7]">
                        {{ $isArReviews ? 'لا توجد تقييمات لهذا المنتج حتى الآن.' : 'No verified customer reviews yet for this product.' }}
                    </div>
                @endforelse

                @if($reviewsPaginator->hasPages())
                    <div class="pt-2">{{ $reviewsPaginator->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

