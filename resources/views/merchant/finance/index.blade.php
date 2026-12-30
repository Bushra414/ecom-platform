@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'المالية وعمولات المنصة' : 'Finance & Commission')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'المالية' : 'Finance' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'الدفتر المالي وعمولات المنصة' : 'Financial Ledger & Platform Commission' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'سجل مالي مركزي دقيق وغير قابل للتعديل يوثق عمولة المنصة على كافة طرق الدفع (بما فيها الدفع عند الاستلام والتسويات).' : 'Centralized immutable financial ledger tracking platform commission across all payment methods, COD debts, and payouts.' }}
            </p>
        </div>

        @if($activeStore)
            <div class="px-3.5 py-1.5 rounded-xl bg-[#132238] border border-[#1e3557] flex items-center gap-2 text-xs">
                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المتجر النشط:' : 'Active Store:' }}</span>
                <span class="font-bold text-white">{{ $activeStore->name }}</span>
            </div>
        @endif
    </div>

    <!-- Financial KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Total Gross Sales -->
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-semibold">{{ app()->getLocale() === 'ar' ? 'إجمالي المبيعات المحققة' : 'Total Gross Sales' }}</div>
            <div class="text-2xl font-black text-white mt-2">{{ number_format($totalGrossSales, 2) }} <span class="text-xs text-[#8B9EB7] font-normal">EGP</span></div>
            <div class="text-[11px] text-[#5D7290] mt-1">{{ app()->getLocale() === 'ar' ? 'مبيعات الطلبات المسلمة' : 'From completed orders' }}</div>
        </div>

        <!-- 2. Platform Commission -->
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-semibold flex items-center justify-between">
                <span>{{ app()->getLocale() === 'ar' ? 'إجمالي عمولة المنصة' : 'Platform Commission' }}</span>
                <span class="text-[10px] text-[#E89725] bg-[#E89725]/10 px-1.5 py-0.5 rounded font-mono">{{ number_format($activeCommissionRate ?? 10, 2) }}%</span>
            </div>
            <div class="text-2xl font-black text-[#E89725] mt-2">{{ number_format($totalCommission, 2) }} <span class="text-xs text-[#8B9EB7] font-normal">EGP</span></div>
            <div class="text-[11px] text-[#5D7290] mt-1">{{ app()->getLocale() === 'ar' ? 'محسوبة على كافة المبيعات' : 'Calculated on all sales' }}</div>
        </div>

        <!-- 3. Net Merchant Earnings -->
        <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-semibold">{{ app()->getLocale() === 'ar' ? 'صافي أرباح التاجر' : 'Net Merchant Earnings' }}</div>
            <div class="text-2xl font-black text-emerald-400 mt-2">{{ number_format($totalNetEarnings, 2) }} <span class="text-xs text-[#8B9EB7] font-normal">EGP</span></div>
            <div class="text-[11px] text-[#5D7290] mt-1">{{ app()->getLocale() === 'ar' ? 'بعد خصم عمولة المنصة' : 'After platform fee' }}</div>
        </div>

        <!-- 4. Outstanding COD Commission Debt -->
        <div class="p-5 rounded-2xl bg-[#132238] border {{ $outstandingCodDebt > 0 ? 'border-amber-500/40 bg-amber-500/5' : 'border-[#1e3557]' }}">
            <div class="text-xs text-[#8B9EB7] font-semibold flex items-center justify-between">
                <span>{{ app()->getLocale() === 'ar' ? 'عمولة COD مستحقة للمنصة' : 'Outstanding COD Fee' }}</span>
                @if($outstandingCodDebt > 0)
                    <span class="w-2 h-2 rounded-full bg-amber-400 pulse-animation"></span>
                @endif
            </div>
            <div class="text-2xl font-black {{ $outstandingCodDebt > 0 ? 'text-amber-400' : 'text-white' }} mt-2">
                {{ number_format($outstandingCodDebt, 2) }} <span class="text-xs text-[#8B9EB7] font-normal">EGP</span>
            </div>
            <div class="text-[11px] text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'واجبة السداد للمنصة دورياً' : 'Owed for COD orders collected' }}
            </div>
        </div>
    </div>

    <!-- IMMUTABLE FINANCIAL LEDGER TABLE -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'الدفتر المالي وحركات القيود' : 'Financial Ledger Transactions' }}</span>
            </h2>
            <span class="text-xs text-[#8B9EB7]">{{ $ledgers->total() }} {{ app()->getLocale() === 'ar' ? 'حركة مسجلة' : 'entries recorded' }}</span>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'التاريخ والقيد' : 'Date & Ref' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'نوع الحركة' : 'Entry Type' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'طريقة الدفع' : 'Payment' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المبلغ الإجمالي' : 'Gross' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'عمولة المنصة' : 'Commission' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'صافي التاجر' : 'Net' }}</th>
                        <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'رصيد دين COD' : 'COD Debt Bal' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557] text-white">
                    @forelse($ledgers as $ledger)
                        <tr class="hover:bg-[#182a45]/50 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-mono font-bold text-white">{{ $ledger->reference_id ?? $ledger->public_id }}</div>
                                <div class="text-[10px] text-[#5D7290]">{{ $ledger->created_at->format('Y-m-d H:i') }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-[#182a45] text-[#E89725] border border-[#1e3557]">
                                    {{ app()->getLocale() === 'ar' ? $ledger->entry_type->labelAr() : $ledger->entry_type->labelEn() }}
                                </span>
                                <div class="text-[10px] text-[#8B9EB7] mt-0.5 max-w-xs truncate">{{ $ledger->description }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($ledger->payment_method === 'cash_on_delivery')
                                    <span class="text-amber-400 font-semibold">{{ app()->getLocale() === 'ar' ? 'دفع عند الاستلام' : 'COD' }}</span>
                                @else
                                    <span class="text-emerald-400 font-semibold">{{ app()->getLocale() === 'ar' ? 'دفع إلكتروني' : 'Online' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-bold">{{ number_format($ledger->gross_amount, 2) }} EGP</td>
                            <td class="px-5 py-3.5 font-bold text-[#E89725]">
                                <div>-{{ number_format($ledger->commission_amount, 2) }} EGP</div>
                                <div class="text-[10px] text-[#8B9EB7] font-mono">({{ $ledger->commission_rate }}%)</div>
                            </td>
                            <td class="px-5 py-3.5 font-bold {{ $ledger->net_merchant_amount >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ number_format($ledger->net_merchant_amount, 2) }} EGP
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold text-amber-400">
                                {{ number_format($ledger->running_balance_cod_debt, 2) }} EGP
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-[#8B9EB7]">
                                {{ app()->getLocale() === 'ar' ? 'لا توجد حركات مالية مسجلة بالدفتر حتى الآن.' : 'No financial ledger entries recorded yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ledgers->hasPages())
            <div class="mt-4">
                {{ $ledgers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
