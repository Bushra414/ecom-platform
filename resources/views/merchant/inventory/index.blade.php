@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة المخزون الفعلي' : 'Branch Inventory')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'المخزون' : 'Inventory' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'إدارة المخزون الذري للفروع (M-09)' : 'Atomic Branch Inventory (M-09)' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'تحديث فوري لكميات المخزون مع حماية الكميات المحجوزة للزبائن وتوثيق حركات الجرد.' : 'Real-time stock management with reserved stock locking and movement audit trail.' }}
            </p>
        </div>
    </div>

    <!-- Inventory Table -->
    <div class="overflow-x-auto rounded-2xl border border-[#1e3557] bg-[#132238]">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#0a1424] text-[#8B9EB7] uppercase text-[11px] border-b border-[#1e3557]">
                <tr>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المنتج' : 'Product' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'الفرع' : 'Branch' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المخزون الكلي' : 'Total Stock' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المحجوز للشراء' : 'Reserved' }}</th>
                    <th class="px-5 py-3.5 font-semibold">{{ app()->getLocale() === 'ar' ? 'المتاح للبيع' : 'Available' }}</th>
                    <th class="px-5 py-3.5 font-semibold text-right">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($listings as $listing)
                    <tr class="hover:bg-[#182a45]/50 transition">
                        <td class="px-5 py-4">
                            <div class="font-bold text-white text-sm">
                                {{ app()->getLocale() === 'ar' ? ($listing->variant?->product?->name_ar ?? 'منتج') : ($listing->variant?->product?->name_en ?? $listing->variant?->product?->name_ar ?? 'Product') }}
                            </div>
                            <div class="text-[11px] text-[#8B9EB7]">SKU: {{ $listing->seller_sku ?? 'N/A' }}</div>
                        </td>
                        <td class="px-5 py-4 text-[#8B9EB7]">{{ $listing->store?->name_ar ?? 'الفرع الرئيسي' }}</td>
                        <td class="px-5 py-4 font-bold text-sm">{{ $listing->stock_quantity }}</td>
                        <td class="px-5 py-4 text-amber-400 font-semibold">0</td>
                        <td class="px-5 py-4 font-bold text-emerald-400 text-sm">{{ $listing->stock_quantity }}</td>
                        <td class="px-5 py-4 text-right">
                            @php $lp = app()->getLocale() === 'ar' ? 'ar.' : ''; @endphp
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-[#E89725] text-[#0E1B2E] hover:bg-[#f5a438] transition">
                                    {{ app()->getLocale() === 'ar' ? 'تعديل سريع' : 'Quick Adjust' }}
                                </button>
                                <a href="{{ route($lp.'merchant.inventory.history', $listing) }}"
                                   class="px-3 py-1.5 rounded-lg text-xs font-bold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                    {{ app()->getLocale() === 'ar' ? 'سجل الحركات' : 'History' }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-[#8B9EB7]">
                            {{ app()->getLocale() === 'ar' ? 'لا توجد عناصر مخزون حالياً.' : 'No inventory items recorded.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($listings->hasPages())
        <div class="mt-4">
            {{ $listings->links() }}
        </div>
    @endif
</div>
@endsection

