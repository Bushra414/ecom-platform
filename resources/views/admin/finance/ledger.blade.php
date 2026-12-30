@extends('admin.layouts.app')

@section('title', 'Double-Entry Ledger & Discrepancies')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $tb = $report['trial_balance'];
    $isAr = app()->getLocale() === 'ar';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ $isAr ? 'دفتر الأستاذ المزدوج وفروقات النقدية' : 'Double-Entry Ledger & Discrepancies' }}</h1>
            <p class="text-xs text-[#8B9EB7]">{{ $isAr ? 'ميزان المراجعة غير القابل للتعديل، مقارنة نقدية المناديب، وحل الفروقات.' : 'Immutable trial balance, driver cash reconciliation check, and discrepancy resolution.' }}</p>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <a href="{{ route($lp.'admin.finance.overview') }}" class="px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white">{{ $isAr ? '← النظرة المالية' : '← Finance Overview' }}</a>
            <a href="{{ route($lp.'admin.settlements.index') }}" class="px-3 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white">{{ $isAr ? 'تسويات التجار' : 'Settlements' }}</a>
        </div>
    </div>

    <!-- Trial Balance & Reconciliation Status -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
        <div class="p-4 rounded-2xl border {{ $tb['is_balanced'] ? 'bg-emerald-500/10 border-emerald-500/30' : 'bg-rose-500/10 border-rose-500/30' }}">
            <span class="text-[#8B9EB7] block">{{ $isAr ? 'حالة ميزان المراجعة' : 'Trial Balance' }}</span>
            <span class="text-base font-extrabold {{ $tb['is_balanced'] ? 'text-emerald-400' : 'text-rose-400' }}">
                {{ $tb['is_balanced'] ? ($isAr ? 'متوازن' : 'BALANCED') : ($isAr ? 'غير متوازن' : 'OUT OF BALANCE') }}
            </span>
        </div>
        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-[#8B9EB7] block">{{ $isAr ? 'إجمالي المدين / الدائن' : 'Total Debits / Credits' }}</span>
            <span class="font-mono text-white font-bold text-sm">
                {{ number_format($tb['total_debits_piasters'] / 100, 2) }} / {{ number_format($tb['total_credits_piasters'] / 100, 2) }} EGP
            </span>
        </div>
        <div class="p-4 rounded-2xl border {{ $report['is_driver_cash_matched'] ? 'bg-[#132238] border-[#1e3557]' : 'bg-amber-500/10 border-amber-500/30' }}">
            <span class="text-[#8B9EB7] block">{{ $isAr ? 'نقدية المناديب (الدفتر / الفعلي)' : 'Driver Cash (Ledger / Ops)' }}</span>
            <span class="font-mono font-bold text-sm {{ $report['is_driver_cash_matched'] ? 'text-emerald-400' : 'text-amber-300' }}">
                {{ number_format($report['driver_cash_ledger_piasters'] / 100, 2) }} / {{ number_format($report['driver_cash_operational_piasters'] / 100, 2) }} EGP
            </span>
        </div>
        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-[#8B9EB7] block">{{ $isAr ? 'فروقات مفتوحة (عجز / فائض)' : 'Open Discrepancies (Short / Surplus)' }}</span>
            <span class="font-mono font-bold text-sm text-rose-400">
                {{ number_format($report['open_shortages_piasters'] / 100, 2) }} / {{ number_format($report['open_surpluses_piasters'] / 100, 2) }} EGP
            </span>
        </div>
    </div>

    <!-- System Accounts Table -->
    <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
        <h2 class="text-sm font-bold text-white">{{ $isAr ? 'أرصدة الحسابات' : 'System Account Balances' }}</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#1e3557] text-[#8B9EB7]">
                        <th class="py-2 pr-4">Account Code</th>
                        <th class="py-2 pr-4">Name</th>
                        <th class="py-2 pr-4">Category</th>
                        <th class="py-2 pr-4">Debits</th>
                        <th class="py-2 pr-4">Credits</th>
                        <th class="py-2">Normal Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]/50">
                    @foreach($tb['accounts'] as $acc)
                        <tr>
                            <td class="py-2 pr-4 font-mono text-[#E89725]">{{ $acc['code'] }}</td>
                            <td class="py-2 pr-4 text-white font-semibold">{{ $isAr ? $acc['name_ar'] : $acc['name_en'] }}</td>
                            <td class="py-2 pr-4 uppercase text-[#8B9EB7]">{{ $acc['category'] }}</td>
                            <td class="py-2 pr-4 font-mono text-white">{{ number_format($acc['debits_piasters'] / 100, 2) }} EGP</td>
                            <td class="py-2 pr-4 font-mono text-white">{{ number_format($acc['credits_piasters'] / 100, 2) }} EGP</td>
                            <td class="py-2 font-mono font-bold {{ $acc['balance_piasters'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ number_format($acc['balance_egp'], 2) }} EGP
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Financial Discrepancies -->
    <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
        <h2 class="text-sm font-bold text-white">{{ $isAr ? 'فروقات النقدية والتحقيق' : 'Financial Discrepancies' }}</h2>
        <div class="space-y-2">
            @forelse($discrepancies as $disc)
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold {{ $disc->status === 'resolved' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400' }}">
                                {{ strtoupper($disc->status) }}
                            </span>
                            <span class="font-mono text-white font-bold">{{ strtoupper(str_replace('_', ' ', $disc->type)) }}</span>
                            <span class="font-mono text-[#E89725] font-bold">{{ number_format($disc->amount_piasters / 100, 2) }} EGP</span>
                            <span class="text-[#8B9EB7]">{{ $disc->created_at?->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="text-[#8B9EB7]">{{ $disc->reason }}</p>
                        @if($disc->resolution_notes)
                            <p class="text-emerald-400">Resolved: {{ $disc->resolution_notes }}</p>
                        @endif
                    </div>
                    @if($disc->status !== 'resolved')
                        <form method="POST" action="{{ route($lp.'admin.finance.discrepancies.resolve', $disc) }}" class="flex items-center gap-2 shrink-0">
                            @csrf
                            <input type="text" name="resolution_notes" required placeholder="Resolution notes" class="py-1.5 px-2.5 rounded-lg bg-[#132238] border border-[#1e3557] text-white w-56">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-[#0E1B2E] font-bold">Resolve</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-[#8B9EB7]">{{ $isAr ? 'لا توجد فروقات مسجلة.' : 'No cash discrepancies recorded.' }}</p>
            @endforelse
        </div>
        {{ $discrepancies->links() }}
    </div>

    <!-- Recent Immutable Ledger Transactions -->
    <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
        <h2 class="text-sm font-bold text-white">{{ $isAr ? 'أحدث القيود المحاسبية' : 'Recent Immutable Ledger Transactions' }}</h2>
        <div class="space-y-2">
            @forelse($recentTransactions as $tx)
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-1.5">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="font-mono font-bold text-[#E89725]">{{ $tx->event_type }}</span>
                        <span class="text-[#8B9EB7] font-mono">{{ $tx->created_at?->format('Y-m-d H:i') }} · {{ $tx->poster?->name ?? 'System' }}</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                        @foreach($tx->entries as $entry)
                            <div class="px-2 py-1 rounded bg-[#132238] border border-[#1e3557] font-mono flex items-center justify-between gap-2">
                                <span class="truncate text-[#8B9EB7]">{{ $entry->direction === 'debit' ? 'DR' : 'CR' }} {{ $entry->account?->code }}</span>
                                <span class="{{ $entry->direction === 'debit' ? 'text-white' : 'text-emerald-400' }}">{{ number_format($entry->amount_piasters / 100, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-[#8B9EB7]">{{ $isAr ? 'لا توجد قيود بعد.' : 'No ledger transactions posted yet.' }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
