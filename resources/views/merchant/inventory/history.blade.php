@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'سجل حركات المخزون' : 'Inventory Movements History')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div>
        <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'merchant.dashboard') }}" class="hover:text-white transition">
                {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
            </a>
            <span>/</span>
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'merchant.inventory.index') }}" class="hover:text-white transition">
                {{ app()->getLocale() === 'ar' ? 'المخزون' : 'Inventory' }}
            </a>
            <span>/</span>
            <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'سجل الحركات' : 'Movements' }}</span>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
            {{ app()->getLocale() === 'ar' ? 'سجل حركات المخزون والتدقيق (M-10)' : 'Inventory Movement Audit Log (M-10)' }}
        </h1>
        <p class="text-xs text-[#8B9EB7] mt-0.5">
            {{ app()->getLocale() === 'ar' ? 'سجل غير قابل للتعديل لجميع عمليات الإضافة، البيع، الحجز، والإتلاف للمنتج:' : 'Immutable audit trail of all additions, sales, reservations, and manual adjustments for:' }}
            <span class="text-white font-bold">{{ $listing->variant?->product?->name_ar }}</span>
        </p>
    </div>

    <!-- Movements Table -->
    <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'نوع الحركة' : 'Type' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الكمية السابقة' : 'Before' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'التغيير' : 'Delta' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الكمية الحالية' : 'After' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'السبب / المرجع' : 'Reason / Ref' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المسؤول' : 'Actor' }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'التوقيت' : 'Timestamp' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($movements as $m)
                    <tr class="hover:bg-[#182a45]/50 transition">
                        <td class="px-5 py-4 font-semibold capitalize text-[#E89725]">{{ $m->change_type }}</td>
                        <td class="px-5 py-4 text-[#8B9EB7]">{{ $m->quantity_before }}</td>
                        <td class="px-5 py-4 font-bold {{ $m->quantity_delta >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $m->quantity_delta > 0 ? '+'.$m->quantity_delta : $m->quantity_delta }}
                        </td>
                        <td class="px-5 py-4 font-bold">{{ $m->quantity_after }}</td>
                        <td class="px-5 py-4 text-[#8B9EB7]">{{ $m->reason ?? 'Initial stock entry' }}</td>
                        <td class="px-5 py-4">{{ $m->user?->name ?? 'System' }}</td>
                        <td class="px-5 py-4 text-right text-[#8B9EB7]">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'لا توجد حركات مسجلة لهذا الصنف حتى الآن.' : 'No movement entries logged for this item yet.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($movements->hasPages())
        <div class="mt-4">
            {{ $movements->links() }}
        </div>
    @endif
</div>
@endsection

