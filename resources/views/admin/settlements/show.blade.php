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

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 text-xs">
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Gross Sales</span><span class="text-white font-mono font-bold">{{ number_format($settlement->gross_sales, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Commission</span><span class="text-amber-300 font-mono font-bold">{{ number_format($settlement->commission_fee, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Refund Adj</span><span class="text-rose-300 font-mono font-bold">{{ number_format($settlement->refund_adjustments, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Manual Adj</span><span class="text-white font-mono font-bold">{{ number_format($settlement->manual_adjustments, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Net Payout</span><span class="text-emerald-400 font-mono font-bold">{{ number_format($settlement->net_payout, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Scheduled For</span><span class="text-white font-mono font-bold">{{ $settlement->scheduled_for?->toDateString() ?? '—' }}</span></div>
    </div>

    @if($settlement->payout_method || $settlement->payout_destination_snapshot)
        <div class="p-3 rounded-xl bg-[#132238] border border-[#1e3557] text-xs flex flex-wrap gap-4 text-[#8B9EB7]">
            <span>Method: <strong class="text-white uppercase">{{ $settlement->payout_method ?? 'cash' }}</strong></span>
            @if($settlement->payout_destination_snapshot)
                <span>Destination: <strong class="text-white font-mono">{{ $settlement->payout_destination_snapshot }}</strong></span>
            @endif
            <span>Attempts: <strong class="text-white font-mono">{{ $settlement->attempt_count ?? 0 }}</strong></span>
            @if($settlement->failure_reason)
                <span class="text-rose-400">Last Failure: <strong>{{ $settlement->failure_reason }}</strong></span>
            @endif
            @if($settlement->held_reason)
                <span class="text-amber-300">Hold Reason: <strong>{{ $settlement->held_reason }}</strong></span>
            @endif
        </div>
    @endif

    @if(is_string($settlement->payout_reference) && str_starts_with(strtoupper($settlement->payout_reference), 'MCH-'))
        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400 block">
                    {{ app()->getLocale() === 'ar' ? 'رمز تسليم النقدية للتاجر' : 'Merchant Cash Handout Code' }}
                </span>
                <span class="font-mono text-xl font-extrabold text-white tracking-widest">{{ strtoupper($settlement->payout_reference) }}</span>
            </div>
            <span class="text-xs text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'المبلغ المستحق:' : 'Net Handout:' }}
                <strong class="text-emerald-400 font-mono">{{ number_format($settlement->net_payout, 2) }} EGP</strong>
            </span>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        @if(in_array($settlement->status, ['draft', 'pending', 'pending_approval', 'approved', 'failed'], true))
            <form method="POST" action="{{ route($lp.'admin.settlements.cash-handout', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-3 md:col-span-2">
                @csrf
                <h3 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'تأكيد تسليم المستحقات للتاجر' : ($settlement->status === 'failed' ? 'Retry Merchant Payout' : 'Confirm Merchant Payout') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select name="payout_method" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                        <option value="cash" @selected(($settlement->payout_method ?? 'cash') === 'cash')>{{ app()->getLocale() === 'ar' ? 'نقدي (كاش)' : 'Cash Handout' }}</option>
                        <option value="instapay" @selected($settlement->payout_method === 'instapay')>InstaPay</option>
                        <option value="bank_transfer" @selected($settlement->payout_method === 'bank_transfer')>{{ app()->getLocale() === 'ar' ? 'تحويل بنكي' : 'Bank Transfer' }}</option>
                    </select>
                    <input type="text" name="payout_reference" value="{{ $settlement->payout_reference }}" placeholder="Handout / Transfer Reference (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white font-mono">
                </div>
                <input type="text" name="notes" placeholder="Confirmation notes (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-[#0E1B2E] font-bold transition">
                    {{ app()->getLocale() === 'ar' ? 'تأكيد الصرف وإغلاق التسوية' : 'Confirm Payout & Lock Settlement' }}
                </button>
            </form>
            <div class="space-y-3">
                <form method="POST" action="{{ route($lp.'admin.settlements.fail', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
                    @csrf
                    <input type="text" name="failure_reason" required placeholder="Failure reason..." class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/40 font-bold">Mark Payout Failed</button>
                </form>
                <form method="POST" action="{{ route($lp.'admin.settlements.hold', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
                    @csrf
                    <input type="text" name="held_reason" required placeholder="Hold reason..." class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    <button type="submit" class="w-full px-4 py-2 rounded-xl bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 font-bold">Hold Settlement</button>
                </form>
            </div>
        @elseif($settlement->status === 'on_hold')
            <form method="POST" action="{{ route($lp.'admin.settlements.release-hold', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2 md:col-span-2">
                @csrf
                <input type="text" name="notes" placeholder="Release notes (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Release Hold & Approve</button>
            </form>
        @elseif(in_array($settlement->status, ['paid_manually', 'paid'], true))
            <form method="POST" action="{{ route($lp.'admin.settlements.reconcile', $settlement) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2 md:col-span-2">
                @csrf
                <input type="text" name="notes" placeholder="Reconciliation notes" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Mark Reconciled & Lock</button>
            </form>
        @endif
    </div>

    @if($settlement->payoutAttempts->isNotEmpty())
        <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
            <div class="p-3 border-b border-[#1e3557] text-xs font-bold text-white">Payout Attempts</div>
            <table class="w-full text-xs text-left">
                <thead class="bg-[#0a1424] text-[#8B9EB7]">
                    <tr><th class="p-3">#</th><th class="p-3">Method</th><th class="p-3">Amount</th><th class="p-3">Status</th><th class="p-3">Ref / Failure</th><th class="p-3">At</th></tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @foreach($settlement->payoutAttempts as $attempt)
                        <tr>
                            <td class="p-3 font-mono text-white">{{ $attempt->attempt_number }}</td>
                            <td class="p-3 uppercase text-[#8B9EB7]">{{ $attempt->payout_method }}</td>
                            <td class="p-3 font-mono text-white">{{ number_format($attempt->amount_piasters / 100, 2) }} EGP</td>
                            <td class="p-3 font-bold {{ $attempt->status === 'paid' ? 'text-emerald-400' : 'text-rose-400' }}">{{ strtoupper($attempt->status) }}</td>
                            <td class="p-3 text-[#8B9EB7]">{{ $attempt->failure_reason ?: $attempt->payout_reference }}</td>
                            <td class="p-3 font-mono text-[#8B9EB7]">{{ $attempt->attempted_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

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
