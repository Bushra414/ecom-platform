@extends('admin.layouts.app')

@section('title', 'Financial Administration')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'الإدارة المالية والتقارير' : 'Financial Overview & Statements' }}</h1>
            <p class="text-xs text-[#8B9EB7]">Separates merchandise revenue, platform commissions, refunds, settlements, and delivery subsidies.</p>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ route($lp.'admin.finance.merchant-statement') }}" class="px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white">Merchant Statements</a>
            <a href="{{ route($lp.'admin.finance.delivery-statement') }}" class="px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white">Delivery Statement</a>
            <a href="{{ route($lp.'admin.finance.ledger') }}" class="px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white">Ledger & Discrepancies</a>
            <a href="{{ route($lp.'admin.finance.export', ['type' => 'commissions']) }}" class="px-3 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Export Ledger CSV</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase tracking-wider">Merchandise & Commission</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Total Merchandise Value:</span><span class="font-mono text-white font-bold">{{ number_format($totalMerchandiseValue, 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Total Commission Generated:</span><span class="font-mono text-emerald-400 font-bold">{{ number_format($totalCommission, 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Approved Refunds:</span><span class="font-mono text-rose-400 font-bold">{{ number_format($totalRefunds, 2) }} EGP</span></div>
        </div>

        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase tracking-wider">Merchant Settlements</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Amounts Settled (Paid/Reconciled):</span><span class="font-mono text-emerald-400 font-bold">{{ number_format($settledAmount, 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Pending Settlement Batches:</span><span class="font-mono text-[#E89725] font-bold">{{ number_format($pendingSettlementAmount, 2) }} EGP</span></div>
            <a href="{{ route($lp.'admin.settlements.index') }}" class="inline-block text-[#E89725] hover:underline pt-1">Manage Settlements →</a>
        </div>

        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-2">
            <h3 class="font-bold text-white uppercase tracking-wider">Delivery Finances</h3>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Gross Delivery Cost:</span><span class="font-mono text-white font-bold">{{ number_format($grossDeliveryCost, 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Platform Delivery Subsidies:</span><span class="font-mono text-amber-300 font-bold">{{ number_format($platformDeliverySubsidies, 2) }} EGP</span></div>
            <div class="flex justify-between"><span class="text-[#8B9EB7]">Customer Contributions:</span><span class="font-mono text-emerald-400 font-bold">{{ number_format($customerDeliveryContributions, 2) }} EGP</span></div>
        </div>
    </div>

    <!-- Delivery Subsidy Budget Monitor -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-5 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-white">Delivery Subsidy Budget Monitor</h2>
                <p class="text-[#8B9EB7]">Tracks platform-funded subsidy burn, tier utilization, cap impact, and unmatched courier orders.</p>
            </div>
        </div>

        <form method="GET" action="{{ route($lp.'admin.finance.overview') }}" class="grid grid-cols-1 md:grid-cols-6 gap-2 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white" title="From Date">
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white" title="To Date">
            <select name="tier_id" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                <option value="">All Subsidy Tiers</option>
                @foreach(($subsidyTiers ?? []) as $t)
                    <option value="{{ $t->id }}" @selected(($tierId ?? null) === $t->id)>{{ $t->name_en }} ({{ number_format($t->effectivePercentage(), 0) }}%)</option>
                @endforeach
            </select>
            <select name="market_id" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                <option value="">All Districts</option>
                @foreach(($markets ?? []) as $m)
                    <option value="{{ $m->id }}" @selected(($marketId ?? null) === $m->id)>{{ $m->name_en }}</option>
                @endforeach
            </select>
            <select name="status" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                <option value="">All Non-Cancelled</option>
                @foreach(['pending', 'confirmed', 'completed', 'delivered', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected(($statusFilter ?? null) === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="submit" class="py-2 px-3 rounded bg-[#E89725] text-[#0E1B2E] font-bold">Filter Report</button>
        </form>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block">Today's Subsidy Burn</span>
                <span class="text-amber-300 font-mono font-bold text-sm">{{ number_format($dailySubsidies ?? 0, 2) }} EGP</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block">Month-to-Date Subsidy</span>
                <span class="text-amber-300 font-mono font-bold text-sm">{{ number_format($monthlySubsidies ?? 0, 2) }} EGP</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block">Avg Subsidy / Completed Order</span>
                <span class="text-white font-mono font-bold text-sm">{{ number_format($avgSubsidyPerCompletedOrder ?? 0, 2) }} EGP</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block">Subsidy % of Merchandise</span>
                <span class="text-white font-mono font-bold text-sm">{{ number_format($subsidyShareOfMerchandisePct ?? 0, 2) }}%</span>
            </div>
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                <span class="text-[#8B9EB7] block">Unmatched Tier Orders</span>
                <span class="text-rose-300 font-mono font-bold text-sm">{{ $unmatchedTierOrdersCount ?? 0 }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#1e3557] text-[#8B9EB7]">
                        <th class="py-2 pr-4">Subsidy Tier</th>
                        <th class="py-2 pr-4">Range [Min, Max)</th>
                        <th class="py-2 pr-4">Rate / Cap</th>
                        <th class="py-2 pr-4">Orders</th>
                        <th class="py-2 pr-4">Gross Delivery</th>
                        <th class="py-2 pr-4">Platform Subsidy</th>
                        <th class="py-2 pr-4">Customer Paid</th>
                        <th class="py-2">Avg Subsidy</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]/50">
                    @forelse(($tierBreakdown ?? []) as $row)
                        <tr>
                            <td class="py-2.5 pr-4 text-white font-bold">{{ $row['tier']->name_en }}</td>
                            <td class="py-2.5 pr-4 font-mono text-[#8B9EB7]">[{{ number_format($row['tier']->min_order_value, 0) }}, {{ $row['tier']->max_order_value !== null ? number_format($row['tier']->max_order_value, 0) : '∞' }})</td>
                            <td class="py-2.5 pr-4 font-mono text-[#8B9EB7]">{{ number_format($row['tier']->effectivePercentage(), 0) }}% · Cap {{ $row['tier']->max_platform_subsidy !== null ? number_format($row['tier']->max_platform_subsidy, 0).' EGP' : 'None' }}</td>
                            <td class="py-2.5 pr-4 font-mono text-white">{{ $row['orders_count'] }}</td>
                            <td class="py-2.5 pr-4 font-mono text-white">{{ number_format($row['gross_total'], 2) }} EGP</td>
                            <td class="py-2.5 pr-4 font-mono text-amber-300 font-bold">{{ number_format($row['subsidy_total'], 2) }} EGP</td>
                            <td class="py-2.5 pr-4 font-mono text-emerald-400">{{ number_format($row['customer_total'], 2) }} EGP</td>
                            <td class="py-2.5 font-mono text-white">{{ number_format($row['avg_subsidy'], 2) }} EGP</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-3 text-[#8B9EB7]">No percentage subsidy tiers configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
