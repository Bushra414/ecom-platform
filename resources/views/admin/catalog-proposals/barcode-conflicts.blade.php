@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعارضات الباركود' : 'Barcode Conflicts')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'تعارضات الباركود (GTIN)' : 'Barcode Conflicts' }}</h1>
            <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'مراجعة محاولات ربط باركود مسجل مسبقاً بمنتج آخر.' : 'Review conflicting barcode association attempts without overwriting existing records.' }}</p>
        </div>
        <a href="{{ route($lp.'admin.catalog_proposals.index') }}" class="px-4 py-2 rounded-xl bg-[#182a45] border border-[#1e3557] text-xs font-bold text-white">
            {{ app()->getLocale() === 'ar' ? 'العودة للمقترحات' : 'Back to Proposals' }}
        </a>
    </div>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0E1B2E] text-[#8B9EB7]">
                <tr>
                    <th class="px-5 py-3">GTIN</th>
                    <th class="px-5 py-3">{{ app()->getLocale() === 'ar' ? 'التاجر' : 'Merchant' }}</th>
                    <th class="px-5 py-3">{{ app()->getLocale() === 'ar' ? 'المنتج الحالي' : 'Existing Product' }}</th>
                    <th class="px-5 py-3">{{ app()->getLocale() === 'ar' ? 'المنتج المرسل' : 'Attempted Product' }}</th>
                    <th class="px-5 py-3">{{ app()->getLocale() === 'ar' ? 'المصدر' : 'Source' }}</th>
                    <th class="px-5 py-3">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($conflicts as $conflict)
                    <tr>
                        <td class="px-5 py-3 font-mono">{{ $conflict->attempted_gtin }}</td>
                        <td class="px-5 py-3">{{ $conflict->merchant?->display_name }}</td>
                        <td class="px-5 py-3">{{ $conflict->existingVariant?->product?->name_en ?: $conflict->existingVariant?->product?->name_ar ?: '-' }}</td>
                        <td class="px-5 py-3">{{ $conflict->attempted_product_name ?: '-' }}</td>
                        <td class="px-5 py-3">{{ $conflict->source }}</td>
                        <td class="px-5 py-3">{{ $conflict->status }}</td>
                        <td class="px-5 py-3 text-right">
                            @if($conflict->status === 'open')
                                <form action="{{ route($lp.'admin.catalog_proposals.barcode-conflicts.resolve', $conflict) }}" method="POST" class="inline-flex gap-2">
                                    @csrf
                                    <button name="status" value="resolved" class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-bold">Resolve</button>
                                    <button name="status" value="dismissed" class="px-3 py-1 rounded-lg bg-[#182a45] text-[#8B9EB7] font-bold">Dismiss</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-[#8B9EB7]">No barcode conflicts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $conflicts->links() }}
</div>
@endsection
