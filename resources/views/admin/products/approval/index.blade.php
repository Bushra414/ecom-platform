@extends('admin.layouts.app')

@section('title', __('admin.product_approval.title'))

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
@endphp

@section('content')
<div class="space-y-5">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-xs text-[#8B9EB7] mb-1.5 font-normal">
                <span>{{ __('admin.product_approval.breadcrumb_store') }}</span>
                <span>›</span>
                <span class="text-[#CBD7E8]">{{ __('admin.product_approval.breadcrumb_current') }}</span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.product_approval.title') }}</h1>
                @if(($counts['pending'] ?? 0) > 0)
                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-[#2b2216] text-[#E89725] font-semibold border border-[#3d2f1c]">
                        {{ $counts['pending'] }} {{ __('admin.product_approval.filter_pending') }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-[#8B9EB7] mt-1 font-normal">
                {{ __('admin.product_approval.subtitle') }}
            </p>
        </div>
    </div>

    <!-- Filter Tabs & Search Bar -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 bg-[#132238] p-3 rounded-2xl border border-[#1e3557]">
        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 xl:pb-0">
            @php
                $tabs = [
                    'pending' => ['label' => __('admin.product_approval.filter_pending'), 'count' => $counts['pending'] ?? 0, 'color' => 'text-[#E89725]'],
                    'active' => ['label' => __('admin.product_approval.filter_active'), 'count' => $counts['active'] ?? 0, 'color' => 'text-[#34d399]'],
                    'rejected' => ['label' => __('admin.product_approval.filter_rejected'), 'count' => $counts['rejected'] ?? 0, 'color' => 'text-[#f87171]'],
                    'all' => ['label' => __('admin.product_approval.filter_all'), 'count' => $counts['all'] ?? 0, 'color' => 'text-[#8B9EB7]'],
                ];
            @endphp

            @foreach($tabs as $key => $tab)
                <a href="{{ route($lp.'admin.products.approval.index', array_merge(request()->query(), ['status' => $key, 'page' => 1])) }}"
                   onclick="window.ShaabyatiLoader && window.ShaabyatiLoader.show('products-table-loader')"
                   class="px-3.5 py-2 rounded-xl text-xs font-medium transition whitespace-nowrap flex items-center gap-2 {{ $status === $key ? 'bg-[#182a45] text-[#E89725] border border-[#27446e] shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45] border border-transparent' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-[#0a1424] font-semibold {{ $tab['color'] }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Filter & Search Controls -->
        <form method="GET" action="{{ route($lp.'admin.products.approval.index') }}" data-loader-id="products-table-loader" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="relative">
                <select name="store_id"
                        onchange="window.ShaabyatiLoader && window.ShaabyatiLoader.show('products-table-loader'); this.form.submit()"
                        class="appearance-none bg-[#0a1424] text-xs text-[#E2EAF4] pl-3 pr-8 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] min-w-[140px] cursor-pointer">
                    <option value="">{{ __('admin.product_approval.filter_all_stores') }}</option>
                    @foreach($stores as $storeOption)
                        <option value="{{ $storeOption->public_id }}" {{ ($storeId ?? '') === $storeOption->public_id ? 'selected' : '' }}>
                            {{ $isAr ? ($storeOption->name_ar ?: $storeOption->name_en) : ($storeOption->name_en ?: $storeOption->name_ar) }}
                        </option>
                    @endforeach
                </select>
                <svg class="w-3.5 h-3.5 text-[#8B9EB7] pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                </svg>
            </div>

            <div class="relative">
                <select name="per_page"
                        onchange="window.ShaabyatiLoader && window.ShaabyatiLoader.show('products-table-loader'); this.form.submit()"
                        class="appearance-none bg-[#0a1424] text-xs text-[#E2EAF4] pl-3 pr-8 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] min-w-[100px] cursor-pointer">
                    @foreach([15, 50, 100] as $size)
                        <option value="{{ $size }}" {{ ($perPage ?? 15) === $size ? 'selected' : '' }}>{{ $size }} / page</option>
                    @endforeach
                </select>
                <svg class="w-3.5 h-3.5 text-[#8B9EB7] pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                </svg>
            </div>

            <div class="relative flex-1 sm:flex-none sm:w-64">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="{{ __('admin.product_approval.search_placeholder') }}"
                       class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] pl-3 pr-8 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] transition">
                @if($search)
                    <a href="{{ route($lp.'admin.products.approval.index', ['status' => $status, 'store_id' => $storeId, 'per_page' => $perPage]) }}"
                       onclick="window.ShaabyatiLoader && window.ShaabyatiLoader.show('products-table-loader')"
                       class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#8B9EB7] hover:text-white text-sm leading-none">&times;</a>
                @endif
            </div>

            <button type="submit" class="px-4 py-2 bg-[#182a45] hover:bg-[#203454] text-white rounded-xl border border-[#27446e] text-xs font-semibold transition">
                {{ __('admin.common.search') }}
            </button>
        </form>
    </div>

    <!-- Batch Selection Action Bar (hidden until >= 1 checkbox is selected) -->
    <div id="batch-action-bar" class="hidden bg-[#182a45] border border-[#27446e] rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-md">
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
            <form method="POST" action="{{ route($lp.'admin.products.approval.batch_decide') }}" id="batch-approve-form">
                @csrf
                <input type="hidden" name="decision" value="approved">
                <div class="batch-ids-container"></div>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                    <span>{{ __('admin.product_approval.btn_approve_selected') }}</span>
                </button>
            </form>
            <button type="button" id="batch-toggle-reject-btn"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-600/90 hover:bg-red-500 text-white text-xs font-bold transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                <span>{{ __('admin.product_approval.btn_reject_selected') }}</span>
            </button>
        </div>
    </div>

    <!-- Batch Reject Reason Panel (hidden until Reject Selected is clicked) -->
    <div id="batch-reject-panel" class="hidden bg-[#301618] border border-[#522428] rounded-2xl p-4">
        <form method="POST" action="{{ route($lp.'admin.products.approval.batch_decide') }}" id="batch-reject-form" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="hidden" name="decision" value="rejected">
            <div class="batch-ids-container"></div>
            <input type="text" name="reason" required maxlength="1000"
                   placeholder="{{ __('admin.product_approval.reject_reason_placeholder') }}"
                   class="flex-1 bg-[#0a1424] text-xs text-white placeholder-[#8B9EB7] px-3.5 py-2.5 rounded-xl border border-[#522428] focus:outline-none focus:border-red-400">
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold whitespace-nowrap">
                    {{ __('admin.product_approval.btn_reject_selected') }}
                </button>
                <button type="button" id="batch-cancel-reject-btn" class="px-3.5 py-2.5 rounded-xl bg-[#182a45] hover:bg-[#203454] text-[#CBD7E8] text-xs font-semibold">
                    {{ $isAr ? 'إلغاء' : 'Cancel' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Listings Table Card -->
    <div class="relative bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-sm min-h-[220px]">
        <x-shaabyati-loader variant="table" id="products-table-loader" :hidden="true" message="Updating listings..." />

        @if($listings->count() > 0)
            @php
                $hasPendingOnPage = $listings->getCollection()->contains(fn ($l) => ($l->status?->value ?? '') === 'pending_review');
            @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#E2EAF4]">
                    <thead class="bg-[#0a1424] text-[#8B9EB7] text-[11px] uppercase tracking-wider border-b border-[#1e3557]">
                        <tr>
                            <th class="px-4 py-3.5 w-11">
                                @if($hasPendingOnPage)
                                    <input type="checkbox" id="select-all-pending"
                                           aria-label="{{ __('admin.product_approval.select_all') }}"
                                           class="w-4 h-4 rounded border-[#27446e] bg-[#0a1424] accent-[#E89725] cursor-pointer">
                                @endif
                            </th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_product') }}</th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_store') }}</th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_terms') }}</th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_submitted') }}</th>
                            <th class="px-5 py-3.5 font-semibold">{{ __('admin.product_approval.col_status') }}</th>
                            <th class="px-5 py-3.5 font-semibold text-right">{{ __('admin.product_approval.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($listings as $listing)
                            @php
                                $product = $listing->variant?->product;
                                $productTitle = $isAr ? ($product?->name_ar ?? $product?->name_en) : ($product?->name_en ?? $product?->name_ar ?? 'Unnamed Listing');
                                $isProvisional = $product?->isProvisional() ?? false;
                                $lStatus = $listing->status?->value ?? 'draft';
                                $isPending = $lStatus === 'pending_review';
                                $firstMedia = $listing->media->first();
                                $hasRealImage = $firstMedia && ! empty($firstMedia->object_key);
                                $previewUrl = $hasRealImage
                                    ? $firstMedia->url
                                    : \App\Services\ProductImageResolver::resolveCategoryImage(null, $product?->primaryCategory?->slug);
                            @endphp
                            <tr class="approval-row hover:bg-[#182a45] transition" data-listing-row="{{ $listing->public_id }}">
                                <td class="px-4 py-4">
                                    @if($isPending)
                                        <input type="checkbox" value="{{ $listing->public_id }}"
                                               class="listing-checkbox w-4 h-4 rounded border-[#27446e] bg-[#0a1424] accent-[#E89725] cursor-pointer">
                                    @endif
                                </td>

                                <!-- Product & Variant Info with Preview Image -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3.5">
                                        <button type="button"
                                                class="group relative w-12 h-12 rounded-xl bg-[#0a1424] border {{ $hasRealImage ? 'border-[#27446e] hover:border-[#E89725]' : 'border-[#1e3557] opacity-75' }} overflow-hidden flex-shrink-0 transition focus:outline-none focus:ring-2 focus:ring-[#E89725]"
                                                data-preview-src="{{ $previewUrl }}"
                                                data-preview-title="{{ $productTitle }}"
                                                data-preview-sku="{{ $listing->seller_sku }}"
                                                data-preview-is-fallback="{{ $hasRealImage ? '0' : '1' }}"
                                                title="{{ $hasRealImage ? ($isAr ? 'اضغط لمعاينة الصورة' : 'Click to preview image') : ($isAr ? 'لا توجد صورة مرفوعة — صورة القسم' : 'No product photo — showing category preview') }}">
                                            <img src="{{ $previewUrl }}"
                                                 alt="{{ $productTitle }}"
                                                 loading="lazy"
                                                 class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-110">
                                            @if(! $hasRealImage)
                                                <span class="absolute bottom-0 inset-x-0 bg-[#0a1424]/85 text-[8px] font-semibold text-[#8B9EB7] text-center py-0.5 leading-none">
                                                    {{ $isAr ? 'قسم' : 'CAT' }}
                                                </span>
                                            @endif
                                        </button>

                                        <div class="leading-tight min-w-0">
                                            <div class="font-semibold text-white flex flex-wrap items-center gap-2">
                                                <a href="{{ route($lp.'admin.products.approval.show', $listing) }}" class="hover:text-[#E89725] transition truncate max-w-[260px]">
                                                    {{ $productTitle }}
                                                </a>
                                                @if($isProvisional)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-[#2b2216] text-[#E89725] font-semibold border border-[#3d2f1c] whitespace-nowrap">
                                                        {{ __('admin.product_approval.provisional_badge') }}
                                                    </span>
                                                @endif
                                                @if(isset($batchMap[$listing->id]))
                                                    <a href="{{ route($lp.'admin.products.approval.batches.show', $batchMap[$listing->id]) }}"
                                                       class="px-1.5 py-0.5 rounded text-[10px] bg-[#182a45] text-[#60a5fa] font-semibold border border-[#27446e] hover:border-[#60a5fa] whitespace-nowrap">
                                                        {{ __('admin.product_approval.batch_badge') }}
                                                    </a>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-[#8B9EB7] mt-1 flex flex-wrap items-center gap-1.5">
                                                <span>SKU: <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded text-[10px]">{{ $listing->seller_sku }}</code></span>
                                                @if($product?->brand)
                                                    <span>&bull;</span>
                                                    <span>{{ $product->brand->name }}</span>
                                                @endif
                                                @if($product?->primaryCategory)
                                                    <span>&bull;</span>
                                                    <span>{{ $isAr ? $product->primaryCategory->name_ar : $product->primaryCategory->name_en }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Store & Market -->
                                <td class="px-5 py-4">
                                    <div class="font-medium text-[#E2EAF4]">{{ $listing->store?->name ?? 'Store N/A' }}</div>
                                    <div class="text-[11px] text-[#8B9EB7] mt-0.5">
                                        {{ $listing->store?->market?->name ?? ($listing->merchant?->display_name ?? 'Marketplace') }}
                                    </div>
                                </td>

                                <!-- Commercial Terms -->
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-white">
                                        {{ number_format((float) $listing->price, 2) }} {{ $listing->currency }}
                                        @if($listing->compare_at_price && $listing->compare_at_price > $listing->price)
                                            <span class="text-[10px] text-[#5D7290] line-through ml-1">
                                                {{ number_format((float) $listing->compare_at_price, 2) }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#8B9EB7] mt-1 flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-[#0a1424] text-[#CBD7E8] border border-[#1e3557] uppercase">
                                            {{ $listing->condition?->value ?? 'New' }}
                                        </span>
                                        <span>Stock: <strong class="text-white font-semibold">{{ $listing->stock_quantity }}</strong></span>
                                    </div>
                                </td>

                                <!-- Submitted Date -->
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-[#E2EAF4]">{{ $listing->created_at?->format('M d, Y') ?? 'N/A' }}</div>
                                    <div class="text-[10px] text-[#8B9EB7]">{{ $listing->created_at?->diffForHumans() }}</div>
                                </td>

                                <!-- Status Badge -->
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @php
                                        $badgeClasses = match($lStatus) {
                                            'active' => 'bg-[#102d24] text-[#34d399] border-[#1b4d3e]',
                                            'pending_review', 'pending' => 'bg-[#2b2216] text-[#E89725] border-[#3d2f1c]',
                                            'rejected' => 'bg-[#301618] text-[#f87171] border-[#522428]',
                                            default => 'bg-[#0a1424] text-[#8B9EB7] border-[#1e3557]',
                                        };
                                        $badgeLabel = match($lStatus) {
                                            'active' => __('admin.product_approval.status_active'),
                                            'pending_review', 'pending' => __('admin.product_approval.status_pending'),
                                            'rejected' => __('admin.product_approval.status_rejected'),
                                            'draft' => __('admin.product_approval.status_draft'),
                                            'paused' => __('admin.product_approval.status_paused'),
                                            'archived' => __('admin.product_approval.status_archived'),
                                            default => ucfirst($lStatus),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium border {{ $badgeClasses }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $lStatus === 'active' ? 'bg-[#34d399]' : ($isPending ? 'bg-[#E89725]' : ($lStatus === 'rejected' ? 'bg-[#f87171]' : 'bg-[#8B9EB7]')) }}"></span>
                                        {{ $badgeLabel }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route($lp.'admin.products.approval.show', $listing) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#E89725] text-[#E2EAF4] hover:text-[#0E1B2E] font-bold text-xs border border-[#27446e] hover:border-transparent transition shadow-sm">
                                        <span>{{ __('admin.product_approval.btn_review') }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($listings->hasPages())
                <div class="px-6 py-4 border-t border-[#1e3557] flex items-center justify-between text-xs text-[#8B9EB7]">
                    <div>Showing {{ $listings->firstItem() }} to {{ $listings->lastItem() }} of {{ $listings->total() }} results</div>
                    <div>{{ $listings->links() }}</div>
                </div>
            @endif
        @else
            <div class="p-12 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-[#0a1424] border border-[#1e3557] text-[#5D7290] flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24">
                        <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                        <line x1="7" x2="7.01" y1="7" y2="7"></line>
                    </svg>
                </div>
                <div class="text-sm font-semibold text-white">{{ __('admin.product_approval.empty_title') }}</div>
                <p class="text-xs text-[#8B9EB7] max-w-sm mx-auto">{{ __('admin.product_approval.empty_message') }}</p>
                @if($status !== 'pending' || $search)
                    <div class="pt-2">
                        <a href="{{ route($lp.'admin.products.approval.index') }}" onclick="window.ShaabyatiLoader && window.ShaabyatiLoader.show('products-table-loader')" class="text-xs text-[#E89725] hover:underline font-semibold">
                            Reset filters & view pending queue
                        </a>
                    </div>
                @endif
            </div>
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
    const selectAll = document.getElementById('select-all-pending');
    const checkboxes = Array.from(document.querySelectorAll('.listing-checkbox'));
    const bar = document.getElementById('batch-action-bar');
    const countEl = document.getElementById('batch-selected-count');
    const rejectPanel = document.getElementById('batch-reject-panel');
    const toggleRejectBtn = document.getElementById('batch-toggle-reject-btn');
    const cancelRejectBtn = document.getElementById('batch-cancel-reject-btn');
    const clearBtn = document.getElementById('batch-clear-btn');
    const containers = document.querySelectorAll('.batch-ids-container');

    function syncSelection() {
        const selected = checkboxes.filter((cb) => cb.checked).map((cb) => cb.value);

        checkboxes.forEach((cb) => {
            const row = cb.closest('.approval-row');
            if (row) {
                row.classList.toggle('bg-[#1a2f4d]', cb.checked);
            }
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

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            checkboxes.forEach((cb) => { cb.checked = false; });
            syncSelection();
        });
    }

    if (toggleRejectBtn && rejectPanel) {
        toggleRejectBtn.addEventListener('click', () => {
            rejectPanel.classList.toggle('hidden');
            if (!rejectPanel.classList.contains('hidden')) {
                const reasonInput = rejectPanel.querySelector('input[name="reason"]');
                if (reasonInput) reasonInput.focus();
            }
        });
    }

    if (cancelRejectBtn && rejectPanel) {
        cancelRejectBtn.addEventListener('click', () => rejectPanel.classList.add('hidden'));
    }

    // Lightbox Preview Modal
    const modal = document.getElementById('image-preview-modal');
    const modalImg = document.getElementById('preview-modal-img');
    const modalTitle = document.getElementById('preview-modal-title');
    const modalMeta = document.getElementById('preview-modal-meta');
    const modalClose = document.getElementById('preview-modal-close');

    function closeModal() {
        if (modal) modal.classList.add('hidden');
        if (modalImg) modalImg.src = '';
    }

    document.querySelectorAll('[data-preview-src]').forEach((btn) => {
        btn.addEventListener('click', () => {
            modalImg.src = btn.dataset.previewSrc || '';
            modalTitle.textContent = btn.dataset.previewTitle || '';
            const isFallback = btn.dataset.previewIsFallback === '1';
            modalMeta.textContent = 'SKU: ' + (btn.dataset.previewSku || '') + (isFallback ? ' • Category fallback preview (no product photo uploaded)' : '');
            modal.classList.remove('hidden');
        });
    });

    if (modalClose) modalClose.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
    });

    syncSelection();
});
</script>
@endpush
