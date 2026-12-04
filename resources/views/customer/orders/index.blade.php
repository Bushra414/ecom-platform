@extends('customer.layouts.app')

@section('customer_title', app()->getLocale() === 'ar' ? 'طلباتي واستلام الفروع' : 'My Orders & Shipments')

@section('customer_content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $filters = [
        'all' => __('customer.orders.all'),
        'active' => __('customer.orders.active'),
        'completed' => __('customer.orders.completed'),
        'cancelled' => __('customer.orders.cancelled'),
    ];
@endphp

<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-5 border-b border-[#1e3557]">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1.5">
                <a href="{{ route($lp.'customer.dashboard') }}" class="hover:text-white transition-colors">
                    {{ __('customer.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-[#E89725] font-medium">{{ __('customer.nav.orders') }}</span>
            </div>
            <h1 class="text-xl font-semibold text-white">
                {{ $isAr ? 'طلباتي وتتبع الشحنات' : 'My Orders & Shipments' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1 max-w-xl">
                {{ $isAr
                    ? 'تتبع شحنات المتاجر، رموز الاستلام OTP، طلبات الإلغاء والاسترجاع القانوني خلال ١٤ يوماً.'
                    : 'Track shipments, view pickup codes, cancel pending orders, or open 14-day return requests.' }}
            </p>
        </div>

        <!-- Filter Tabs -->
        <div class="flex items-center gap-1.5 flex-wrap shrink-0">
            @foreach($filters as $key => $label)
                <a href="{{ route($lp.'customer.orders.index', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ ($statusFilter ?? 'all') === $key ? 'bg-[#E89725] text-[#0E1B2E] font-semibold' : 'bg-[#132238] text-[#8B9EB7] border border-[#1e3557] hover:text-white hover:bg-[#182a45]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="space-y-3">
        @forelse($orders as $order)
            @php
                $storeLabels = $order->suborders->map(function ($sub) use ($isAr): string {
                    $store = $isAr ? ($sub->store?->name_ar ?? $sub->store?->name_en ?? 'متجر') : ($sub->store?->name_en ?? $sub->store?->name_ar ?? 'Store');
                    $market = $isAr ? ($sub->store?->market?->name_ar ?? $sub->store?->market?->name_en) : ($sub->store?->market?->name_en ?? $sub->store?->market?->name_ar);

                    return $market ? "{$store} ({$market})" : $store;
                })->unique()->implode(' · ');
            @endphp
            <div class="px-5 py-4 rounded-xl bg-[#132238] border border-[#1e3557] hover:bg-[#182a45]/40 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono text-sm font-semibold text-white">{{ $order->order_number }}</span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-medium border {{ $order->statusBadgeClasses() }}">
                            {{ $order->statusLabel() }}
                        </span>
                        @if($refundBadge = $order->refundSummaryBadge())
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold border {{ $refundBadge['badge_classes'] }}">
                                <span class="material-symbols-outlined text-[13px]">{{ $refundBadge['icon'] }}</span>
                                <span>{{ $refundBadge['label'] }}</span>
                                @if(in_array($refundBadge['status'], ['approved', 'pending', 'under_review'], true))
                                    <span class="font-mono">· {{ number_format($refundBadge['amount'], 2) }} {{ $order->currency ?? 'EGP' }}</span>
                                @endif
                            </span>
                        @endif
                        <span class="text-xs text-[#5D7290]">{{ $order->created_at?->format('M d, Y · h:i A') }}</span>
                    </div>

                    <p class="text-xs text-slate-300 font-medium truncate">
                        {{ $storeLabels ?: ($isAr ? 'متاجر شعبياتي المعتمدة' : 'Shaabyati Partner Stores') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#8B9EB7]">
                        <span>{{ $order->suborders->count() }} {{ $isAr ? 'شحنة متجر' : Str::plural('shipment', $order->suborders->count()) }}</span>
                        <span>·</span>
                        <span>{{ $order->paymentMethodLabel() }}</span>
                        <span>·</span>
                        <strong class="text-[#E89725] font-mono tabular-nums">
                            {{ number_format((float) $order->total_amount, 2) }} {{ $order->currency ?? 'EGP' }}
                        </strong>
                    </div>
                </div>

                <div class="shrink-0">
                    <a href="{{ route($lp.'customer.orders.show', $order->public_id) }}"
                       class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#E89725] text-[#0E1B2E] hover:bg-[#d77a0a] transition-colors inline-flex items-center gap-1.5">
                        <span>{{ $isAr ? 'تتبع وإدارة الطلب' : 'Track & Manage' }}</span>
                        <span class="material-symbols-outlined text-base rtl-flip">arrow_forward</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="p-12 rounded-xl bg-[#132238] border border-[#1e3557] text-center space-y-4">
                <div class="w-10 h-10 mx-auto rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-center text-[#E89725]">
                    <span class="material-symbols-outlined text-xl">inventory_2</span>
                </div>
                <p class="text-sm text-[#8B9EB7]">
                    {{ $isAr ? 'لا توجد طلبات تطابق هذا الفلتر حالياً.' : 'No orders match this status filter yet.' }}
                </p>
                <a href="{{ route($lp.'store.index') }}" class="px-5 py-2 rounded-xl font-semibold text-xs bg-[#E89725] text-[#0E1B2E] hover:bg-[#d77a0a] transition-colors inline-flex items-center gap-2">
                    {{ __('customer.nav.browse_store') }}
                </a>
            </div>
        @endforelse
    </div>

    @if($orders->hasPages())
        <div class="pt-2">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
