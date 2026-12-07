@extends('admin.layouts.app')

@section('title', 'Merchant Financial Statement')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route($lp.'admin.finance.overview') }}" class="text-xs text-[#E89725] hover:underline">← Back to Financial Overview</a>
            <h1 class="text-2xl font-bold text-white mt-1">Merchant Financial Statement</h1>
        </div>
        @if($selectedMerchant)
            <a href="{{ route($lp.'admin.finance.export', ['type' => 'commissions', 'merchant_id' => $selectedMerchant->id]) }}" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold text-xs">Export CSV</a>
        @endif
    </div>

    <form method="GET" class="flex items-center gap-3 text-xs">
        <select name="merchant_id" class="py-2 px-3 rounded-lg bg-[#132238] border border-[#1e3557] text-white">
            @foreach($merchants as $m)
                <option value="{{ $m->id }}" @selected($selectedMerchant?->id === $m->id)>{{ $m->display_name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold">Load Statement</button>
    </form>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Ref</th><th class="p-3">Type</th><th class="p-3">Gross</th><th class="p-3">Rate</th><th class="p-3">Commission</th><th class="p-3">Net Merchant</th><th class="p-3">Date</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($entries as $e)
                    <tr>
                        <td class="p-3 font-mono text-white">{{ $e->reference_id ?? $e->public_id }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $e->entry_type?->value }}</td>
                        <td class="p-3 font-mono text-white">{{ number_format($e->gross_amount, 2) }} EGP</td>
                        <td class="p-3 font-mono text-[#8B9EB7]">{{ $e->commission_rate }}%</td>
                        <td class="p-3 font-mono text-amber-300">{{ number_format($e->commission_amount, 2) }} EGP</td>
                        <td class="p-3 font-mono text-emerald-400">{{ number_format($e->net_merchant_amount, 2) }} EGP</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $e->created_at?->toDateTimeString() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-[#8B9EB7]">No ledger entries for this merchant.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if(method_exists($entries, 'links'))
        <div>{{ $entries->links() }}</div>
    @endif
</div>
@endsection
