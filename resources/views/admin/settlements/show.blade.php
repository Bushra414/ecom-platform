@extends('admin.layouts.app')

@section('title', $settlement->batch_number)

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route($lp.'admin.settlements.index') }}" class="text-xs text-[#E89725] hover:underline">← Back to Settlements</a>
            <h1 class="text-2xl font-bold text-white mt-1">{{ $settlement->batch_number }} — {{ $settlement->merchant?->display_name }}</h1>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#132238] border border-[#1e3557] text-[#E89725]">{{ strtoupper($settlement->status) }}</span>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Gross Sales</span><span class="text-white font-mono font-bold">{{ number_format($settlement->gross_sales, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Commission</span><span class="text-amber-300 font-mono font-bold">{{ number_format($settlement->commission_fee, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Refund Adj</span><span class="text-rose-300 font-mono font-bold">{{ number_format($settlement->refund_adjustments, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Manual Adj</span><span class="text-white font-mono font-bold">{{ number_format($settlement->manual_adjustments, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Net Payout</span><span class="text-emerald-400 font-mono font-bold">{{ number_format($settlement->net_payout, 2) }} EGP</span></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        @if(in_array($settlement->status, ['draft', 'pending', 'pending_approval'], true))
            <form method="POST" action="{{ route($lp.'admin.settlements.approve', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Approve Batch</button>
            </form>
            <form method="POST" action="{{ route($lp.'admin.settlements.reject', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2 md:col-span-2">
                @csrf
                <input type="text" name="rejection_reason" required placeholder="Rejection reason..." class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/40 font-bold">Reject Batch & Release Entries</button>
            </form>
        @elseif($settlement->status === 'approved')
            <form method="POST" action="{{ route($lp.'admin.settlements.record-payment', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2 md:col-span-2">
                @csrf
                <input type="text" name="payout_reference" required placeholder="Manual Transfer / Receipt Reference" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <input type="text" name="notes" placeholder="Payment confirmation notes" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Record Manual Payment</button>
            </form>
        @elseif(in_array($settlement->status, ['paid_manually', 'paid'], true))
            <form method="POST" action="{{ route($lp.'admin.settlements.reconcile', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2 md:col-span-2">
                @csrf
                <input type="text" name="notes" placeholder="Reconciliation notes" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Mark Reconciled & Lock</button>
            </form>
        @endif
    </div>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Reference</th><th class="p-3">Type</th><th class="p-3">Gross</th><th class="p-3">Commission</th><th class="p-3">Net Merchant</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @foreach($settlement->ledgerEntries as $entry)
                    <tr>
                        <td class="p-3 font-mono text-white">{{ $entry->reference_id ?? $entry->public_id }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $entry->entry_type?->value }}</td>
                        <td class="p-3 font-mono text-white">{{ number_format($entry->gross_amount, 2) }} EGP</td>
                        <td class="p-3 font-mono text-amber-300">{{ number_format($entry->commission_amount, 2) }} EGP</td>
                        <td class="p-3 font-mono text-emerald-400">{{ number_format($entry->net_merchant_amount, 2) }} EGP</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
