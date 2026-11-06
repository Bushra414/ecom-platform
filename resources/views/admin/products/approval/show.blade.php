@extends('admin.layouts.app')

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $product = $listing->variant?->product;
    $isProvisional = $product?->isProvisional() ?? false;
    $lStatus = $listing->status?->value ?? 'draft';
    $title = app()->getLocale() === 'ar' ? ($product?->name_ar ?? $product?->name_en) : ($product?->name_en ?? $product?->name_ar ?? $listing->seller_sku);
@endphp

@section('title', "Review: {$title} — " . __('admin.product_approval.title'))

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Back Link -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
            <a href="{{ route($lp.'admin.products.approval.index') }}" class="text-[#CBD7E8] hover:text-[#E89725] flex items-center gap-1.5 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
                <span>{{ __('admin.product_approval.title') }}</span>
            </a>
            <span>›</span>
            <span class="text-white font-medium truncate max-w-xs">{{ $title }}</span>
        </div>

        <a href="{{ route($lp.'admin.products.approval.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#132238] hover:bg-[#182a45] border border-[#1e3557] text-xs font-medium text-[#E2EAF4] transition shadow-sm">
            <span>&larr; {{ __('admin.product_approval.back_to_queue') }}</span>
        </a>
    </div>

    <!-- Flash Notification Banner -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-[#102d24] border border-[#1b4d3e] text-[#a7f3d0] text-xs font-semibold flex items-center gap-3 shadow-md">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-[#301618] border border-[#522428] text-[#f87171] text-xs font-semibold space-y-1">
            @foreach($errors->all() as $error)
                <p>&bull; {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Listing Header Card -->
    <div class="bg-[#132238] p-5 sm:p-6 rounded-2xl border border-[#1e3557] shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-center text-[#E89725] font-bold text-lg flex-shrink-0 shadow-inner overflow-hidden">
                @if($listing->media->isNotEmpty() && $listing->media->first()->object_key)
                    <img src="{{ Storage::url($listing->media->first()->object_key) }}" alt="" class="w-full h-full object-cover" onerror="this.remove()">
                @else
                    <svg class="w-7 h-7 text-[#5D7290]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                        <line x1="7" x2="7.01" y1="7" y2="7"></line>
                    </svg>
                @endif
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold text-white">{{ $title }}</h1>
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
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {{ $badgeClasses }}">
                        <span class="w-2 h-2 rounded-full {{ $lStatus === 'active' ? 'bg-[#34d399]' : ($lStatus === 'pending_review' || $lStatus === 'pending' ? 'bg-[#E89725]' : ($lStatus === 'rejected' ? 'bg-[#f87171]' : 'bg-[#8B9EB7]')) }}"></span>
                        {{ $badgeLabel }}
                    </span>
                    @if($isProvisional)
                        <span class="px-2 py-0.5 rounded-lg text-xs bg-[#2b2216] text-[#E89725] font-semibold border border-[#3d2f1c]">
                            {{ __('admin.product_approval.provisional_badge') }}
                        </span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-[#8B9EB7] mt-1.5">
                    <span>Store: <strong class="text-[#E2EAF4] font-normal">{{ $listing->store?->name }}</strong></span>
                    <span>&bull;</span>
                    <span>SKU: <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded text-[11px]">{{ $listing->seller_sku }}</code></span>
                    <span>&bull;</span>
                    <span>Public ID: <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded text-[11px]">{{ $listing->public_id }}</code></span>
                    <span>&bull;</span>
                    <span>Submitted: <strong class="text-[#E2EAF4] font-normal">{{ $listing->created_at?->format('M d, Y · H:i') }}</strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Provisional Notice Banner -->
    @if($isProvisional)
        <div class="p-4 rounded-2xl bg-[#2b2216] border border-[#3d2f1c] text-[#E89725] text-xs flex items-start gap-3 shadow-sm">
            <svg class="w-5 h-5 flex-shrink-0 mt-0.5 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div>
                <strong class="font-semibold block text-[#f5a438] mb-0.5">{{ __('admin.product_approval.provisional_badge') }}</strong>
                <p class="text-[#F6EBD6] leading-relaxed">
                    {{ __('admin.product_approval.provisional_notice') }}
                </p>
            </div>
        </div>
    @endif

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Column 1: Product Specifications & Commercial Terms (8 cols) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Media Gallery Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5 flex items-center justify-between">
                    <span>Product Imagery</span>
                    <span class="text-[10px] text-[#8B9EB7] font-normal">{{ $listing->media->count() }} media items</span>
                </h3>

                @if($listing->media->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($listing->media as $media)
                            <div class="aspect-square rounded-xl bg-[#0a1424] border border-[#1e3557] overflow-hidden relative group">
                                <img src="{{ Storage::url($media->object_key) }}" alt="Listing Media" class="w-full h-full object-cover" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\' fill=\'%235D7290\'><text x=\'50%\' y=\'50%\' text-anchor=\'middle\' dominant-baseline=\'middle\' font-size=\'10\'>Asset Unavailable</text></svg>'">
                                <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-black/70 text-[9px] text-[#CBD7E8]">
                                    #{{ $media->sort_order }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-xs text-[#8B9EB7] border border-dashed border-[#1e3557] rounded-xl bg-[#0a1424]">
                        No supplementary image files were uploaded for this listing. Standard catalog media applies.
                    </div>
                @endif
            </div>

            <!-- Bilingual Content & Descriptions -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                    Catalog Content & Descriptions
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- English Title & Description -->
                    <div class="bg-[#0a1424] p-4 rounded-xl border border-[#1e3557] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-[#E89725] uppercase tracking-wider">English</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Product Name</span>
                            <div class="text-sm font-semibold text-white">{{ $product?->name_en ?? 'N/A' }}</div>
                        </div>
                        <div class="pt-2 border-t border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block mb-1">Description</span>
                            <div class="text-xs text-[#E2EAF4] leading-relaxed whitespace-pre-line">{{ $product?->description_en ?: 'No English description provided.' }}</div>
                        </div>
                    </div>

                    <!-- Arabic Title & Description -->
                    <div class="bg-[#0a1424] p-4 rounded-xl border border-[#1e3557] space-y-2 text-right" dir="rtl">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-[#E89725] uppercase tracking-wider">العربية</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">اسم المنتج</span>
                            <div class="text-sm font-semibold text-white">{{ $product?->name_ar ?? 'غير محدد' }}</div>
                        </div>
                        <div class="pt-2 border-t border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block mb-1">الوصف التفصيلي</span>
                            <div class="text-xs text-[#E2EAF4] leading-relaxed whitespace-pre-line">{{ $product?->description_ar ?: 'لا يوجد وصف عربي متوفر.' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Commercial Terms & Specifications Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Commercial Terms -->
                <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                        Pricing & Commercial Terms
                    </h3>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Selling Price</span>
                            <div class="text-base font-bold text-[#E89725] mt-0.5">
                                {{ number_format((float) $listing->price, 2) }} {{ $listing->currency }}
                            </div>
                        </div>
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Compare-at Price</span>
                            <div class="text-base font-medium text-[#E2EAF4] mt-0.5">
                                {{ $listing->compare_at_price ? number_format((float) $listing->compare_at_price, 2) . ' ' . $listing->currency : '—' }}
                            </div>
                        </div>
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Condition</span>
                            <div class="text-xs font-semibold text-white uppercase mt-0.5">
                                {{ $listing->condition?->value ?? 'New' }}
                            </div>
                        </div>
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Stock Quantity</span>
                            <div class="text-xs font-semibold text-white mt-0.5">
                                {{ $listing->stock_quantity }} units
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product Specifications -->
                <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                        Technical Specifications
                    </h3>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between items-center py-1 border-b border-[#1e3557]">
                            <span class="text-[#8B9EB7]">Brand</span>
                            <span class="font-medium text-white">{{ $product?->brand?->name ?? 'Generic / Unbranded' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-[#1e3557]">
                            <span class="text-[#8B9EB7]">Category</span>
                            <span class="font-medium text-white">{{ app()->getLocale() === 'ar' ? ($product?->primaryCategory?->name_ar ?? '—') : ($product?->primaryCategory?->name_en ?? '—') }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-[#1e3557]">
                            <span class="text-[#8B9EB7]">Model Number</span>
                            <span class="font-medium text-white">{{ $product?->model ?: '—' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-[#1e3557]">
                            <span class="text-[#8B9EB7]">Barcode / GTIN</span>
                            <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded">{{ $listing->variant?->gtin ?: '—' }}</code>
                        </div>
                        <div class="flex justify-between items-center py-1">
                            <span class="text-[#8B9EB7]">Canonical SKU</span>
                            <code class="text-[#CBD7E8] bg-[#0a1424] px-1.5 py-0.5 rounded">{{ $listing->variant?->canonical_sku ?: '—' }}</code>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Warranty Policy (If exists) -->
            @if($listing->warranty)
                <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                        Warranty & After-Sales Terms
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs mb-3">
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Warranty Type</span>
                            <div class="font-semibold text-white capitalize mt-0.5">{{ str_replace('_', ' ', $listing->warranty->warranty_type) }}</div>
                        </div>
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7] uppercase block">Coverage Period</span>
                            <div class="font-semibold text-white mt-0.5">{{ $listing->warranty->months }} Months</div>
                        </div>
                    </div>

                    @if($listing->warranty->terms_en || $listing->warranty->terms_ar)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            @if($listing->warranty->terms_en)
                                <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557]">
                                    <span class="text-[10px] text-[#8B9EB7] uppercase block mb-1">Terms (English)</span>
                                    <p class="text-[#E2EAF4] leading-relaxed">{{ $listing->warranty->terms_en }}</p>
                                </div>
                            @endif
                            @if($listing->warranty->terms_ar)
                                <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] text-right" dir="rtl">
                                    <span class="text-[10px] text-[#8B9EB7] uppercase block mb-1">الشروط (العربية)</span>
                                    <p class="text-[#E2EAF4] leading-relaxed">{{ $listing->warranty->terms_ar }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <!-- Store & Merchant Context -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                    Store & Merchant Profile
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-[10px] text-[#8B9EB7] uppercase block">Store Name</span>
                        <div class="font-semibold text-white mt-0.5">{{ $listing->store?->name }}</div>
                        <div class="text-[11px] text-[#8B9EB7] mt-0.5">Market: {{ $listing->store?->market?->name ?? 'Standard Marketplace' }}</div>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#8B9EB7] uppercase block">Merchant Organization</span>
                        <div class="font-semibold text-white mt-0.5">{{ $listing->merchant?->display_name }}</div>
                        <div class="text-[11px] text-[#8B9EB7] mt-0.5">Legal Name: {{ $listing->merchant?->legal_name ?: 'None specified' }}</div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Column 2: Sticky Moderation Console & Decision Trail (4 cols) -->
        <div class="lg:col-span-4 space-y-6">

            <!-- Decision Action Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm sticky top-6">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5 flex items-center justify-between">
                    <span>{{ __('admin.product_approval.decision_console') }}</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full {{ $badgeClasses }} font-semibold">
                        {{ $badgeLabel }}
                    </span>
                </h3>

                <!-- Rejection Alert (If currently rejected) -->
                @if($lStatus === 'rejected' && $listing->rejection_reason)
                    <div class="p-3 rounded-xl bg-[#301618] border border-[#522428] text-xs text-[#f87171] space-y-1">
                        <span class="font-bold uppercase tracking-wider text-[10px] block">Current Rejection Reason:</span>
                        <p class="italic text-[#fca5a5]">"{{ $listing->rejection_reason }}"</p>
                    </div>
                @endif

                <!-- Decision Form -->
                <form id="decision-form" method="POST" action="{{ route($lp.'admin.products.approval.decide', $listing) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" id="decision-input" value="">

                    <!-- Reviewer Notes / Rejection Reason -->
                    <div>
                        <label for="reason" class="block text-xs font-medium text-[#E2EAF4] mb-1.5 flex items-center justify-between">
                            <span>Reviewer Notes / Rejection Reason</span>
                            <span id="notes-required-badge" class="text-[10px] text-[#f87171] hidden">* Required on reject</span>
                        </label>
                        <textarea id="reason" name="reason" rows="3"
                                  placeholder="Provide optional approval remarks, or specific reasons for rejection to guide the merchant..."
                                  class="w-full bg-[#0a1424] text-xs text-white placeholder-[#5D7290] p-3 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] transition resize-none"></textarea>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-2.5 pt-2">
                        <!-- Approve Button -->
                        <button type="button" onclick="submitDecision('approved')"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] font-bold text-xs transition flex items-center justify-center gap-2 shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>{{ __('admin.product_approval.btn_approve') }}</span>
                        </button>

                        <!-- Reject Button -->
                        <button type="button" onclick="submitDecision('rejected')"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#301618] hover:bg-[#451f22] border border-[#522428] text-[#f87171] hover:text-white font-semibold text-xs transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            <span>{{ __('admin.product_approval.btn_reject') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Decision Audit Trail Timeline Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5 flex items-center justify-between">
                    <span>{{ __('admin.product_approval.audit_trail') }}</span>
                    <span class="text-[10px] text-[#8B9EB7] font-normal">{{ $listing->statusHistory->count() }} logs</span>
                </h3>

                <div class="space-y-4">
                    @forelse($listing->statusHistory as $history)
                        <div class="relative pl-5 border-l-2 border-[#1e3557] space-y-1 text-xs">
                            <div class="absolute -left-[5px] top-1 w-2 h-2 rounded-full {{ $history->to_status === 'active' ? 'bg-[#34d399]' : ($history->to_status === 'rejected' ? 'bg-[#f87171]' : 'bg-[#E89725]') }}"></div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-white capitalize">{{ str_replace('_', ' ', $history->to_status) }}</span>
                                <span class="text-[10px] text-[#8B9EB7]">{{ $history->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="text-[11px] text-[#8B9EB7]">
                                By: <strong class="text-[#E2EAF4] font-normal">{{ $history->actor?->name ?? 'Administrator' }}</strong>
                            </div>
                            @if($history->reason)
                                <p class="text-[11px] text-[#CBD7E8] bg-[#0a1424] p-2 rounded-lg border border-[#1e3557] mt-1 italic">
                                    "{{ $history->reason }}"
                                </p>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-4 text-xs text-[#8B9EB7] italic">
                            No moderation decisions logged yet.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>
</div>

@push('scripts')
<script>
    function submitDecision(decision) {
        const form = document.getElementById('decision-form');
        const decisionInput = document.getElementById('decision-input');
        const reasonInput = document.getElementById('reason');
        const badge = document.getElementById('notes-required-badge');

        decisionInput.value = decision;

        if (decision === 'rejected') {
            if (!reasonInput.value.trim()) {
                badge.classList.remove('hidden');
                reasonInput.focus();
                reasonInput.classList.add('border-[#f87171]', 'ring-1', 'ring-[#f87171]');
                alert('Please enter a rejection reason explaining to the merchant why this listing was not approved.');
                return;
            }
        }

        const confirmMsg = decision === 'approved'
            ? 'Are you sure you want to APPROVE and publish this product listing to the active catalog?'
            : 'Are you sure you want to REJECT this product listing?';

        if (confirm(confirmMsg)) {
            if (window.ShaabyatiLoader) {
                window.ShaabyatiLoader.show();
            }
            form.submit();
        }
    }
</script>
@endpush
@endsection
