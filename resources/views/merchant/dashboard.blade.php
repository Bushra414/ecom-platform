@extends('merchant.layouts.app')

@section('title', ($merchant?->display_name ?? 'Merchant') . ' — Merchant Hub')

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $currency = app()->getLocale() === 'ar' ? 'ج.م' : 'EGP';
@endphp

@section('content')
<div class="space-y-5">
    <!-- 1. Header Row: Business Context, Verification Status & Primary Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-1">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-[#E89725] font-mono font-semibold text-lg shrink-0">
                {{ strtoupper(substr($merchant?->display_name ?? $user->name ?? 'ME', 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-white">
                        {{ $merchant?->display_name ?? $user->name ?? 'Merchant Partner' }}
                    </h1>
                    @if($isVerified)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-mono text-[#34D399] bg-[#102d24] border border-[#1b4d3e]">
                            <svg class="w-3.5 h-3.5 text-[#34D399]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="m9 12 2 2 4-4"></path>
                            </svg>
                            <span>Verified Business</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-mono text-[#E89725] bg-[#2b2216] border border-[#3d2f1c]">
                            <span>KYC Pending Review</span>
                        </span>
                    @endif
                </div>
                <div class="text-xs text-[#8B9EB7] mt-1 flex items-center gap-2">
                    <span class="text-white">{{ $primaryMarket?->name ?? 'Abdel Aziz Street' }} Commercial District</span>
                    <span class="text-[#5D7290]">·</span>
                    <span class="font-mono text-[#5D7290]">{{ $stores->count() }} active branch{{ $stores->count() === 1 ? '' : 'es' }}</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-2.5 self-start md:self-auto flex-wrap">
            @if(!$isVerified)
                <a href="{{ route($lp.'merchant.onboarding') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#182a45] hover:bg-[#1e3557] text-[#E89725] font-medium text-xs border border-[#1e3557] transition-colors">
                    <span>Submit Verification Docs →</span>
                </a>
            @endif

            <a href="{{ route($lp.'merchant.inventory.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#132238] hover:bg-[#182a45] border border-[#1e3557] text-xs font-medium text-[#8B9EB7] hover:text-white transition-colors">
                <svg class="w-4 h-4 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                </svg>
                <span>Stock Balance</span>
            </a>

            <a href="{{ route($lp.'merchant.products.create') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#E89725] hover:bg-[#d77a0a] text-xs font-semibold text-[#0E1B2E] transition-colors shadow-sm">
                <svg class="w-4 h-4 text-[#0E1B2E]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Add Product Offer</span>
            </a>
        </div>
    </div>

    <!-- 2. Core Operational Metrics (3 focused cards, no decorative icon boxes) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Metric 1: Live Catalog Listings -->
        <div class="bg-[#132238] p-5 rounded-xl border border-[#1e3557]">
            <div class="text-xs font-medium text-[#8B9EB7]">Published Listings</div>
            <div class="text-2xl font-semibold font-mono text-white tracking-tight tabular-nums mt-1.5">
                {{ $liveListingsCount }}
            </div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mt-2 font-mono">
                <span class="text-[#E89725]">{{ $listings->count() }} total offers</span>
                @if($pendingListingsCount > 0)
                    <span class="text-[#5D7290]">·</span>
                    <span class="text-[#8B9EB7]">{{ $pendingListingsCount }} under moderation</span>
                @endif
            </div>
        </div>

        <!-- Metric 2: Commercial Street Branches -->
        <div class="bg-[#132238] p-5 rounded-xl border border-[#1e3557]">
            <div class="text-xs font-medium text-[#8B9EB7]">Physical Store Branches</div>
            <div class="text-2xl font-semibold font-mono text-white tracking-tight tabular-nums mt-1.5">
                {{ $activeStoresCount }}
            </div>
            <div class="text-xs text-[#8B9EB7] mt-2">
                {{ $primaryMarket?->name ?? 'Abdel Aziz Street' }} hub
            </div>
        </div>

        <!-- Metric 3: Total Available Inventory -->
        <div class="bg-[#132238] p-5 rounded-xl border border-[#1e3557]">
            <div class="text-xs font-medium text-[#8B9EB7]">On-Hand Branch Stock</div>
            <div class="text-2xl font-semibold font-mono text-white tracking-tight tabular-nums mt-1.5">
                {{ number_format($totalStock) }} <span class="text-xs font-normal text-[#8B9EB7]">units</span>
            </div>
            <div class="text-xs text-[#34d399] mt-2 font-mono">
                Ready for immediate pickup or delivery
            </div>
        </div>
    </div>

    <!-- 3. Physical Stores & Street Branches Section -->
    <div id="stores" class="bg-[#132238] rounded-xl border border-[#1e3557] p-5 space-y-4">
        <div class="flex items-center justify-between border-b border-[#1e3557] pb-3">
            <div>
                <h2 class="text-sm font-semibold text-white">Physical Store Branches</h2>
                <p class="text-xs text-[#8B9EB7] mt-0.5">Commercial street shops fulfilling walk-in pickups and Cairo dispatch.</p>
            </div>
            <a href="{{ route($lp.'merchant.stores.index') }}" class="text-xs text-[#E89725] hover:underline font-medium">
                Manage stores →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse($stores as $store)
                <div class="p-4 rounded-lg bg-[#0a1424] border border-[#1e3557] flex flex-col justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-white text-sm">{{ $store->name }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34D399] bg-[#102d24] border border-[#1b4d3e]">
                                Active
                            </span>
                        </div>
                        <div class="text-xs text-[#8B9EB7] flex items-center gap-1.5">
                            <span class="text-[#E89725]">{{ $store->market?->name ?? 'Abdel Aziz Street' }}</span>
                            <span class="text-[#5D7290]">·</span>
                            <span>{{ $store->address_line ?: 'Attaba, Downtown Cairo' }}</span>
                        </div>
                        @if($store->phone)
                            <div class="text-[11px] font-mono text-[#5D7290] mt-1">Tel: {{ $store->phone }}</div>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-[#1e3557] text-xs">
                        <span class="text-[#8B9EB7] text-[11px]">Walk-in pickup enabled</span>
                        <a href="{{ route($lp.'merchant.stores.index') }}" class="text-[#8B9EB7] hover:text-white transition-colors">
                            Branch settings
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-[#8B9EB7] col-span-2">
                    No physical store registered. <a href="{{ route($lp.'merchant.stores.index') }}" class="text-[#E89725] hover:underline font-medium">Add your shop location</a>.
                </div>
            @endforelse
        </div>
    </div>

    <!-- 4. Product Offers & Inventory Table -->
    <div id="listings" class="bg-[#132238] rounded-xl border border-[#1e3557] overflow-hidden relative min-h-[200px]">
        <x-shaabyati-loader variant="table" id="merchant-listings-loader" :hidden="true" />

        <div class="p-5 border-b border-[#1e3557] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-white">Products & Inventory Listings</h2>
                <p class="text-xs text-[#8B9EB7] mt-0.5">Competitive price points and available branch inventory.</p>
            </div>
            <a href="{{ route($lp.'merchant.products.index') }}" class="text-xs text-[#E89725] hover:underline font-medium">
                View all offers →
            </a>
        </div>

        @if($listings->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#E2EAF4]">
                    <thead class="bg-[#0a1424] text-[#8B9EB7] text-[11px] uppercase tracking-wider border-b border-[#1e3557]">
                        <tr>
                            <th class="px-5 py-3 font-medium">Canonical Product</th>
                            <th class="px-5 py-3 font-medium">SKU / Condition</th>
                            <th class="px-5 py-3 font-medium text-right">Offered Price</th>
                            <th class="px-5 py-3 font-medium text-right">Stock</th>
                            <th class="px-5 py-3 font-medium text-right">Moderation Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($listings as $listing)
                            <tr class="hover:bg-[#182a45]/50 transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-white">
                                        {{ $listing->variant?->product?->name_ar ?? $listing->variant?->product?->name_en ?? 'Product Offer' }}
                                    </div>
                                    <div class="text-[11px] text-[#5D7290] mt-0.5">
                                        {{ $listing->store?->name ?? 'Abdel Aziz Branch' }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-mono text-[#8B9EB7] text-[11px]">{{ $listing->seller_sku ?: 'SKU-'.$listing->id }}</div>
                                    <div class="text-[10px] text-[#5D7290]">{{ ucfirst($listing->condition?->value ?? 'New') }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-medium text-white">
                                    {{ number_format($listing->price, 2) }} <span class="text-xs font-normal text-[#8B9EB7]">{{ $currency }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums">
                                    <span class="px-2 py-0.5 rounded text-[11px] {{ $listing->stock_quantity > 0 ? 'text-[#E2EAF4] bg-[#0a1424] border border-[#1e3557]' : 'text-[#f87171] bg-[#301618] border border-[#522428]' }}">
                                        {{ $listing->stock_quantity }} units
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @php
                                        $statusValue = $listing->status?->value ?? 'draft';
                                        $badgeStyle = match($statusValue) {
                                            'active' => 'bg-[#102d24] text-[#34D399] border-[#1b4d3e]',
                                            'pending_review' => 'bg-[#2b2216] text-[#E89725] border-[#3d2f1c]',
                                            'rejected' => 'bg-[#301618] text-[#f87171] border-[#522428]',
                                            default => 'bg-[#0a1424] text-[#8B9EB7] border-[#1e3557]',
                                        };
                                        $badgeText = match($statusValue) {
                                            'active' => 'Live on Storefront',
                                            'pending_review' => 'Under Review',
                                            'rejected' => 'Correction Required',
                                            default => 'Draft',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono border {{ $badgeStyle }}">
                                        {{ $badgeText }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center space-y-2">
                <div class="text-xs font-medium text-white">No product offers active</div>
                <p class="text-xs text-[#8B9EB7]">Search canonical catalog products to publish your branch stock and pricing.</p>
                <div class="pt-2">
                    <a href="{{ route($lp.'merchant.products.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#E89725] text-xs font-semibold text-[#0E1B2E]">
                        Add First Offer
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
