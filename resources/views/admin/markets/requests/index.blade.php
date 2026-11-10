@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'طلبات إضافة الأسواق والمناطق التجارية' : 'Commercial District Addition Requests')

@section('content')
<div class="space-y-6">
    <!-- Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.index') }}" class="hover:text-white transition">
                    {{ __('admin.nav.markets') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'طلبات الإضافة' : 'Addition Requests' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'طلبات إضافة الأسواق التجارية غير المدرجة' : 'Unlisted District Addition Requests' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'مراجعة وتدقيق اقتراحات التجار لأسواق وشوارع تجارية جديدة وإضافتها للمنصة.' : 'Review merchant requests to add unlisted physical commercial markets.' }}
            </p>
        </div>

        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'العودة لقائمة الأسواق' : 'Back to Markets' }}
        </a>
    </div>

    <!-- Status Tabs -->
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 text-xs">
        @php
            $currentStatus = request('status', 'pending');
        @endphp
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.index', ['status' => 'pending']) }}"
           class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentStatus === 'pending' ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-[#132238] text-[#8B9EB7] hover:text-white' }}">
            {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending' }}
        </a>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.index', ['status' => 'approved']) }}"
           class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentStatus === 'approved' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/40' : 'bg-[#132238] text-[#8B9EB7] hover:text-white' }}">
            {{ app()->getLocale() === 'ar' ? 'تمت الموافقة' : 'Approved' }}
        </a>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.index', ['status' => 'rejected']) }}"
           class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentStatus === 'rejected' ? 'bg-rose-500/20 text-rose-400 border border-rose-500/40' : 'bg-[#132238] text-[#8B9EB7] hover:text-white' }}">
            {{ app()->getLocale() === 'ar' ? 'مرفوضة' : 'Rejected' }}
        </a>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.index', ['status' => 'all']) }}"
           class="px-3.5 py-1.5 rounded-xl font-semibold transition {{ $currentStatus === 'all' ? 'bg-[#182a45] text-white' : 'bg-[#132238] text-[#8B9EB7] hover:text-white' }}">
            {{ app()->getLocale() === 'ar' ? 'جميع الطلبات' : 'All Requests' }}
        </a>
    </div>

    <!-- Requests Table -->
    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] bg-[#0a1424] border-b border-[#1e3557]">
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'اسم السوق المطلوب' : 'Requested District' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المدينة' : 'City' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'مقدم الطلب' : 'Requested By' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الملاحظات' : 'Notes' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'تاريخ الطلب' : 'Date' }}</th>
                        <th class="py-3 px-4 font-semibold text-center">{{ app()->getLocale() === 'ar' ? 'الإجراء' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($requests as $req)
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3.5 px-4 font-bold text-white">
                                {{ $req->requested_market_name }}
                            </td>
                            <td class="py-3.5 px-4">
                                {{ $req->city_name ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                {{ $req->user?->name ?? 'تاجر مسجل' }}
                                <span class="block text-[11px] text-[#5D7290]">{{ $req->user?->phone ?? $req->user?->email }}</span>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs truncate">
                                {{ $req->notes ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($req->status === 'approved')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'معتمد' : 'Approved' }}
                                    </span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'مرفوض' : 'Rejected' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-[#5D7290]">
                                {{ $req->created_at->format('Y-m-d H:i') }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.requests.show', $req) }}"
                                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition inline-block">
                                    {{ app()->getLocale() === 'ar' ? 'مراجعة واتخاذ قرار' : 'Review' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لا توجد طلبات في هذه الحالة.' : 'No requests found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($requests->hasPages())
        <div class="mt-4">
            {{ $requests->links() }}
        </div>
    @endif
</div>
@endsection

