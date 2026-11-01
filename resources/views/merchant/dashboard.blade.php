@extends('merchant.layouts.app')

@section('title', ($merchant?->display_name ?? 'Merchant') . ' — Merchant Hub')

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Hero Greeting Banner -->
    <div class="bg-[#181e19] p-6 rounded-2xl border border-[#242d25] shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#202922] border border-[#2d3a30] flex items-center justify-center text-[#C2E88F] font-bold text-xl flex-shrink-0 shadow-inner">
                {{ strtoupper(substr($merchant?->display_name ?? $user->name ?? 'ME', 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold text-white">
                        {{ $merchant?->display_name ?? $user->name ?? 'Merchant Partner' }}
                    </h1>
                    @if($isVerified)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#1b2f21] text-[#C2E88F] border border-[#294a31]">
                            <svg class="w-3.5 h-3.5 text-[#C2E88F]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="m9 12 2 2 4-4"></path>
                            </svg>
                            <span>Verified Business</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#342419] text-[#E5A93C] border border-[#4d3521]">
                            <span>Onboarding Pending</span>
                        </span>
                    @endif
                </div>
                <div class="text-xs text-[#7e9182] mt-1.5 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[#fea619]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <span>{{ $primaryMarket?->name ?? 'Abdel Aziz Street' }} District</span>
                </div>
            </div>
        </div>

        @if(!$isVerified)
            <div>
                <a href="{{ route($lp.'merchant.onboarding') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#fea619] hover:bg-[#e09112] text-[#111512] font-bold text-xs shadow transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <polyline points="9 11 12 14 22 4"></polyline>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span>Complete Onboarding</span>
                </a>
            </div>
        @endif
    </div>

    <!-- 3 Core Metric KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Metric 1: Live Products -->
        <div class="bg-[#181e19] p-5 rounded-2xl border border-[#242d25] shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#7a8c7e]">
                <span>Listed Products</span>
                <div class="w-8 h-8 rounded-lg bg-[#202922] text-[#C2E88F] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                        <line x1="7" x2="7.01" y1="7" y2="7"></line>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-white mt-3">{{ $liveListingsCount }}</div>
            <div class="flex items-center gap-1.5 text-xs text-[#a6b9a8] mt-1.5">
                <span class="text-[#C2E88F] font-semibold">{{ $listings->count() }} total</span>
                @if($pendingListingsCount > 0)
                    <span>&bull;</span>
                    <span class="text-[#E5A93C] font-medium">{{ $pendingListingsCount }} in review</span>
                @endif
            </div>
        </div>

        <!-- Metric 2: Physical Branches -->
        <div class="bg-[#181e19] p-5 rounded-2xl border border-[#242d25] shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#7a8c7e]">
                <span>Physical Stores</span>
                <div class="w-8 h-8 rounded-lg bg-[#202922] text-[#fea619] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-white mt-3">{{ $activeStoresCount }}</div>
            <div class="text-xs text-[#a6b9a8] mt-1.5 truncate">
                {{ $primaryMarket?->name ?? 'Abdel Aziz Street' }} District
            </div>
        </div>

        <!-- Metric 3: Total Stock Units -->
        <div class="bg-[#181e19] p-5 rounded-2xl border border-[#242d25] shadow-sm">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#7a8c7e]">
                <span>Total Available Stock</span>
                <div class="w-8 h-8 rounded-lg bg-[#202922] text-[#7EA8F8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="16.5" y1="9.4" x2="7.5" y2="4.21"></line>
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-extrabold text-white mt-3">{{ number_format($totalStock) }}</div>
            <div class="text-xs text-[#a6b9a8] mt-1.5">
                Units across all branches
            </div>
        </div>
    </div>

    <!-- Physical Stores & Branches Section -->
    <div id="stores" class="bg-[#181e19] rounded-2xl border border-[#242d25] p-5 space-y-4 shadow-sm">
        <div class="flex items-center justify-between border-b border-[#242d25] pb-3">
            <div>
                <h2 class="text-base font-bold text-white">Physical Stores & Branches</h2>
                <p class="text-xs text-[#7e9182]">Your registered locations across shopping districts.</p>
            </div>
            <span class="text-xs text-[#9cb0a0] font-medium">{{ $stores->count() }} locations</span>
        </div>

        <div class="space-y-3">
            @forelse($stores as $store)
                <div class="p-4 rounded-xl bg-[#141915] border border-[#232c25] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-white text-sm">{{ $store->name }}</span>
                            @if($store->market)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#202922] text-[#fea619] border border-[#3d2e1c]">
                                    {{ $store->market->name }}
                                </span>
                            @endif
                        </div>
                        <div class="text-xs text-[#819484]">{{ $store->address_line ?: 'Address registered in Abdel Aziz Street' }}</div>
                        @if($store->phone)
                            <div class="text-[11px] text-[#6e8171]">Phone: {{ $store->phone }}</div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 self-start sm:self-auto">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#1b2f21] text-[#C2E88F] border border-[#294a31]">
                            ✓ Active Branch
                        </span>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-[#7e9182] italic">
                    No physical store registered.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Product Listings Inventory Section -->
    <div id="listings" class="bg-[#181e19] rounded-2xl border border-[#242d25] overflow-hidden shadow-sm">
        <div class="p-5 border-b border-[#242d25] flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-white">Products & Inventory Listings</h2>
                <p class="text-xs text-[#7e9182]">Catalog products submitted by your store.</p>
            </div>
            <span class="text-xs text-[#9cb0a0] font-medium">{{ $listings->count() }} items</span>
        </div>

        @if($listings->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#cad8cd]">
                    <thead class="bg-[#141915] text-[#7a8c7e] text-[11px] uppercase tracking-wider border-b border-[#242d25]">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Product</th>
                            <th class="px-5 py-3 font-semibold">SKU / Condition</th>
                            <th class="px-5 py-3 font-semibold">Price (EGP)</th>
                            <th class="px-5 py-3 font-semibold">Stock</th>
                            <th class="px-5 py-3 font-semibold text-right">Moderation Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#202922]">
                        @foreach($listings as $listing)
                            <tr class="hover:bg-[#1d251f] transition">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-white">
                                        {{ $listing->variant?->product?->name_ar ?? $listing->variant?->product?->name_en ?? 'Product Listing' }}
                                    </div>
                                    <div class="text-[11px] text-[#7e9182] mt-0.5">
                                        {{ $listing->store?->name ?? 'Store Branch' }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-mono text-[#cad8cd] text-[11px]">{{ $listing->seller_sku ?: 'SKU-'.$listing->id }}</div>
                                    <div class="text-[10px] text-[#819484]">{{ ucfirst($listing->condition?->value ?? 'New') }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-[#C2E88F]">
                                    EGP {{ number_format($listing->price, 2) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $listing->stock_quantity > 0 ? 'bg-[#202922] text-[#deeade]' : 'bg-[#351a1a] text-[#f87171]' }}">
                                        {{ $listing->stock_quantity }} in stock
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @php
                                        $statusValue = $listing->status?->value ?? 'draft';
                                        $badgeStyle = match($statusValue) {
                                            'active' => 'bg-[#1b2f21] text-[#C2E88F] border-[#294a31]',
                                            'pending_review' => 'bg-[#342419] text-[#E5A93C] border-[#4d3521]',
                                            'rejected' => 'bg-[#351a1a] text-[#f87171] border-[#542828]',
                                            default => 'bg-[#202922] text-[#869989] border-[#2b382e]',
                                        };
                                        $badgeText = match($statusValue) {
                                            'active' => 'Approved & Live',
                                            'pending_review' => 'Under Review',
                                            'rejected' => 'Changes Required',
                                            default => 'Draft',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $badgeStyle }}">
                                        {{ $badgeText }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-10 text-center space-y-2">
                <div class="text-xs font-semibold text-white">No products listed yet</div>
                <p class="text-xs text-[#7e9182]">You haven't submitted any catalog products for your store.</p>
            </div>
        @endif
    </div>

</div>
@endsection
