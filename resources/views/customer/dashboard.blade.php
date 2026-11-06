@extends('customer.layouts.app')

@section('customer_title', __('customer.nav.dashboard'))

@section('customer_content')
@php
    $currentLocale = app()->getLocale();
    $lp = $currentLocale === 'ar' ? 'ar.' : '';
    $currency = $currentLocale === 'ar' ? 'ج.م' : 'EGP';
@endphp

<div class="space-y-6">
    <!-- Top Welcome Banner -->
    <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <span class="text-[#E89725] font-semibold">{{ __('customer.portal_title') }}</span>
                <span>/</span>
                <span class="text-white">{{ __('customer.nav.dashboard') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                <span>{{ $currentLocale === 'ar' ? 'مرحباً، ' : 'Welcome, ' }} {{ $user->name ?? __('Shopper') }}</span>
                <span class="text-xs px-2 py-0.5 rounded-full font-mono bg-[#102d24] text-[#34d399] border border-[#1b4d3e]">
                    {{ __('customer.verified_account') }}
                </span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ $currentLocale === 'ar' ? 'متابعة الشحنات، الاستلام من فروع محلات الشوارع التجارية، وإدارة رصيد نايل باي.' : 'Track physical street orders, store pickup OTPs, and manage your NilePay balance.' }}
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route($lp.'customer.settings.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0a1424] hover:bg-[#182a45] text-xs font-semibold text-white border border-[#1e3557] transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span>{{ __('customer.nav.settings') }}</span>
            </a>

            <a href="{{ route($lp.'store.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d77a0a] text-xs font-semibold text-[#0E1B2E] transition-colors shadow-sm">
                <svg class="w-4 h-4 text-[#0E1B2E]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <span>{{ __('customer.nav.browse_store') }}</span>
            </a>
        </div>
    </div>

    <!-- Account Overview Strip (Orders, Balance, Active Street Hub) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Metric 1: Orders -->
        <div class="bg-[#132238] p-5 rounded-2xl border border-[#1e3557] shadow-sm">
            <div class="text-xs font-medium text-[#8B9EB7]">{{ __('Your Orders') }}</div>
            <div class="text-2xl font-bold font-mono text-white tracking-tight tabular-nums mt-1.5">
                {{ $orders->count() }}
            </div>
            <div class="text-xs text-[#8B9EB7] mt-2 flex items-center justify-between">
                <span>{{ __('Track street pickups & deliveries') }}</span>
                <a href="{{ route($lp.'customer.orders.index') }}" class="text-[#E89725] hover:underline font-semibold text-[11px]">
                    {{ __('customer.nav.orders') }} →
                </a>
            </div>
        </div>

        <!-- Metric 2: NilePay & Cashback Balance -->
        <div class="bg-[#132238] p-5 rounded-2xl border border-[#1e3557] shadow-sm">
            <div class="text-xs font-medium text-[#8B9EB7]">{{ __('Wallet & Installments') }}</div>
            <div class="text-2xl font-bold font-mono text-[#E89725] tracking-tight tabular-nums mt-1.5">
                {{ number_format($walletBalance, 2) }} <span class="text-xs font-normal text-[#8B9EB7]">{{ $currency }}</span>
            </div>
            <div class="text-xs text-[#34d399] mt-2 font-mono">
                {{ __('Available store credit') }}
            </div>
        </div>

        <!-- Metric 3: Active Delivery Area -->
        <div class="bg-[#132238] p-5 rounded-2xl border border-[#1e3557] shadow-sm">
            <div class="text-xs font-medium text-[#8B9EB7]">{{ __('Delivery Addresses') }}</div>
            <div class="text-2xl font-bold font-mono text-white tracking-tight tabular-nums mt-1.5">
                {{ $addresses->count() }} <span class="text-xs font-normal text-[#8B9EB7]">{{ __('saved') }}</span>
            </div>
            <div class="text-xs text-[#8B9EB7] mt-2">
                {{ __('Cairo & Giza delivery coverage') }}
            </div>
        </div>
    </div>

    <!-- Recent Orders & Store Fulfillment -->
    <div class="bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-md">
        <div class="p-5 border-b border-[#1e3557] flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-white">{{ __('Recent Orders & Pickups') }}</h2>
                <p class="text-xs text-[#8B9EB7] mt-0.5">{{ __('Real-time fulfillment from commercial street shops.') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-mono text-[#8B9EB7]">{{ $orders->count() }} {{ __('orders') }}</span>
                <a href="{{ route($lp.'customer.orders.index') }}" class="text-xs font-semibold text-[#E89725] hover:underline">
                    {{ __('customer.nav.orders') }} →
                </a>
            </div>
        </div>

        @if($orders->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left rtl:text-right text-xs text-[#E2EAF4]">
                    <thead class="bg-[#0a1424] text-[#8B9EB7] text-[11px] uppercase tracking-wider border-b border-[#1e3557]">
                        <tr>
                            <th class="px-5 py-3 font-medium">{{ __('Order #') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('Store / District') }}</th>
                            <th class="px-5 py-3 font-medium">{{ __('Date') }}</th>
                            <th class="px-5 py-3 font-medium text-right rtl:text-left">{{ __('Total Amount') }}</th>
                            <th class="px-5 py-3 font-medium text-right rtl:text-left">{{ __('Fulfillment Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($orders as $order)
                            <tr class="hover:bg-[#182a45]/50 transition-colors">
                                <td class="px-5 py-3.5 font-mono text-white">
                                    <a href="{{ route($lp.'customer.orders.show', $order->public_id) }}" class="text-[#E89725] hover:underline font-bold">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 text-[#8B9EB7]">
                                    <span class="text-white">{{ $order->suborders->first()?->store?->name ?? 'Abdel Aziz Electronics' }}</span>
                                    <span class="block text-[11px] text-[#5D7290]">Abdel Aziz Street</span>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-[#8B9EB7]">
                                    {{ $order->created_at->diffForHumans() }}
                                </td>
                                <td class="px-5 py-3.5 text-right rtl:text-left font-mono text-white font-medium">
                                    {{ number_format((float) $order->total_amount, 2) }} {{ $currency }}
                                </td>
                                <td class="px-5 py-3.5 text-right rtl:text-left">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34d399] bg-[#102d24] border border-[#1b4d3e]">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <!-- Realistic Baseline Order Preview -->
            <div class="p-8 text-center space-y-2">
                <div class="text-xs font-medium text-white">{{ __('No recent orders yet') }}</div>
                <p class="text-xs text-[#8B9EB7]">{{ __('Compare offers from physical shops on Abdel Aziz Street and El Bustan Mall.') }}</p>
                <div class="pt-2">
                    <a href="{{ route($lp.'store.index') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#E89725] text-xs font-semibold text-[#0E1B2E]">
                        {{ __('Start Shopping') }}
                    </a>
                </div>
            </div>
        @endif
    </div>

    <!-- Two-Column Split: Addresses & Merchant Partnership -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Saved Delivery Addresses -->
        <div id="addresses" class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-3 scroll-mt-28 shadow-sm">
            <div class="flex items-center justify-between border-b border-[#1e3557] pb-2.5">
                <h3 class="text-xs font-bold text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <span>{{ __('Saved Delivery Addresses') }}</span>
                </h3>
                <span class="text-[11px] text-[#5D7290] font-mono">{{ $addresses->count() }} {{ __('locations') }}</span>
            </div>
            <div class="space-y-2 text-xs">
                @forelse($addresses as $addr)
                    <div class="p-3.5 rounded-xl bg-[#0a1424] border border-[#1e3557] flex justify-between items-start">
                        <div>
                            <div class="font-semibold text-white">{{ $addr->title ?? __('Home') }}</div>
                            <div class="text-[11px] text-[#8B9EB7] mt-0.5">{{ $addr->street_address ?? 'Cairo, Egypt' }}</div>
                        </div>
                        @if($addr->is_default)
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#E89725] bg-[#2b2216] border border-[#3d2f1c]">
                                {{ __('Default') }}
                            </span>
                        @endif
                    </div>
                @empty
                    <div class="p-3.5 rounded-xl bg-[#0a1424] border border-[#1e3557] flex justify-between items-start">
                        <div>
                            <div class="font-semibold text-white">Cairo Primary Address</div>
                            <div class="text-[11px] text-[#8B9EB7] mt-0.5">Nasr City, Cairo · Geofenced delivery ready</div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34d399] bg-[#102d24] border border-[#1b4d3e]">
                            Active Pin
                        </span>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Sell on Shaabyati (Commercial Street Retailer Program) -->
        <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-3 flex flex-col justify-between shadow-sm">
            <div class="space-y-1.5">
                <span class="text-[10px] font-mono uppercase text-[#E89725] font-semibold block">{{ __('Commercial Street Merchants') }}</span>
                <h3 class="text-sm font-bold text-white">{{ __('Own a store on Abdel Aziz Street or El Bustan?') }}</h3>
                <p class="text-xs text-[#8B9EB7] leading-relaxed">
                    {{ __('List your physical inventory, reach shoppers across Egypt, and manage counter pickups with Shaabyati Merchant Workspace.') }}
                </p>
            </div>
            <div class="pt-3 border-t border-[#1e3557]">
                <a href="{{ route($lp.'merchant.register') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#E89725] hover:underline">
                    <span>{{ __('Register your store branch') }}</span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
