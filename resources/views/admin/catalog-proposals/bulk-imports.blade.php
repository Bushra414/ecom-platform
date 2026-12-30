@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'عمليات الإضافة بالجملة' : 'Bulk Product Imports')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'عمليات الإضافة بالجملة' : 'Bulk Product Imports' }}</h1>
            <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'متابعة حالة الملفات والأخطاء.' : 'Monitor merchant bulk uploads, failures, and audit history.' }}</p>
        </div>
        <a href="{{ route($lp.'admin.catalog_proposals.index') }}" class="px-4 py-2 rounded-xl bg-[#182a45] border border-[#1e3557] text-xs font-bold text-white">
            {{ app()->getLocale() === 'ar' ? 'العودة للمقترحات' : 'Back to Proposals' }}
        </a>
    </div>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0E1B2E] text-[#8B9EB7]">
                <tr>
                    <th class="px-5 py-3">File</th>
                    <th class="px-5 py-3">Merchant</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Total</th>
                    <th class="px-5 py-3">Imported</th>
                    <th class="px-5 py-3">Errors / Failed</th>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557] text-white">
                @forelse($imports as $import)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $import->original_filename }}</td>
                        <td class="px-5 py-3">{{ $import->merchant?->display_name }}</td>
                        <td class="px-5 py-3">{{ $import->status }}</td>
                        <td class="px-5 py-3">{{ $import->total_rows }}</td>
                        <td class="px-5 py-3 text-emerald-400">{{ $import->imported_rows }}</td>
                        <td class="px-5 py-3 text-red-400">{{ $import->error_rows + $import->failed_rows }}</td>
                        <td class="px-5 py-3 text-[#8B9EB7]">{{ $import->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route($lp.'admin.products.approval.batches.show', $import) }}"
                               class="inline-flex items-center px-3 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#E89725] text-[#E2EAF4] hover:text-[#0E1B2E] font-bold text-xs border border-[#27446e] transition">
                                {{ __('admin.product_approval.btn_review_batch') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-8 text-center text-[#8B9EB7]">No bulk imports recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $imports->links() }}
</div>
@endsection
