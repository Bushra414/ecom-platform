@extends('admin.layouts.app')

@section('title', 'Settlement Preview')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <a href="{{ route($lp.'admin.settlements.index') }}" class="text-xs text-[#E89725] hover:underline">← Back to Settlements</a>
        <h1 class="text-2xl font-bold text-white mt-1">Settlement Preview — {{ $preview['merchant']->display_name }}</h1>
        <p class="text-xs text-[#8B9EB7]">Period: {{ $preview['period_start'] }} to {{ $preview['period_end'] }} ({{ $preview['entries_count'] }} unsettled ledger entries)</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Gross Sales</span><span class="text-white font-mono font-bold text-base">{{ number_format($preview['gross_sales'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Commission</span><span class="text-amber-300 font-mono font-bold text-base">{{ number_format($preview['commission_fee'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Refund Adj</span><span class="text-rose-300 font-mono font-bold text-base">{{ number_format($preview['refund_adjustments'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Manual Adj</span><span class="text-white font-mono font-bold text-base">{{ number_format($preview['manual_adjustments'], 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Net Payout</span><span class="text-emerald-400 font-mono font-bold text-base">{{ number_format($preview['net_payout'], 2) }} EGP</span></div>
    </div>

    @if($preview['entries_count'] > 0)
        <form method="POST" action="{{ route($lp.'admin.settlements.store') }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
            @csrf
            <input type="hidden" name="merchant_id" value="{{ $preview['merchant']->id }}">
            <input type="hidden" name="period_start" value="{{ $preview['period_start'] }}">
            <input type="hidden" name="period_end" value="{{ $preview['period_end'] }}">
            <input type="hidden" name="manual_adjustments" value="{{ $preview['manual_adjustments'] }}">
            <input type="text" name="adjustment_notes" placeholder="Batch notes / adjustment reason (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Generate Settlement Batch</button>
        </form>
    @else
        <div class="p-6 rounded-xl bg-[#132238] border border-[#1e3557] text-xs text-[#8B9EB7]">No eligible unsettled transactions found in this period.</div>
    @endif
</div>
@endsection
