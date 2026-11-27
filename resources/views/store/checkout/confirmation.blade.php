@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'تم استلام طلبك بنجاح — شعبياتي' : 'Order Confirmed — Shaabyati')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
@endphp

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-8 text-center shadow-sm space-y-4">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
            <span class="material-symbols-outlined text-4xl">check_circle</span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0E1B2E]">
            {{ $isAr ? 'تم استلام طلبك بنجاح!' : 'Thank you! Your order has been confirmed.' }}
        </h1>

        <p class="text-sm text-on-surface-variant">
            {{ $isAr ? 'رقم الطلب المرجعي:' : 'Reference Order Number:' }}
            <span class="font-mono font-bold text-[#0E1B2E] ms-1">{{ $order->order_number }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-center gap-4 text-xs text-on-surface-variant pt-2">
            <span class="px-3 py-1.5 rounded-full bg-surface-container-low font-semibold text-[#0E1B2E]">
                {{ $order->paymentMethodLabel() }}
            </span>
            <span class="px-3 py-1.5 rounded-full bg-[#E89725]/15 font-extrabold text-[#0E1B2E]">
                {{ $order->currency ?? 'EGP' }} {{ number_format((float) $order->total_amount, 2) }}
            </span>
        </div>
    </div>

    <!-- Store Shipments Breakdown -->
    <div class="space-y-4">
        <h2 class="text-lg font-extrabold text-[#0E1B2E]">
            {{ $isAr ? 'تفاصيل الشحنات حسب المتجر' : 'Store Shipment Breakdown' }}
        </h2>

        @foreach($order->suborders as $suborder)
            <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-outline-variant/20">
                    <div>
                        <p class="font-bold text-sm text-[#0E1B2E]">
                            {{ $isAr ? ($suborder->store?->name_ar ?? 'متجر') : ($suborder->store?->name_en ?? $suborder->store?->name_ar ?? 'Store') }}
                        </p>
                        <p class="text-xs text-on-surface-variant font-mono">{{ $suborder->suborder_number }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if($suborder->fulfillment_type === 'store_pickup')
                            <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                                {{ $isAr ? 'استلام من المتجر' : 'Store Pickup' }}
                                @if($suborder->pickup_code)
                                    · {{ $isAr ? 'كود:' : 'Code:' }} <span class="font-mono">{{ $suborder->pickup_code }}</span>
                                @endif
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-800 border border-blue-200 font-bold">
                                {{ $isAr ? 'توصيل بالمندوب' : 'Courier Delivery' }}
                            </span>
                        @endif
                        <span class="font-extrabold text-[#0E1B2E]">
                            {{ $order->currency ?? 'EGP' }} {{ number_format((float) $suborder->total_amount, 2) }}
                        </span>
                    </div>
                </div>

                <ul class="space-y-2 text-xs text-on-surface-variant">
                    @foreach($suborder->items as $item)
                        <li class="flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <span>{{ $item->quantity }}x {{ $isAr ? ($item->product_name_ar ?: $item->product_name_en) : ($item->product_name_en ?: $item->product_name_ar) }}</span>
                                @if(!empty($item->selected_color) && (!empty($item->selected_color['name']) || !empty($item->selected_color['hex'])))
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-white border border-outline-variant/30 text-[10px]">
                                        @if(!empty($item->selected_color['hex']))
                                            <span class="w-2.5 h-2.5 rounded-full border border-black/10" style="background-color: {{ $item->selected_color['hex'] }}"></span>
                                        @endif
                                        <span>{{ $item->selected_color['name'] ?? '' }}</span>
                                    </span>
                                @endif
                            </span>
                            <span class="font-semibold text-[#0E1B2E]">{{ $order->currency ?? 'EGP' }} {{ number_format((float) $item->total_price, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                <p class="text-xs text-on-surface-variant bg-surface-container-low/60 rounded-xl px-3.5 py-2.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-base text-[#E89725]">verified_user</span>
                    <span>
                        {{ $isAr
                            ? 'سيظهر رمز التحقق OTP لتسليم الشحنة تلقائياً داخل صفحة تتبع الطلب بمجرد تجهيز الشحنة.'
                            : 'Your 6-digit Handover OTP will appear in your Order Tracking page as soon as the store prepares this shipment.' }}
                    </span>
                </p>
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
        <a href="{{ route($lp.'customer.orders.show', $order->public_id) }}" class="px-6 py-3 rounded-2xl font-bold text-sm bg-[#0E1B2E] text-white hover:bg-[#1a2e4c] transition shadow-sm">
            {{ $isAr ? 'متابعة حالة الطلب' : 'Track Order Status' }}
        </a>
        <a href="{{ route($lp.'store.index') }}" class="px-6 py-3 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
            {{ $isAr ? 'مواصلة التسوق' : 'Continue Shopping' }}
        </a>
    </div>
</div>
@endsection
