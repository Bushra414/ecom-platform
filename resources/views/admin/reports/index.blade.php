@extends('admin.layouts.app')

@section('title', 'Analytics & Operational Reports')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'التحليلات والتقارير التشغيلية' : 'Marketplace Analytics & Operational Reports' }}</h1>
            <p class="text-xs text-[#8B9EB7]">Computed directly from verified database records.</p>
        </div>
        <a href="{{ route($lp.'admin.reports.export', request()->query()) }}" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold text-xs">Export CSV</a>
    </div>

    <form method="GET" class="grid grid-cols-2 md:grid-cols-6 gap-2 p-4 rounded-xl bg-[#132238] border border-[#1e3557] text-xs">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <select name="merchant_id" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <option value="">All Merchants</option>
            @foreach($merchants as $m) <option value="{{ $m->id }}" @selected((string)$merchantId === (string)$m->id)>{{ $m->display_name }}</option> @endforeach
        </select>
        <select name="market_id" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <option value="">All Districts</option>
            @foreach($markets as $mk) <option value="{{ $mk->id }}" @selected((string)$marketId === (string)$mk->id)>{{ $mk->name_en ?: $mk->name_ar }}</option> @endforeach
        </select>
        <select name="order_status" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <option value="">All Order Statuses</option>
            @foreach(['pending', 'confirmed', 'processing', 'completed', 'cancelled'] as $st)
                <option value="{{ $st }}" @selected($orderStatus === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="py-2 px-4 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold">Apply Filters</button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase">Sales Reports</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Merchandise Sales:</span><span class="font-mono text-white font-bold">{{ number_format($salesVolume, 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Suborder Volume:</span><span class="font-mono text-white font-bold">{{ $salesCount }}</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Avg Order Value:</span><span class="font-mono text-[#E89725] font-bold">{{ number_format($avgOrderValue, 2) }} EGP</span></div>
        </div>
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase">Marketplace Health</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Merchants (V / U):</span><span class="font-mono text-white">{{ $marketplace['verified_merchants'] }} / {{ $marketplace['unverified_merchants'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Stores (Act / Inact):</span><span class="font-mono text-white">{{ $marketplace['active_stores'] }} / {{ $marketplace['inactive_stores'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Canonical Products:</span><span class="font-mono text-white">{{ $marketplace['canonical_products'] }}</span></div>
        </div>
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase">Delivery Reports</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Delivery / Completed:</span><span class="font-mono text-white">{{ $delivery['delivery_volume'] }} / {{ $delivery['completed_deliveries'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Avg Delivery Cost:</span><span class="font-mono text-white">{{ number_format($delivery['avg_delivery_cost'], 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Subsidy Spend:</span><span class="font-mono text-amber-300">{{ number_format($delivery['total_subsidies'], 2) }} EGP</span></div>
        </div>
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase">Customer Reports</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Registered / Active:</span><span class="font-mono text-white">{{ $customers['registered'] }} / {{ $customers['active'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Repeat Purchasers:</span><span class="font-mono text-emerald-400">{{ $customers['repeat'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Cancellation Rate:</span><span class="font-mono text-rose-400">{{ $customers['cancellation_rate'] }}%</span></div>
        </div>
    </div>
</div>
@endsection
