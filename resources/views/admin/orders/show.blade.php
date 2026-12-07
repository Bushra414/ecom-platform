@extends('admin.layouts.app')

@section('title', $order->order_number . ' — ' . __('admin.nav.orders'))

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $currency = $order->currency ?? config('storefront.currency', 'EGP');
    $shipping = is_array($order->shipping_address) ? $order->shipping_address : [];
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
                <span>/</span>
                <a href="{{ route($lp.'admin.orders.index') }}" class="hover:text-white transition">{{ __('admin.nav.orders') }}</a>
                <span>/</span>
                <span class="text-[#E89725] font-mono">{{ $order->order_number }}</span>
            </div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3">
                <span class="font-mono">{{ $order->order_number }}</span>
                <span class="text-xs px-3 py-1 rounded-full border {{ $order->statusBadgeClasses() }}">
                    {{ $order->statusLabel() }}
                </span>
                <span class="text-xs px-3 py-1 rounded-full bg-[#182a45] text-[#E89725]">
                    {{ $order->payment_status }} ({{ $order->payment_method }})
                </span>
            </h1>
        </div>
        <a href="{{ route($lp.'admin.orders.index') }}" class="px-4 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-xs font-semibold text-white hover:bg-[#182a45]">
            {{ $isAr ? 'العودة للطلبات' : 'Back to Orders' }}
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs space-y-1">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h2 class="text-sm font-bold text-white">{{ $isAr ? 'ملخص العميل والفاتورة' : 'Customer & Totals' }}</h2>
            <div class="text-[#8B9EB7]">{{ $isAr ? 'العميل:' : 'Customer:' }} <strong class="text-white">{{ $order->customer?->name }}</strong> ({{ $order->customer?->phone }})</div>
            <div class="text-[#8B9EB7]">{{ $isAr ? 'المجموع الفرعي:' : 'Subtotal:' }} <strong class="text-white">{{ number_format((float) $order->subtotal, 2) }} {{ $currency }}</strong></div>
            <div class="text-[#8B9EB7]">{{ $isAr ? 'التوصيل:' : 'Shipping:' }} <strong class="text-white">{{ number_format((float) $order->shipping_fee, 2) }} {{ $currency }}</strong></div>
            <div class="text-[#8B9EB7]">{{ $isAr ? 'الإجمالي:' : 'Total:' }} <strong class="text-[#E89725]">{{ number_format((float) $order->total_amount, 2) }} {{ $currency }}</strong></div>
        </div>

        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h2 class="text-sm font-bold text-white">{{ $isAr ? 'عنوان التوصيل' : 'Shipping Snapshot' }}</h2>
            @if(!empty($shipping))
                <div class="text-white font-semibold">{{ $shipping['recipient_name'] ?? '' }} · {{ $shipping['phone'] ?? '' }}</div>
                <div class="text-[#8B9EB7]">{{ implode(', ', array_filter([$shipping['governorate'] ?? null, $shipping['city'] ?? null])) }}</div>
                <div class="text-[#8B9EB7]">{{ $shipping['street_address'] ?? '' }}</div>
            @else
                <div class="text-[#8B9EB7]">{{ $isAr ? 'استلام من المتجر' : 'Store Counter Pickup' }}</div>
            @endif
        </div>
    </div>

    @foreach($order->suborders as $suborder)
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#1e3557]">
                <div>
                    <h3 class="text-base font-bold text-white">
                        {{ $suborder->store?->name_en ?? $suborder->store?->name_ar }}
                        <span class="text-xs font-mono text-[#E89725] ms-2">{{ $suborder->suborder_number }}</span>
                    </h3>
                    <p class="text-xs text-[#8B9EB7]">
                        {{ $suborder->fulfillment_type }} ·
                        @if($suborder->delivery_otp_verified_at)
                            <span class="text-emerald-400">OTP Verified ({{ $suborder->delivery_otp_verified_at->format('Y-m-d H:i') }})</span>
                        @elseif($suborder->hasDeliveryOtp())
                            <span class="text-[#E89725]">OTP Issued (Customer Handover Active)</span>
                        @endif
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $suborder->statusBadgeClasses() }}">
                        {{ $isAr ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}
                    </span>
                    <span class="font-mono font-bold text-sm text-[#E89725]">{{ number_format((float) $suborder->total_amount, 2) }} {{ $currency }}</span>
                </div>
            </div>

            <div class="divide-y divide-[#1e3557] text-xs">
                @foreach($suborder->items as $item)
                    <div class="py-2 flex items-center justify-between text-white">
                        <span>{{ $item->quantity }}x {{ $item->product_name_en ?: $item->product_name_ar }}</span>
                        <span class="font-mono">{{ number_format((float) $item->total_price, 2) }} {{ $currency }}</span>
                    </div>
                @endforeach
            </div>

            @if(!in_array($suborder->status, ['delivered', 'completed', 'cancelled', 'rejected', 'refunded'], true))
                <form method="POST" action="{{ route($lp.'admin.orders.suborders.cancel', [$order, $suborder]) }}" class="pt-3 border-t border-[#1e3557] flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="text" name="notes" required minlength="3" placeholder="{{ $isAr ? 'سبب إلغاء الإدارة للشحنة...' : 'Admin cancellation reason...' }}"
                           class="flex-1 min-w-[220px] px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-xs text-white outline-none">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                        {{ $isAr ? 'إلغاء الشحنة إدارياً' : 'Cancel Suborder (Admin)' }}
                    </button>
                </form>
            @endif

            @if($suborder->statusHistory->isNotEmpty())
                <div class="pt-3 border-t border-[#1e3557] space-y-1.5 text-xs">
                    <div class="text-[11px] font-bold text-[#8B9EB7]">{{ $isAr ? 'سجل الحالة:' : 'Status History:' }}</div>
                    @foreach($suborder->statusHistory as $hist)
                        <div class="flex justify-between text-[#8B9EB7]">
                            <span><strong class="text-white">{{ $hist->to_status }}</strong> ({{ $hist->actor_type }}) — {{ $hist->notes }}</span>
                            <span class="font-mono">{{ $hist->created_at?->format('Y-m-d H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($suborder->negotiations->isNotEmpty())
                <div id="negotiation-evidence-{{ $suborder->public_id }}" class="pt-4 border-t border-[#1e3557] space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="font-bold text-[#E89725]">
                            {{ $isAr ? 'سجل التفاوض والمحادثة المحفوظ (لحل النزاعات)' : 'Saved Negotiation & Chat Transcript (Dispute Evidence)' }}
                        </h4>
                    </div>

                    @foreach($suborder->negotiations as $neg)
                        <div class="p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-[#182a45] text-white font-bold">{{ $neg->status->label($isAr ? 'ar' : 'en') }}</span>
                                    @if($neg->locked_at)
                                        <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                            {{ $isAr ? 'مغلق ومحفوظ' : 'Locked & Archived' }} ({{ $neg->locked_at->format('Y-m-d H:i') }})
                                        </span>
                                    @endif
                                    @if($neg->trashed())
                                        <span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-500/30">
                                            {{ $isAr ? 'محذوف مؤقتاً' : 'Soft-Deleted' }} ({{ $neg->deleted_at->format('Y-m-d H:i') }})
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[#8B9EB7] font-mono">
                                    @if($neg->original_unit_price)
                                        Orig: {{ number_format((float) $neg->original_unit_price, 2) }} {{ $currency }}
                                    @endif
                                    @if($neg->proposed_unit_price)
                                        · Prop: {{ number_format((float) $neg->proposed_unit_price, 2) }} {{ $currency }}
                                    @endif
                                    @if($neg->accepted_unit_price)
                                        · <span class="text-emerald-400 font-bold">Agreed: {{ number_format((float) $neg->accepted_unit_price, 2) }} {{ $currency }}</span>
                                    @endif
                                </div>
                            </div>

                            @if($neg->offers->isNotEmpty())
                                <div class="space-y-1">
                                    <div class="text-[11px] font-bold text-[#8B9EB7]">{{ $isAr ? 'سجل العروض:' : 'Offer History:' }}</div>
                                    @foreach($neg->offers as $offer)
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300 bg-[#132238] px-3 py-1.5 rounded-lg">
                                            <span>
                                                <strong class="text-white">{{ ucfirst($offer->sender_role) }}</strong>
                                                ({{ $offer->sender?->name ?? 'User' }})
                                                → <span class="font-mono text-[#E89725]">{{ number_format((float) $offer->offered_unit_price, 2) }} {{ $currency }}</span>
                                                <span class="text-[#8B9EB7]">[{{ $offer->status }}]</span>
                                                @if($offer->note) — {{ $offer->note }} @endif
                                            </span>
                                            <span class="font-mono text-[#8B9EB7]">{{ $offer->created_at?->format('Y-m-d H:i') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($neg->messages->isNotEmpty())
                                <div class="space-y-1.5">
                                    <div class="text-[11px] font-bold text-[#8B9EB7]">{{ $isAr ? 'نص المحادثة:' : 'Chat Transcript:' }}</div>
                                    <div class="space-y-1.5 max-h-64 overflow-y-auto pr-1">
                                        @foreach($neg->messages as $msg)
                                            <div class="p-2.5 rounded-lg bg-[#132238] border border-[#1e3557]/70 space-y-1">
                                                <div class="flex items-center justify-between text-[10px] text-[#8B9EB7]">
                                                    <span class="font-bold text-white">{{ ucfirst($msg->sender_role) }} · {{ $msg->sender?->name ?? 'System' }}</span>
                                                    <span class="font-mono">{{ $msg->created_at?->format('Y-m-d H:i:s') }}</span>
                                                </div>
                                                <p class="text-slate-200">{{ $msg->body }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>
@endsection
