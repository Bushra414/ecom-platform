@extends('customer.layouts.app')

@section('customer_title', (app()->getLocale() === 'ar' ? 'تتبع الطلب — ' : 'Track Order — ') . $order->order_number)

@section('customer_content')
@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
    $currency = $currentLocale === 'ar' ? 'ج.م' : 'EGP';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-6 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'customer.dashboard') }}" class="hover:text-white transition-colors">
                    {{ __('customer.nav.dashboard') }}
                </a>
                <span>/</span>
                <a href="{{ route($lp.'customer.orders.index') }}" class="hover:text-white transition-colors">
                    {{ __('customer.nav.orders') }}
                </a>
                <span>/</span>
                <span class="text-[#E89725] font-semibold font-mono">{{ $order->order_number }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                <svg class="w-6 h-6 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'مسار وتتبع الطلب اللحظي (C-18)' : 'Live Order Tracking Timeline (C-18)' }}</span>
            </h1>
        </div>

        <button type="button" class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 border border-rose-500/30 transition self-start sm:self-center">
            {{ app()->getLocale() === 'ar' ? 'طلب استرجاع قانوني (14 يوماً - C-19)' : 'Request Return (14-Day Guarantee)' }}
        </button>
    </div>

    <!-- Live Milestones Timeline -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 shadow-sm">
        <h2 class="text-xs font-bold text-[#8B9EB7] uppercase tracking-wider">
            {{ app()->getLocale() === 'ar' ? 'حالة الشحنة ومراحل التنفيذ اللحظية:' : 'Live Shipment Milestones:' }}
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
            <div class="p-4 rounded-xl bg-[#0a1424] border border-emerald-500/40 text-white space-y-1">
                <div class="flex items-center gap-1.5 font-bold text-emerald-400">
                    <span>✓</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'تم تأكيد الطلب' : 'Confirmed' }}</span>
                </div>
                <div class="text-[11px] text-[#8B9EB7] font-mono">{{ $order->created_at->format('H:i') }}</div>
            </div>

            <div class="p-4 rounded-xl bg-[#0a1424] border border-[#E89725] text-white space-y-1">
                <div class="flex items-center gap-1.5 font-bold text-[#E89725]">
                    <span class="w-2 h-2 rounded-full bg-[#E89725] animate-pulse"></span>
                    <span>{{ app()->getLocale() === 'ar' ? 'المحل يجهز الطرد' : 'Preparing' }}</span>
                </div>
                <div class="text-[11px] text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'في شارع عبد العزيز' : 'Abdel Aziz St' }}</div>
            </div>

            <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] text-[#8B9EB7] space-y-1">
                <div class="font-bold text-white">{{ app()->getLocale() === 'ar' ? 'جاهز للاستلام / شحن' : 'Ready' }}</div>
                <div class="text-[11px]">{{ app()->getLocale() === 'ar' ? 'في انتظار التسليم' : 'Pending' }}</div>
            </div>

            <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] text-[#8B9EB7] space-y-1">
                <div class="font-bold text-white">{{ app()->getLocale() === 'ar' ? 'تم الاستلام بنجاح' : 'Delivered' }}</div>
                <div class="text-[11px]">{{ app()->getLocale() === 'ar' ? 'اكتمال الطلب' : 'Complete' }}</div>
            </div>
        </div>
    </div>

    <!-- Suborders Breakdown -->
    <div class="space-y-4">
        <h2 class="text-base font-bold text-white">
            {{ app()->getLocale() === 'ar' ? 'الشحنات ومحلات الشارع التجاري' : 'Store Suborders' }}
        </h2>

        @foreach($order->suborders as $suborder)
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 shadow-sm">
                <div class="flex items-center justify-between pb-3 border-b border-[#1e3557]">
                    <div>
                        <h3 class="font-bold text-sm text-white">{{ $suborder->store?->name_ar ?? 'محل معتمد' }}</h3>
                        <div class="text-xs text-[#8B9EB7]">{{ $suborder->store?->market?->name_ar ?? 'شارع عبد العزيز' }}</div>
                    </div>
                    <span class="text-xs px-2.5 py-0.5 rounded-full font-mono font-bold bg-[#1e3557] text-[#34d399] border border-[#27446e]">
                        {{ ucfirst($suborder->status) }}
                    </span>
                </div>

                @if($suborder->fulfillment_type === 'store_pickup' && $suborder->pickup_code)
                    <div class="p-4 rounded-xl bg-[#E89725]/10 border border-[#E89725]/30 flex items-center justify-between">
                        <span class="text-xs text-[#E89725] font-bold">{{ app()->getLocale() === 'ar' ? 'كود الاستلام من المحل:' : 'Counter Pickup Code:' }}</span>
                        <span class="font-mono font-black text-white text-base bg-[#0a1424] px-3 py-1 rounded-xl border border-[#1e3557]">{{ $suborder->pickup_code }}</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
