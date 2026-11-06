@extends('customer.layouts.app')

@section('customer_title', app()->getLocale() === 'ar' ? 'طلباتي واستلام الفروع' : 'My Orders & Store Pickups')

@section('customer_content')
@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
    $currency = $currentLocale === 'ar' ? 'ج.م' : 'EGP';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-6 shadow-md flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'customer.dashboard') }}" class="hover:text-white transition-colors">
                    {{ __('customer.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-[#E89725] font-semibold">{{ __('customer.nav.orders') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                <svg class="w-6 h-6 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'طلباتي السابقة والشحنات الحالية (C-17)' : 'My Orders & Store Pickups (C-17)' }}</span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'متابعة مسار شحن الطرود وتتبع أكواد الاستلام من فروع محلات الشوارع التجارية.' : 'Track physical street delivery couriers and counter pickup OTP verification codes.' }}
            </p>
        </div>

        <span class="text-xs font-mono px-3 py-1.5 rounded-xl bg-[#0a1424] text-[#8B9EB7] border border-[#1e3557]">
            {{ $orders->total() }} {{ __('orders') }}
        </span>
    </div>

    <!-- Orders List -->
    <div class="space-y-4">
        @forelse($orders as $order)
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725] transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-bold text-sm text-[#E89725]">{{ $order->order_number }}</span>
                        <span class="text-xs text-[#8B9EB7] font-mono">{{ $order->created_at->format('Y-m-d H:i') }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-[#1e3557] text-[#34d399] border border-[#27446e]">
                            {{ ucfirst($order->status) }}
                        </span>
                    </div>

                    <div class="text-xs text-[#8B9EB7]">
                        {{ $order->suborders->count() }} {{ app()->getLocale() === 'ar' ? 'شحنات من محلات شارع عبد العزيز' : 'packages from street stores' }} ·
                        <strong class="text-white font-mono text-sm">{{ number_format($order->total_amount, 2) }} {{ $currency }}</strong>
                    </div>
                </div>

                <div class="flex items-center gap-3 self-end sm:self-center shrink-0">
                    <a href="{{ route($lp.'customer.orders.show', $order->public_id) }}"
                       class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] text-[#0E1B2E] hover:bg-[#f5a438] transition shadow-sm inline-flex items-center gap-1.5">
                        <span>{{ app()->getLocale() === 'ar' ? 'تتبع مسار الشحنة' : 'Track Package' }}</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3">
                <p class="text-sm text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لم تقم بإجراء أي طلبات حتى الآن.' : 'You have no past orders.' }}</p>
                <div class="pt-2">
                    <a href="{{ route($lp.'store.index') }}" class="px-5 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] text-[#0E1B2E] inline-flex items-center gap-2">
                        <span>{{ app()->getLocale() === 'ar' ? 'ابدأ التسوق من الشوارع التجارية' : 'Shop Iconic Streets' }}</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    @if($orders->hasPages())
        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
