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

                    <div class="pt-2">
                        <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'cart') }}"
                           class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            <span>{{ app()->getLocale() === 'ar' ? 'إضافة إلى سلة الشراء' : 'Add to Cart' }}</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="p-8 text-center space-y-3">
                    <p class="text-sm text-gray-500 dark:text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد عروض أسعار نشطة حالياً لهذا المنتج.' : 'No active store offers currently available for this product.' }}</p>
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
                                <a href="{{ url((app()->getLocale() === 'ar' ? 'ar/' : '') . 'cart') }}"
                                   class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm inline-block">
                                    {{ app()->getLocale() === 'ar' ? 'شراء من هذا المحل' : 'Buy from Store' }}
                                </a>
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
</div>
@endsection

