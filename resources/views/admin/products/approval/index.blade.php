@extends('admin.layouts.app')

@section('title', __('admin.product_approval.title'))

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

@section('content')
<div class="space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <!-- Breadcrumbs -->
            <div class="flex items-center gap-1.5 text-xs text-[#8B9EB7] mb-1.5 font-normal">
                <span>{{ __('admin.product_approval.breadcrumb_store') }}</span>
                <span>›</span>
                <span class="text-[#CBD7E8]">{{ __('admin.product_approval.breadcrumb_current') }}</span>
            </div>
            <!-- Title -->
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
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-[#132238] p-3 rounded-2xl border border-[#1e3557]">
        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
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
                   onclick="window.ShaabyatiLoader.show('products-table-loader')"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-medium transition whitespace-nowrap flex items-center gap-2 {{ $status === $key ? 'bg-[#182a45] text-[#E89725] border border-[#27446e] shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-[#0a1424] font-semibold {{ $tab['color'] }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Filter Search Bar -->
        <form method="GET" action="{{ route($lp.'admin.products.approval.index') }}" data-loader-id="products-table-loader" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full sm:w-64">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="{{ __('admin.product_approval.search_placeholder') }}"
                       class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] pl-3 pr-8 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] transition">
                @if($search)
                    <a href="{{ route($lp.'admin.products.approval.index', ['status' => $status]) }}" onclick="window.ShaabyatiLoader.show('products-table-loader')" class="absolute right-2.5 top-2 text-[#8B9EB7] hover:text-white text-xs">&times;</a>
                @endif
            </div>
            <button type="submit" class="px-3 py-2 bg-[#182a45] hover:bg-[#203454] text-white rounded-xl border border-[#27446e] text-xs font-medium transition">
                {{ __('admin.common.search') }}
            </button>
        </form>
    </div>

    <!-- Listings Table Card (With In-Place Loader Overlay) -->
    <div class="relative bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-sm min-h-[220px]">
        <!-- In-Place Data Table Loader -->
        <x-shaabyati-loader variant="table" id="products-table-loader" :hidden="true" message="Updating listings..." />

        @if($listings->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#E2EAF4]">
                    <thead class="bg-[#0a1424] text-[#8B9EB7] text-[11px] uppercase tracking-wider border-b border-[#1e3557]">
                        <tr>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.product_approval.col_product') }}</th>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.product_approval.col_store') }}</th>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.product_approval.col_terms') }}</th>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.product_approval.col_submitted') }}</th>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.product_approval.col_status') }}</th>
                            <th class="px-6 py-3.5 font-semibold text-right">{{ __('admin.product_approval.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($listings as $listing)
                            @php
                                $product = $listing->variant?->product;
                                $isProvisional = $product?->isProvisional() ?? false;
                                $lStatus = $listing->status?->value ?? 'draft';
                            @endphp
                            <tr class="hover:bg-[#182a45] transition">
                                <!-- Product & Variant Info -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-center text-[#E89725] font-bold text-xs flex-shrink-0">
                                            @if($listing->media->isNotEmpty() && $listing->media->first()->object_key)
                                                <img src="{{ Storage::url($listing->media->first()->object_key) }}" alt="" class="w-full h-full object-cover rounded-xl" onerror="this.remove()">
                                            @else
                                                <svg class="w-5 h-5 text-[#5D7290]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                    <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                                    <line x1="7" x2="7.01" y1="7" y2="7"></line>
                                                </svg>
                                            @endif
                                        </div>
                                        <div class="leading-tight">
                                            <div class="font-semibold text-white hover:text-[#E89725] transition flex items-center gap-2">
                                                <a href="{{ route($lp.'admin.products.approval.show', $listing) }}">
                                                    {{ app()->getLocale() === 'ar' ? ($product?->name_ar ?? $product?->name_en) : ($product?->name_en ?? $product?->name_ar ?? 'Unnamed Listing') }}
                                                </a>
                                                @if($isProvisional)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-[#2b2216] text-[#E89725] font-semibold border border-[#3d2f1c]">
                                                        {{ __('admin.product_approval.provisional_badge') }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-[#8B9EB7] mt-0.5 flex items-center gap-2">
                                                <span>SKU: <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded text-[10px]">{{ $listing->seller_sku }}</code></span>
                                                @if($product?->brand)
                                                    <span>&bull;</span>
                                                    <span>{{ $product->brand->name }}</span>
                                                @endif
                                                @if($product?->primaryCategory)
                                                    <span>&bull;</span>
                                                    <span>{{ app()->getLocale() === 'ar' ? $product->primaryCategory->name_ar : $product->primaryCategory->name_en }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Store & Market -->
                                <td class="px-6 py-4">
                                    <div class="font-medium text-[#E2EAF4]">
                                        {{ $listing->store?->name ?? 'Store N/A' }}
                                    </div>
                                    <div class="text-[11px] text-[#8B9EB7] mt-0.5">
                                        {{ $listing->store?->market?->name ?? ($listing->merchant?->display_name ?? 'Marketplace') }}
                                    </div>
                                </td>

                                <!-- Commercial Terms -->
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-white">
                                        {{ number_format((float) $listing->price, 2) }} {{ $listing->currency }}
                                        @if($listing->compare_at_price && $listing->compare_at_price > $listing->price)
                                            <span class="text-[10px] text-[#5D7290] line-through ml-1">
                                                {{ number_format((float) $listing->compare_at_price, 2) }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#8B9EB7] mt-0.5 flex items-center gap-2">
                                        <span class="px-1.5 py-0.2 rounded text-[10px] bg-[#0a1424] text-[#CBD7E8] border border-[#1e3557] uppercase">
                                            {{ $listing->condition?->value ?? 'New' }}
                                        </span>
                                        <span>Stock: <strong class="text-white font-normal">{{ $listing->stock_quantity }}</strong></span>
                                    </div>
                                </td>

                                <!-- Submitted Date -->
                                <td class="px-6 py-4">
                                    <div class="text-[#E2EAF4]">{{ $listing->created_at?->format('M d, Y') ?? 'N/A' }}</div>
                                    <div class="text-[10px] text-[#8B9EB7]">{{ $listing->created_at?->diffForHumans() }}</div>
                                </td>

                                <!-- Status Badge -->
                                <td class="px-6 py-4">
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
                                        <span class="w-1.5 h-1.5 rounded-full {{ $lStatus === 'active' ? 'bg-[#34d399]' : ($lStatus === 'pending_review' || $lStatus === 'pending' ? 'bg-[#E89725]' : ($lStatus === 'rejected' ? 'bg-[#f87171]' : 'bg-[#8B9EB7]')) }}"></span>
                                        {{ $badgeLabel }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-6 py-4 text-right">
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

            <!-- Pagination -->
            @if($listings->hasPages())
                <div class="px-6 py-4 border-t border-[#1e3557] flex items-center justify-between text-xs text-[#8B9EB7]">
                    <div>
                        Showing {{ $listings->firstItem() }} to {{ $listings->lastItem() }} of {{ $listings->total() }} results
                    </div>
                    <div>
                        {{ $listings->links() }}
                    </div>
                </div>
            @endif
        @else
            <!-- Empty State -->
            <div class="p-12 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-[#0a1424] border border-[#1e3557] text-[#5D7290] flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24">
                        <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                        <line x1="7" x2="7.01" y1="7" y2="7"></line>
                    </svg>
                </div>
                <div class="text-sm font-semibold text-white">{{ __('admin.product_approval.empty_title') }}</div>
                <p class="text-xs text-[#8B9EB7] max-w-sm mx-auto">
                    {{ __('admin.product_approval.empty_message') }}
                </p>
                @if($status !== 'pending' || $search)
                    <div class="pt-2">
                        <a href="{{ route($lp.'admin.products.approval.index') }}" onclick="window.ShaabyatiLoader.show('products-table-loader')" class="text-xs text-[#E89725] hover:underline font-semibold">
                            Reset filters & view pending queue
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
