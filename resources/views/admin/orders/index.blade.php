@extends('admin.layouts.app')

@section('title', __('admin.nav.orders'))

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
                <span class="text-white font-medium">{{ __('admin.nav.orders') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.orders') }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'إدارة الطلبات المجمعة وتوزيع الشحنات على متاجر الشوارع التجارية.' : 'Platform-wide order oversight, multi-merchant suborders, and delivery exceptions.' }}
            </p>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    @endphp
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-sm">
        @foreach(['all' => 'الكل', 'pending' => 'بانتظار التأكيد', 'processing' => 'قيد التجهيز', 'completed' => 'مكتملة', 'cancelled' => 'ملغاة'] as $k => $label)
            <a href="{{ route($lp.'admin.orders.index', ['status' => $k]) }}"
               class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === $k ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                <span>{{ app()->getLocale() === 'ar' ? $label : ucfirst($k) }}</span>
                <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === $k ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts[$k] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <!-- Orders Table -->
    <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'رقم الطلب' : 'Order #' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'العميل' : 'Customer' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الشحنات الفرعية' : 'Suborders' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الإجمالي' : 'Total' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الدفع' : 'Payment' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'التاريخ' : 'Date' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($orders as $order)
                    <tr class="hover:bg-[#182a45]/50 transition">
                        <td class="px-5 py-4 font-mono font-bold text-[#E89725]">{{ $order->order_number }}</td>
                        <td class="px-5 py-4">
                            <div class="font-bold">{{ $order->customer?->name ?? 'Guest' }}</div>
                            <div class="text-[11px] text-[#8B9EB7]">{{ $order->customer?->phone }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2 py-0.5 rounded bg-[#1e3557] text-[#8B9EB7] font-semibold">
                                {{ $order->suborders->count() }} {{ app()->getLocale() === 'ar' ? 'متاجر' : 'stores' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 font-bold">{{ number_format($order->total_amount, 2) }} EGP</td>
                        <td class="px-5 py-4">
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $order->payment_status === 'paid' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-[#E89725]/10 text-[#E89725]' }}">
                                {{ $order->payment_status }} ({{ $order->payment_method }})
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#1e3557] text-white">
                                {{ $order->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right text-[#8B9EB7]">{{ $order->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'لا توجد طلبات مسجلة في هذا القسم.' : 'No orders recorded in this section.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection

