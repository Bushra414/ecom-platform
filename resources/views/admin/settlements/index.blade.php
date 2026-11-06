@extends('admin.layouts.app')

@section('title', __('admin.nav.settlements'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ __('admin.nav.settlements') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.settlements') }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'حساب وتسوية المستحقات البنكية لتجار الشوارع التجارية بعد خصم عمولة المنصة ورسوم بوابات الدفع.' : 'Calculate and disburse merchant net bank payouts deducting platform commission and gateway fees.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'توليد دفعة تسوية جديدة' : 'Generate Settlement Batch' }}</span>
            </button>
        </div>
    </div>

    <!-- Settlements Table -->
    <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'دفعة التسوية' : 'Batch #' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المتجر / التاجر' : 'Merchant' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الفترة' : 'Period' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المبيعات الإجمالية' : 'Gross Sales' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'عمولة المنصة' : 'Commission' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'صافي التحويل' : 'Net Payout' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($settlements as $settlement)
                    <tr class="hover:bg-[#182a45]/50 transition">
                        <td class="px-5 py-4 font-mono font-bold text-[#E89725]">{{ $settlement->batch_number }}</td>
                        <td class="px-5 py-4 font-bold">{{ $settlement->merchant?->display_name }}</td>
                        <td class="px-5 py-4 text-[#8B9EB7]">{{ $settlement->period_start?->format('Y-m-d') }} → {{ $settlement->period_end?->format('Y-m-d') }}</td>
                        <td class="px-5 py-4">{{ number_format($settlement->gross_sales, 2) }} EGP</td>
                        <td class="px-5 py-4 text-rose-300">-{{ number_format($settlement->commission_fee, 2) }} EGP</td>
                        <td class="px-5 py-4 font-bold text-emerald-400">{{ number_format($settlement->net_payout, 2) }} EGP</td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#1e3557] text-white">
                                {{ $settlement->status }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'لا توجد دفعات تسوية منشأة حالياً.' : 'No settlement batches recorded.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($settlements->hasPages())
        <div class="mt-4">
            {{ $settlements->links() }}
        </div>
    @endif
</div>
@endsection

