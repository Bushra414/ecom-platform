@extends('admin.layouts.app')

@section('title', __('admin.nav.refunds'))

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
                <span class="text-white font-medium">{{ __('admin.nav.refunds') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.refunds') }}
                @if($counts['pending'] > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500 text-white">
                        {{ $counts['pending'] }}
                    </span>
                @endif
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'طلبات الاسترداد القانونية والنزاعات بين العملاء ومتاجر الشوارع التجارية.' : 'Statutory 14-day customer return requests and dispute resolutions.' }}
            </p>
        </div>
    </div>

    <!-- Status Tabs -->
    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    @endphp
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-sm">
        @foreach(['all' => 'الكل', 'pending' => 'بانتظار المراجعة', 'under_review' => 'قيد التحقيق', 'approved' => 'مقبولة', 'rejected' => 'مرفوضة'] as $k => $label)
            <a href="{{ route($lp.'admin.refunds.index', ['status' => $k]) }}"
               class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === $k ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                <span>{{ app()->getLocale() === 'ar' ? $label : ucfirst(str_replace('_', ' ', $k)) }}</span>
                <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === $k ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <!-- Refunds List -->
    <div class="space-y-4">
        @forelse($refunds as $refund)
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-rose-500/40 transition flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold
                            {{ $refund->status === 'approved' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($refund->status === 'pending' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/30' : 'bg-[#1e3557] text-[#8B9EB7]') }}">
                            {{ $refund->status }}
                        </span>
                        <span class="text-xs text-[#8B9EB7]">{{ $refund->created_at->diffForHumans() }}</span>
                        <span class="text-xs font-mono text-[#E89725]">{{ $refund->order?->order_number }}</span>
                    </div>

                    <h3 class="text-base font-bold text-white">
                        {{ app()->getLocale() === 'ar' ? 'مبلغ الاسترداد المطلوب:' : 'Claimed Amount:' }}
                        <span class="text-[#E89725]">{{ number_format($refund->amount, 2) }} EGP</span>
                    </h3>

                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ app()->getLocale() === 'ar' ? 'سبب النزاع:' : 'Reason:' }} <span class="text-rose-300 font-medium">{{ $refund->reason }}</span> · {{ $refund->description }}
                    </p>

                    <div class="flex items-center gap-4 text-xs text-[#8B9EB7] pt-1">
                        <span>{{ app()->getLocale() === 'ar' ? 'العميل:' : 'Customer:' }} <strong class="text-white">{{ $refund->customer?->name }}</strong></span>
                        <span>{{ app()->getLocale() === 'ar' ? 'المتجر:' : 'Merchant:' }} <strong class="text-white">{{ $refund->merchant?->display_name }}</strong></span>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end md:self-center shrink-0">
                    <button type="button" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-400 border border-emerald-500/40 transition">
                        {{ app()->getLocale() === 'ar' ? 'موافقة على الاسترداد' : 'Approve Refund' }}
                    </button>
                    <button type="button" class="px-3 py-2 rounded-xl text-xs font-bold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                        {{ app()->getLocale() === 'ar' ? 'رفض الطلب' : 'Reject' }}
                    </button>
                </div>
            </div>
        @empty
            <div class="p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557]">
                <p class="text-sm text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد طلبات استرداد في هذا القسم.' : 'No refund disputes in this section.' }}</p>
            </div>
        @endforelse
    </div>

    @if($refunds->hasPages())
        <div class="mt-4">
            {{ $refunds->links() }}
        </div>
    @endif
</div>
@endsection

