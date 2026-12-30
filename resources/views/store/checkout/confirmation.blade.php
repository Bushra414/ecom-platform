@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'تم استلام طلبك بنجاح — شعبياتي' : 'Order Confirmed — Shaabyati')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currency = $order->currency ?? 'EGP';
    $storeCount = $order->suborders->count();
    $hasCourier = $order->suborders->contains(fn ($s): bool => $s->fulfillment_type !== 'store_pickup');
    $pricingSnapshot = is_array($order->delivery_pricing_snapshot_json) ? $order->delivery_pricing_snapshot_json : [];
    $codFee = (float) ($pricingSnapshot['cod_fee'] ?? 0);
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 py-6 space-y-4">
    <!-- Compact Confirmation Card -->
    <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-2xl overflow-hidden shadow-sm">
        <div class="p-6 text-center space-y-3 border-b border-outline-variant/20">
            <div class="w-12 h-12 mx-auto rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                <span class="material-symbols-outlined text-3xl">check_circle</span>
            </div>

            <div class="space-y-1">
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#0E1B2E]">
                    {{ $isAr ? 'تم تأكيد طلبك!' : 'Order confirmed!' }}
                </h1>
                <p class="text-xs text-on-surface-variant flex flex-wrap items-center justify-center gap-2">
                    <span class="font-mono font-bold text-[#0E1B2E]">{{ $order->order_number }}</span>
                    <span>·</span>
                    <span>{{ $order->paymentMethodLabel() }}</span>
                    <span>·</span>
                    <span class="px-2 py-0.5 rounded-full bg-[#E89725]/15 font-extrabold text-[#0E1B2E] font-mono tabular-nums">
                        {{ $currency }} {{ number_format((float) $order->total_amount, 2) }}
                    </span>
                </p>
            </div>

            @if($hasCourier)
                <p class="inline-flex items-center gap-1.5 text-[11px] text-on-surface-variant bg-surface-container-low/70 border border-outline-variant/20 rounded-lg px-3 py-1.5">
                    <span class="material-symbols-outlined text-sm text-[#E89725]">verified_user</span>
                    <span>
                        {{ $isAr
                            ? 'سيظهر رمز التسليم (6 أرقام) في صفحة تتبع الطلب بمجرد جاهزية جميع المتاجر.'
                            : 'Your 6-digit delivery code will appear on the tracking page once all stores are ready.' }}
                    </span>
                </p>
            @endif
        </div>

        <!-- Stores List (price shown once per item) -->
        <div class="divide-y divide-outline-variant/20">
            <div class="px-5 py-2.5 bg-surface-container-low/40 flex items-center justify-between text-[11px] font-bold text-on-surface-variant">
                <span>{{ $isAr ? "المتاجر ({$storeCount})" : "Stores ({$storeCount})" }}</span>
                <span>{{ $hasCourier ? ($isAr ? 'توصيل لباب المنزل' : 'Doorstep Delivery') : ($isAr ? 'استلام من المتجر' : 'Store Pickup') }}</span>
            </div>

            @foreach($order->suborders as $suborder)
                <div class="px-5 py-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-[#0E1B2E] truncate">
                                {{ $isAr ? ($suborder->store?->name_ar ?? 'متجر') : ($suborder->store?->name_en ?? $suborder->store?->name_ar ?? 'Store') }}
                            </p>
                            <p class="text-[11px] text-on-surface-variant font-mono">{{ $suborder->suborder_number }}</p>
                        </div>
                        @if($suborder->fulfillment_type === 'store_pickup' && $suborder->pickup_code)
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold font-mono shrink-0">
                                {{ $suborder->pickup_code }}
                            </span>
                        @endif
                    </div>

                    <ul class="space-y-1 text-xs text-on-surface-variant">
                        @foreach($suborder->items as $item)
                            <li class="flex items-center justify-between gap-3">
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-bold text-[#E89725] shrink-0">{{ $item->quantity }}x</span>
                                    <span class="truncate">{{ $isAr ? ($item->product_name_ar ?: $item->product_name_en) : ($item->product_name_en ?: $item->product_name_ar) }}</span>
                                    @if(!empty($item->selected_color) && (!empty($item->selected_color['name']) || !empty($item->selected_color['hex'])))
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-white border border-outline-variant/30 text-[10px] shrink-0">
                                            @if(!empty($item->selected_color['hex']))
                                                <span class="w-2 h-2 rounded-full border border-black/10" style="background-color: {{ $item->selected_color['hex'] }}"></span>
                                            @endif
                                            <span>{{ $item->selected_color['name'] ?? '' }}</span>
                                        </span>
                                    @endif
                                </span>
                                <span class="font-bold text-[#0E1B2E] font-mono shrink-0 tabular-nums">{{ $currency }} {{ number_format((float) $item->total_price, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <!-- Order Totals Breakdown -->
        <div class="px-5 py-4 border-t border-outline-variant/20 bg-surface-container-low/25 space-y-1.5 text-xs">
            <div class="flex items-center justify-between text-on-surface-variant">
                <span>{{ $isAr ? 'المنتجات' : 'Subtotal' }}</span>
                <span class="font-mono font-semibold text-[#0E1B2E] tabular-nums">{{ $currency }} {{ number_format((float) $order->subtotal, 2) }}</span>
            </div>
            <div class="flex items-center justify-between text-on-surface-variant">
                <span>{{ $isAr ? 'رسوم التوصيل' : 'Delivery fee' }}</span>
                <span class="font-mono font-semibold text-[#0E1B2E] tabular-nums">
                    {{ (float) $order->shipping_fee > 0 ? $currency.' '.number_format((float) $order->shipping_fee, 2) : ($isAr ? 'مجاني' : 'FREE') }}
                </span>
            </div>
            @if($codFee > 0)
                <div class="flex items-center justify-between text-on-surface-variant">
                    <span>{{ $isAr ? 'رسوم الدفع عند الاستلام' : 'COD fee' }}</span>
                    <span class="font-mono font-semibold text-[#0E1B2E] tabular-nums">{{ $currency }} {{ number_format($codFee, 2) }}</span>
                </div>
            @endif
            @if((float) $order->discount_amount > 0)
                <div class="flex items-center justify-between text-emerald-700">
                    <span>{{ $isAr ? 'الخصم' : 'Discount' }}</span>
                    <span class="font-mono font-semibold tabular-nums">-{{ $currency }} {{ number_format((float) $order->discount_amount, 2) }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between pt-2 mt-1 border-t border-outline-variant/25 text-sm">
                <span class="font-extrabold text-[#0E1B2E]">{{ $isAr ? 'الإجمالي' : 'Total' }}</span>
                <span class="font-extrabold text-[#E89725] font-mono tabular-nums">{{ $currency }} {{ number_format((float) $order->total_amount, 2) }}</span>
            </div>
        </div>

        <!-- Actions Footer -->
        <div class="px-5 py-4 bg-surface-container-low/40 border-t border-outline-variant/20 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route($lp.'customer.orders.show', $order->public_id) }}" class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm bg-[#0E1B2E] text-white hover:bg-[#1a2e4c] transition shadow-sm">
                {{ $isAr ? 'متابعة حالة الطلب' : 'Track Order Status' }}
            </a>
            <a href="{{ route($lp.'store.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ $isAr ? 'مواصلة التسوق' : 'Continue Shopping' }}
            </a>
        </div>
    </div>
</div>
@endsection
