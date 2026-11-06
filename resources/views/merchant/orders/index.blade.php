@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'طلبات الزبائن والتجهيز' : 'Customer Orders')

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
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'الطلبات' : 'Orders' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'طلبات الزبائن وإدارة التوصيل' : 'Customer Orders & Fulfillment' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'متابعة مراحل التجهيز، التحقق من رمز الاستلام (OTP) لمنع النزاعات، ومكافحة الطلبات الاحتيالية.' : 'Track fulfillment lifecycle, verify delivery OTP codes, and prevent fraudulent delivery claims.' }}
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

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
            {{ session('success') }}
        </div>
    @endif

    <!-- Status Filters & Search Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
            <a href="{{ route($lp.'merchant.orders.index') }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition shrink-0 {{ $status === 'all' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'bg-[#132238] text-[#8B9EB7] hover:text-white border border-[#1e3557]' }}">
                {{ app()->getLocale() === 'ar' ? 'الكل' : 'All' }}
                <span class="ms-1 px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'all' ? 'bg-[#0E1B2E]/20 text-[#0E1B2E]' : 'bg-[#182a45] text-white' }}">{{ $counts['all'] ?? 0 }}</span>
            </a>
            <a href="{{ route($lp.'merchant.orders.index', ['status' => 'pending']) }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition shrink-0 {{ $status === 'pending' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'bg-[#132238] text-[#8B9EB7] hover:text-white border border-[#1e3557]' }}">
                {{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}
                <span class="ms-1 px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'pending' ? 'bg-[#0E1B2E]/20 text-[#0E1B2E]' : 'bg-[#182a45] text-white' }}">{{ $counts['pending'] ?? 0 }}</span>
            </a>
            <a href="{{ route($lp.'merchant.orders.index', ['status' => 'in_preparation']) }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition shrink-0 {{ $status === 'in_preparation' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'bg-[#132238] text-[#8B9EB7] hover:text-white border border-[#1e3557]' }}">
                {{ app()->getLocale() === 'ar' ? 'جاري التجهيز' : 'Preparing' }}
                <span class="ms-1 px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'in_preparation' ? 'bg-[#0E1B2E]/20 text-[#0E1B2E]' : 'bg-[#182a45] text-white' }}">{{ $counts['preparing'] ?? 0 }}</span>
            </a>
            <a href="{{ route($lp.'merchant.orders.index', ['status' => 'out_for_delivery']) }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition shrink-0 {{ $status === 'out_for_delivery' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'bg-[#132238] text-[#8B9EB7] hover:text-white border border-[#1e3557]' }}">
                {{ app()->getLocale() === 'ar' ? 'خرج للتوصيل / الاستلام' : 'Out for Delivery' }}
                <span class="ms-1 px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'out_for_delivery' ? 'bg-[#0E1B2E]/20 text-[#0E1B2E]' : 'bg-[#182a45] text-white' }}">{{ $counts['out_for_delivery'] ?? 0 }}</span>
            </a>
            <a href="{{ route($lp.'merchant.orders.index', ['status' => 'delivered']) }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition shrink-0 {{ $status === 'delivered' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'bg-[#132238] text-[#8B9EB7] hover:text-white border border-[#1e3557]' }}">
                {{ app()->getLocale() === 'ar' ? 'تم التسليم' : 'Delivered' }}
                <span class="ms-1 px-1.5 py-0.2 rounded-full text-[10px] {{ $status === 'delivered' ? 'bg-[#0E1B2E]/20 text-[#0E1B2E]' : 'bg-[#182a45] text-white' }}">{{ $counts['delivered'] ?? 0 }}</span>
            </a>
            <a href="{{ route($lp.'merchant.orders.index', ['status' => 'disputed']) }}"
               class="px-3.5 py-2 rounded-xl font-semibold transition shrink-0 {{ $status === 'disputed' ? 'bg-rose-500 text-white font-bold shadow-sm' : 'bg-[#132238] text-rose-400 hover:text-white border border-rose-500/30' }}">
                {{ app()->getLocale() === 'ar' ? 'نزاعات ومرتجعات' : 'Disputes' }}
                <span class="ms-1 px-1.5 py-0.2 rounded-full text-[10px] bg-rose-500/20 text-rose-300">{{ $counts['disputed'] ?? 0 }}</span>
            </a>
        </div>

        <!-- Search Bar -->
        <form method="GET" action="{{ route($lp.'merchant.orders.index') }}" class="flex items-center gap-2">
            @if($status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'رقم الطلب، اسم أو هاتف العميل...' : 'Order #, customer name/phone...' }}"
                   class="px-3.5 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-white text-xs placeholder-[#8B9EB7] focus:border-[#E89725] outline-none w-56 sm:w-64">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#182a45] text-white text-xs font-semibold hover:bg-[#1e3557] border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'بحث' : 'Search' }}
            </button>
        </form>
    </div>

    <!-- Orders Table -->
    <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'رقم الشحنة والطلب' : 'Suborder #' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'العميل' : 'Customer' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'طريقة الدفع' : 'Payment' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الإجمالي' : 'Total' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'حالة الطلب' : 'Status' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'توثيق التسليم' : 'Delivery OTP' }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($suborders as $suborder)
                    @php
                        $payment = $suborder->order?->payment_method ?? 'cash_on_delivery';
                    @endphp
                    <tr class="hover:bg-[#182a45]/50 transition">
                        <td class="px-5 py-4">
                            <div class="font-mono font-bold text-[#E89725]">{{ $suborder->suborder_number }}</div>
                            <div class="text-[11px] text-[#8B9EB7] font-mono mt-0.5">{{ $suborder->order?->order_number }}</div>
                            <div class="text-[10px] text-[#5D7290] mt-0.5">{{ $suborder->created_at->format('Y-m-d H:i') }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-semibold text-white">{{ $suborder->order?->customer?->name ?? 'Customer' }}</div>
                            <div class="text-[11px] text-[#8B9EB7] font-mono" dir="ltr">{{ $suborder->order?->customer?->phone ?? 'N/A' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            @if($payment === 'cash_on_delivery')
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                    {{ app()->getLocale() === 'ar' ? 'دفع عند الاستلام (COD)' : 'Cash on Delivery' }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    {{ app()->getLocale() === 'ar' ? 'مدفوع إلكترونياً' : 'Prepaid Online' }}
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-4 font-bold">
                            <div>{{ number_format($suborder->total_amount, 2) }} EGP</div>
                            <div class="text-[10px] text-[#8B9EB7]">{{ $suborder->items->count() }} {{ app()->getLocale() === 'ar' ? 'صنف' : 'item(s)' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $suborder->statusBadgeClasses() }}">
                                {{ app()->getLocale() === 'ar' ? $suborder->statusLabelAr() : $suborder->statusLabelEn() }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            @if($suborder->delivery_otp_verified_at)
                                <span class="inline-flex items-center gap-1 text-[11px] text-emerald-400 font-bold">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    {{ app()->getLocale() === 'ar' ? 'تم التحقق' : 'OTP Verified' }}
                                </span>
                            @elseif($suborder->delivery_otp)
                                <span class="inline-flex items-center gap-1 text-[11px] text-amber-400 font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 pulse-animation"></span>
                                    {{ app()->getLocale() === 'ar' ? 'بانتظار رمز العميل' : 'Awaiting OTP' }}
                                </span>
                            @else
                                <span class="text-[11px] text-[#8B9EB7]">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route($lp.'merchant.orders.show', $suborder) }}"
                               class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#182a45] hover:bg-[#E89725] text-white hover:text-[#0E1B2E] border border-[#1e3557] transition inline-block">
                                {{ app()->getLocale() === 'ar' ? 'معاينة ومعالجة' : 'Manage' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'لا توجد طلبات تطابق الفلتر المحدد.' : 'No orders match this filter.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($suborders->hasPages())
        <div class="mt-4">
            {{ $suborders->links() }}
        </div>
    @endif
</div>
@endsection
