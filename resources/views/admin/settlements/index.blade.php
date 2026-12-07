@extends('admin.layouts.app')

@section('title', __('admin.nav.settlements'))

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ __('admin.nav.settlements') }}</h1>
            <p class="text-xs text-[#8B9EB7]">Internal merchant settlement batches, manual payout recording, and reconciliation.</p>
        </div>
        <a href="{{ route($lp.'admin.settlements.export', ['status' => $status]) }}" class="px-4 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-xs font-bold text-[#E89725] hover:bg-[#182a45]">
            Export CSV
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">{{ $errors->first() }}</div>
    @endif

    <!-- Generate / Preview Settlement Batch -->
    <form method="POST" action="{{ route($lp.'admin.settlements.preview') }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] grid grid-cols-1 md:grid-cols-5 gap-3 text-xs items-end">
        @csrf
        <div>
            <label class="block text-[#8B9EB7] mb-1">Merchant</label>
            <select name="merchant_id" required class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                @foreach($merchants as $m)
                    <option value="{{ $m->id }}">{{ $m->display_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[#8B9EB7] mb-1">Period Start</label>
            <input type="date" name="period_start" value="{{ now()->subDays(30)->toDateString() }}" required class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        </div>
        <div>
            <label class="block text-[#8B9EB7] mb-1">Period End</label>
            <input type="date" name="period_end" value="{{ now()->toDateString() }}" required class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        </div>
        <div>
            <label class="block text-[#8B9EB7] mb-1">Manual Adj (EGP)</label>
            <input type="number" step="0.01" name="manual_adjustments" value="0" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        </div>
        <button type="submit" class="py-2.5 px-4 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Preview Settlement</button>
    </form>

    <!-- Status Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto text-xs border-b border-[#1e3557] pb-3">
        @foreach($counts as $key => $cnt)
            <a href="{{ route($lp.'admin.settlements.index', ['status' => $key]) }}"
               class="px-3 py-1.5 rounded-xl font-semibold {{ $status === $key ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-[#132238] text-[#8B9EB7]' }}">
                {{ str_replace('_', ' ', ucfirst($key)) }} ({{ $cnt }})
            </a>
        @endforeach
    </div>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr>
                    <th class="p-3">Batch</th>
                    <th class="p-3">Merchant</th>
                    <th class="p-3">Period</th>
                    <th class="p-3">Gross Sales</th>
                    <th class="p-3">Commission</th>
                    <th class="p-3">Net Payout</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($settlements as $s)
                    <tr>
                        <td class="p-3 font-mono text-white">{{ $s->batch_number }}</td>
                        <td class="p-3 text-white">{{ $s->merchant?->display_name }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $s->period_start?->toDateString() }} → {{ $s->period_end?->toDateString() }}</td>
                        <td class="p-3 font-mono text-white">{{ number_format($s->gross_sales, 2) }} EGP</td>
                        <td class="p-3 font-mono text-amber-300">{{ number_format($s->commission_fee, 2) }} EGP</td>
                        <td class="p-3 font-mono font-bold text-emerald-400">{{ number_format($s->net_payout, 2) }} EGP</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-[#0a1424] text-[#E89725]">{{ $s->status }}</span></td>
                        <td class="p-3"><a href="{{ route($lp.'admin.settlements.show', $s) }}" class="text-[#E89725] hover:underline font-bold">Manage →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-[#8B9EB7]">No settlement batches found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $settlements->links() }}</div>
</div>
@endsection
