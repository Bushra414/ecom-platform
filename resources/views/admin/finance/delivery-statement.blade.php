@extends('admin.layouts.app')

@section('title', 'Delivery Financial Statement')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route($lp.'admin.finance.overview') }}" class="text-xs text-[#E89725] hover:underline">← Back to Financial Overview</a>
            <h1 class="text-2xl font-bold text-white mt-1">Delivery Financial Statement</h1>
        </div>
        <a href="{{ route($lp.'admin.finance.export', ['type' => 'delivery']) }}" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold text-xs">Export CSV</a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Gross Delivery</span><span class="text-white font-mono font-bold">{{ number_format($totals['gross_delivery_cost'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Customer Paid</span><span class="text-emerald-400 font-mono font-bold">{{ number_format($totals['customer_contribution'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Platform Subsidy</span><span class="text-amber-300 font-mono font-bold">{{ number_format($totals['platform_subsidy'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Driver Comp</span><span class="text-white font-mono font-bold">{{ number_format($totals['driver_compensation'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Unreconciled Cash</span><span class="text-rose-400 font-mono font-bold">{{ number_format($totals['unreconciled_cash'], 2) }} EGP</span></div>
    </div>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Order</th><th class="p-3">Driver</th><th class="p-3">Gross</th><th class="p-3">Subsidy</th><th class="p-3">Customer</th><th class="p-3">Cash Collected / Handed</th><th class="p-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($transactions as $tx)
                    <tr>
                        <td class="p-3 font-mono text-white">{{ $tx->order?->order_number ?? $tx->public_id }}</td>
                        <td class="p-3 text-white">{{ $tx->driver?->name_en ?? $tx->driver?->name_ar ?? '—' }}</td>
                        <td class="p-3 font-mono text-white">{{ number_format($tx->gross_delivery_cost, 2) }} EGP</td>
                        <td class="p-3 font-mono text-amber-300">{{ number_format($tx->platform_subsidy, 2) }} EGP</td>
                        <td class="p-3 font-mono text-emerald-400">{{ number_format($tx->customer_contribution, 2) }} EGP</td>
                        <td class="p-3 font-mono text-[#8B9EB7]">{{ number_format($tx->cash_collected, 2) }} / {{ number_format($tx->cash_handed_over, 2) }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-[#0a1424] text-[#E89725]">{{ $tx->reconciliation_status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-[#8B9EB7]">No delivery financial transactions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $transactions->links() }}</div>
</div>
@endsection
