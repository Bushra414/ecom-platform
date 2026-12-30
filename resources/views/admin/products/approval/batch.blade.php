@extends('admin.layouts.app')

@section('title', __('admin.product_approval.batch_title'))

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
@endphp

@section('content')
<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-xs text-[#8B9EB7] mb-1.5">
                <a href="{{ route($lp.'admin.products.approval.index') }}" class="hover:text-[#E89725]">{{ __('admin.product_approval.breadcrumb_current') }}</a>
                <span>›</span>
                <span class="text-[#CBD7E8]">{{ $import->original_filename }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.product_approval.batch_title') }}</h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ $import->merchant?->display_name }} &bull; {{ $import->store?->name ?? 'N/A' }} &bull; {{ $import->created_at?->format('M d, Y H:i') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(($counts['pending'] ?? 0) > 0)
                <form method="POST" action="{{ route($lp.'admin.products.approval.batches.decide', $import) }}"
                      onsubmit="return confirm('{{ __('admin.product_approval.confirm_approve_all') }}')">
                    @csrf
                    <input type="hidden" name="decision" value="approved">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        <span>{{ __('admin.product_approval.btn_approve_all_pending') }} ({{ $counts['pending'] }})</span>
                    </button>
                </form>
                <button type="button" id="batch-all-reject-toggle"
                        class="px-4 py-2 rounded-xl bg-red-600/90 hover:bg-red-500 text-white text-xs font-bold transition">
                    {{ __('admin.product_approval.btn_reject_all_pending') }}
                </button>
            @endif
            <a href="{{ route($lp.'admin.catalog_proposals.bulk-imports') }}"
               class="px-3.5 py-2 rounded-xl bg-[#182a45] border border-[#27446e] text-xs font-semibold text-[#E2EAF4] hover:text-white transition">
                {{ __('admin.product_approval.back_to_queue') }}
            </a>
        </div>
    </div>

    <!-- Reject All Pending Panel (hidden by default) -->
    <div id="batch-all-reject-panel" class="hidden bg-[#301618] border border-[#522428] rounded-2xl p-4">
        <form method="POST" action="{{ route($lp.'admin.products.approval.batches.decide', $import) }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="hidden" name="decision" value="rejected">
            <input type="text" name="reason" required maxlength="1000"
                   placeholder="{{ __('admin.product_approval.reject_reason_placeholder') }}"
                   class="flex-1 bg-[#0a1424] text-xs text-white placeholder-[#8B9EB7] px-3.5 py-2.5 rounded-xl border border-[#522428] focus:outline-none focus:border-red-400">
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold whitespace-nowrap">
                    {{ __('admin.product_approval.btn_reject_all_pending') }}
                </button>
                <button type="button" id="batch-all-reject-cancel" class="px-3.5 py-2.5 rounded-xl bg-[#182a45] hover:bg-[#203454] text-[#CBD7E8] text-xs font-semibold">
                    {{ $isAr ? 'إلغاء' : 'Cancel' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Pills -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-4">
            <div class="text-[11px] text-[#8B9EB7]">Total Listings</div>
            <div class="text-xl font-bold text-white mt-1">{{ $counts['total'] }}</div>
        </div>
        <div class="bg-[#132238] border border-[#3d2f1c] rounded-2xl p-4">
            <div class="text-[11px] text-[#E89725]">{{ __('admin.product_approval.status_pending') }}</div>
            <div class="text-xl font-bold text-[#E89725] mt-1">{{ $counts['pending'] }}</div>
        </div>
        <div class="bg-[#132238] border border-[#1b4d3e] rounded-2xl p-4">
            <div class="text-[11px] text-[#34d399]">{{ __('admin.product_approval.status_active') }}</div>
            <div class="text-xl font-bold text-[#34d399] mt-1">{{ $counts['active'] }}</div>
        </div>
        <div class="bg-[#132238] border border-[#522428] rounded-2xl p-4">
            <div class="text-[11px] text-[#f87171]">{{ __('admin.product_approval.status_rejected') }}</div>
            <div class="text-xl font-bold text-[#f87171] mt-1">{{ $counts['rejected'] }}</div>
        </div>
    </div>

    <!-- Selected Action Bar (hidden until >= 1 checkbox is selected) -->
    <div id="batch-action-bar" class="hidden bg-[#182a45] border border-[#27446e] rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1.5 font-semibold text-white">
                <span id="batch-selected-count" class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-[#E89725] text-[#0a1424] text-[11px] font-bold">0</span>
                <span>{{ __('admin.product_approval.selected_count') }}</span>
            </span>
            <button type="button" id="batch-clear-btn" class="text-[#8B9EB7] hover:text-white underline text-[11px]">
                {{ $isAr ? 'إلغاء التحديد' : 'Clear' }}
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route($lp.'admin.products.approval.batches.decide', $import) }}">
                @csrf
                <input type="hidden" name="decision" value="approved">
                <div class="batch-ids-container"></div>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">
                    {{ __('admin.product_approval.btn_approve_selected') }}
                </button>
            </form>
            <button type="button" id="batch-toggle-reject-btn" class="px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold">
                {{ __('admin.product_approval.btn_reject_selected') }}
            </button>
        </div>
    </div>

    <div id="batch-reject-panel" class="hidden bg-[#301618] border border-[#522428] rounded-2xl p-4">
        <form method="POST" action="{{ route($lp.'admin.products.approval.batches.decide', $import) }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="hidden" name="decision" value="rejected">
            <div class="batch-ids-container"></div>
            <input type="text" name="reason" required maxlength="1000"
                   placeholder="{{ __('admin.product_approval.reject_reason_placeholder') }}"
                   class="flex-1 bg-[#0a1424] text-xs text-white placeholder-[#8B9EB7] px-3.5 py-2.5 rounded-xl border border-[#522428] focus:outline-none focus:border-red-400">
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold">
                    {{ __('admin.product_approval.btn_reject_selected') }}
                </button>
                <button type="button" id="batch-cancel-reject-btn" class="px-3.5 py-2.5 rounded-xl bg-[#182a45] hover:bg-[#203454] text-[#CBD7E8] text-xs font-semibold">
                    {{ $isAr ? 'إلغاء' : 'Cancel' }}
                </button>
            </div>
        </form>
    </div>

    <!-- All Listings Table -->
    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden">
        @if($listings->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#E2EAF4]">
                    <thead class="bg-[#0a1424] text-[#8B9EB7] text-[11px] uppercase tracking-wider border-b border-[#1e3557]">
                        <tr>
                            <th class="px-4 py-3.5 w-11">
                                @if(($counts['pending'] ?? 0) > 0)
                                    <input type="checkbox" id="select-all-pending"
                                           aria-label="{{ __('admin.product_approval.select_all') }}"
                                           class="w-4 h-4 rounded border-[#27446e] bg-[#0a1424] accent-[#E89725] cursor-pointer">
                                @endif
                            </th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_product') }}</th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_terms') }}</th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_status') }}</th>
                            <th class="px-5 py-3.5 font-semibold text-right">{{ __('admin.product_approval.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($listings as $listing)
                            @php
                                $product = $listing->variant?->product;
                                $productTitle = $isAr ? ($product?->name_ar ?? $product?->name_en) : ($product?->name_en ?? $product?->name_ar ?? 'Unnamed Listing');
                                $lStatus = $listing->status?->value ?? 'draft';
                                $isPending = $lStatus === 'pending_review';
                                $firstMedia = $listing->media->first();
                                $hasRealImage = $firstMedia && ! empty($firstMedia->object_key);
                                $previewUrl = $hasRealImage
                                    ? $firstMedia->url
                                    : \App\Services\ProductImageResolver::resolveCategoryImage(null, $product?->primaryCategory?->slug);
                            @endphp
                            <tr class="approval-row hover:bg-[#182a45] transition">
                                <td class="px-4 py-3.5">
                                    @if($isPending)
                                        <input type="checkbox" value="{{ $listing->public_id }}"
                                               class="listing-checkbox w-4 h-4 rounded border-[#27446e] bg-[#0a1424] accent-[#E89725] cursor-pointer">
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3.5">
                                        <button type="button"
                                                class="group relative w-12 h-12 rounded-xl bg-[#0a1424] border {{ $hasRealImage ? 'border-[#27446e] hover:border-[#E89725]' : 'border-[#1e3557] opacity-75' }} overflow-hidden flex-shrink-0 transition"
                                                data-preview-src="{{ $previewUrl }}"
                                                data-preview-title="{{ $productTitle }}"
                                                data-preview-sku="{{ $listing->seller_sku }}"
                                                data-preview-is-fallback="{{ $hasRealImage ? '0' : '1' }}">
                                            <img src="{{ $previewUrl }}" alt="{{ $productTitle }}" loading="lazy"
                                                 class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-110">
                                            @if(! $hasRealImage)
                                                <span class="absolute bottom-0 inset-x-0 bg-[#0a1424]/85 text-[8px] font-semibold text-[#8B9EB7] text-center py-0.5 leading-none">
                                                    {{ $isAr ? 'قسم' : 'CAT' }}
                                                </span>
                                            @endif
                                        </button>
                                        <div>
                                            <a href="{{ route($lp.'admin.products.approval.show', $listing) }}" class="font-semibold text-white hover:text-[#E89725]">
                                                {{ $productTitle }}
                                            </a>
                                            <div class="text-[11px] text-[#8B9EB7] mt-0.5">
                                                SKU: <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded text-[10px]">{{ $listing->seller_sku }}</code>
                                                @if($product?->brand) &bull; {{ $product->brand->name }} @endif
                                                @if($product?->primaryCategory) &bull; {{ $isAr ? $product->primaryCategory->name_ar : $product->primaryCategory->name_en }} @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-white">{{ number_format((float) $listing->price, 2) }} {{ $listing->currency }}</div>
                                    <div class="text-[11px] text-[#8B9EB7]">Stock: <strong class="text-white">{{ $listing->stock_quantity }}</strong></div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-medium border {{ $lStatus === 'active' ? 'bg-[#102d24] text-[#34d399] border-[#1b4d3e]' : ($isPending ? 'bg-[#2b2216] text-[#E89725] border-[#3d2f1c]' : 'bg-[#301618] text-[#f87171] border-[#522428]') }}">
                                        {{ ucfirst(str_replace('_', ' ', $lStatus)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route($lp.'admin.products.approval.show', $listing) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#E89725] text-[#E2EAF4] hover:text-[#0E1B2E] font-bold text-xs border border-[#27446e] transition">
                                        {{ __('admin.product_approval.btn_review') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-12 text-center text-xs text-[#8B9EB7]">{{ __('admin.product_approval.batch_empty') }}</div>
        @endif
    </div>
</div>

<!-- Product Image Preview Lightbox -->
<div id="image-preview-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
    <div class="relative bg-[#132238] border border-[#27446e] rounded-2xl max-w-lg w-full overflow-hidden shadow-2xl">
        <div class="flex items-center justify-between px-4 py-3 border-b border-[#1e3557]">
            <div class="min-w-0">
                <div id="preview-modal-title" class="text-sm font-bold text-white truncate"></div>
                <div id="preview-modal-meta" class="text-[11px] text-[#8B9EB7] mt-0.5"></div>
            </div>
            <button type="button" id="preview-modal-close" class="w-8 h-8 rounded-lg bg-[#0a1424] hover:bg-[#182a45] text-[#CBD7E8] flex items-center justify-center text-lg leading-none">&times;</button>
        </div>
        <div class="bg-[#0a1424] p-4 flex items-center justify-center min-h-[260px]">
            <img id="preview-modal-img" src="" alt="" class="max-h-[420px] w-auto rounded-xl object-contain">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const allRejectToggle = document.getElementById('batch-all-reject-toggle');
    const allRejectPanel = document.getElementById('batch-all-reject-panel');
    const allRejectCancel = document.getElementById('batch-all-reject-cancel');
    const selectAll = document.getElementById('select-all-pending');
    const checkboxes = Array.from(document.querySelectorAll('.listing-checkbox'));
    const bar = document.getElementById('batch-action-bar');
    const countEl = document.getElementById('batch-selected-count');
    const rejectPanel = document.getElementById('batch-reject-panel');
    const toggleRejectBtn = document.getElementById('batch-toggle-reject-btn');
    const cancelRejectBtn = document.getElementById('batch-cancel-reject-btn');
    const clearBtn = document.getElementById('batch-clear-btn');
    const containers = document.querySelectorAll('.batch-ids-container');

    if (allRejectToggle && allRejectPanel) {
        allRejectToggle.addEventListener('click', () => {
            allRejectPanel.classList.toggle('hidden');
            if (rejectPanel) rejectPanel.classList.add('hidden');
        });
    }
    if (allRejectCancel && allRejectPanel) {
        allRejectCancel.addEventListener('click', () => allRejectPanel.classList.add('hidden'));
    }

    function syncSelection() {
        const selected = checkboxes.filter((cb) => cb.checked).map((cb) => cb.value);
        checkboxes.forEach((cb) => {
            const row = cb.closest('.approval-row');
            if (row) row.classList.toggle('bg-[#1a2f4d]', cb.checked);
        });
        containers.forEach((container) => {
            container.innerHTML = '';
            selected.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'listing_ids[]';
                input.value = id;
                container.appendChild(input);
            });
        });
        if (countEl) countEl.textContent = String(selected.length);
        if (bar) bar.classList.toggle('hidden', selected.length === 0);
        if (selected.length === 0 && rejectPanel) rejectPanel.classList.add('hidden');
        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && selected.length === checkboxes.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            checkboxes.forEach((cb) => { cb.checked = selectAll.checked; });
            syncSelection();
        });
    }
    checkboxes.forEach((cb) => cb.addEventListener('change', syncSelection));
    if (clearBtn) clearBtn.addEventListener('click', () => { checkboxes.forEach((cb) => { cb.checked = false; }); syncSelection(); });
    if (toggleRejectBtn && rejectPanel) {
        toggleRejectBtn.addEventListener('click', () => {
            rejectPanel.classList.toggle('hidden');
            if (allRejectPanel) allRejectPanel.classList.add('hidden');
        });
    }
    if (cancelRejectBtn && rejectPanel) cancelRejectBtn.addEventListener('click', () => rejectPanel.classList.add('hidden'));

    const modal = document.getElementById('image-preview-modal');
    const modalImg = document.getElementById('preview-modal-img');
    const modalTitle = document.getElementById('preview-modal-title');
    const modalMeta = document.getElementById('preview-modal-meta');
    const modalClose = document.getElementById('preview-modal-close');
    const closeModal = () => { if (modal) modal.classList.add('hidden'); if (modalImg) modalImg.src = ''; };

    document.querySelectorAll('[data-preview-src]').forEach((btn) => {
        btn.addEventListener('click', () => {
            modalImg.src = btn.dataset.previewSrc || '';
            modalTitle.textContent = btn.dataset.previewTitle || '';
            modalMeta.textContent = 'SKU: ' + (btn.dataset.previewSku || '') + (btn.dataset.previewIsFallback === '1' ? ' • Category fallback preview (no product photo uploaded)' : '');
            modal.classList.remove('hidden');
        });
    });
    if (modalClose) modalClose.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

    syncSelection();
});
</script>
@endpush
