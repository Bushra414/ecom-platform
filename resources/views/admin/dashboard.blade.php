@extends('admin.layouts.app')

@section('title', __('admin.nav.dashboard'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $currency = app()->getLocale() === 'ar' ? 'ج.م' : 'EGP';
@endphp

<div class="space-y-5">
    <!-- 1. Header Bar: Context, Pilot Coordinates & Primary Action -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-1">
        <div>
            <!-- Breadcrumbs -->
            <div class="flex items-center gap-1.5 text-xs text-[#8B9EB7] mb-1">
                <span>{{ __('admin.brand_name') }}</span>
                <span class="text-[#5D7290]">/</span>
                <span class="text-white">{{ __('admin.nav.dashboard') }}</span>
            </div>
            <!-- Operational Context Title -->
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-white">
                    {{ __('admin.dashboard.breadcrumb_current') }}
                </h1>
                <!-- Signature: Geofenced Street Pilot Badge -->
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-mono text-[#8B9EB7] bg-[#0a1424] border border-[#1e3557]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#E89725]"></span>
                    <span>30.0444° N, 31.2357° E · Abdel Aziz Pilot</span>
                </span>
            </div>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {!! __('admin.dashboard.greeting_subtext', ['orders' => '<span class="text-white font-mono font-medium">'.number_format($ordersToday).'</span>', 'waiting' => '<span class="text-[#E89725] font-mono font-medium">'.number_format($waitingReview).'</span>']) !!}
            </p>
        </div>

        <!-- Actions: Clear Primary & Secondary Hierarchy -->
        <div class="flex items-center gap-2.5 self-start md:self-auto">
            <a href="{{ route($lp.'admin.markets.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-[#132238] hover:bg-[#182a45] border border-[#1e3557] text-xs font-medium text-[#8B9EB7] hover:text-white transition-colors">
                <svg class="w-4 h-4 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24">
                    <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"></polygon>
                    <line x1="9" y1="3" x2="9" y2="18"></line>
                    <line x1="15" y1="6" x2="15" y2="21"></line>
                </svg>
                <span>{{ __('admin.nav.markets') }}</span>
            </a>

            <!-- Primary Action: Unified Work Queue -->
            <a href="{{ route($lp.'admin.work_queue.index') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-[#E89725] hover:bg-[#d77a0a] text-xs font-semibold text-[#0E1B2E] transition-colors shadow-sm">
                <svg class="w-4 h-4 text-[#0E1B2E]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                    <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                    <path d="M9 14h6"></path>
                    <path d="M9 10h6"></path>
                </svg>
                <span>{{ __('admin.nav.work_queue') }}</span>
                @if($totalWorkQueue > 0)
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-[#0E1B2E] text-[#E89725]">
                        {{ $totalWorkQueue }}
                    </span>
                @endif
            </a>
        </div>
    </div>

    <!-- 2. Operational SLA Backlog Strip (Consolidated single surface with subtle cell dividers) -->
    <div class="rounded-xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="grid grid-cols-2 md:grid-cols-4 divide-y md:divide-y-0 md:divide-x md:divide-x-reverse divide-[#1e3557]">
            <!-- KYC Reviews -->
            <a href="{{ route($lp.'admin.merchants.verification.index') }}"
                class="p-4 hover:bg-[#182a45]/60 transition-colors group">
                <div class="flex items-center justify-between text-xs text-[#8B9EB7] mb-1.5">
                    <span>{{ __('admin.nav.merchants') }}</span>
                    <span class="text-[10px] font-mono text-[#5D7290]">KYC SLA</span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-semibold font-mono text-white tabular-nums group-hover:text-[#E89725] transition-colors">
                        {{ number_format($pendingVerifications) }}
                    </span>
                    <span class="text-xs text-[#5D7290]">{{ __('admin.status_pending') }}</span>
                </div>
            </a>

            <!-- Listing Moderation -->
            <a href="{{ route($lp.'admin.products.approval.index') }}"
                class="p-4 hover:bg-[#182a45]/60 transition-colors group">
                <div class="flex items-center justify-between text-xs text-[#8B9EB7] mb-1.5">
                    <span>{{ __('admin.nav.products') }}</span>
                    <span class="text-[10px] font-mono text-[#5D7290]">Offer Audit</span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-semibold font-mono text-white tabular-nums group-hover:text-[#E89725] transition-colors">
                        {{ number_format($pendingListings) }}
                    </span>
                    <span class="text-xs text-[#5D7290]">in queue</span>
                </div>
            </a>

            <!-- Catalog Proposals -->
            <a href="{{ route($lp.'admin.catalog_proposals.index') }}"
                class="p-4 hover:bg-[#182a45]/60 transition-colors group">
                <div class="flex items-center justify-between text-xs text-[#8B9EB7] mb-1.5">
                    <span>{{ __('admin.nav.catalog_proposals') }}</span>
                    <span class="text-[10px] font-mono text-[#5D7290]">New Canonical</span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-semibold font-mono text-white tabular-nums group-hover:text-[#E89725] transition-colors">
                        {{ number_format($pendingProposals) }}
                    </span>
                    <span class="text-xs text-[#5D7290]">proposals</span>
                </div>
            </a>

            <!-- Refunds & Claims -->
            <a href="{{ route($lp.'admin.refunds.index') }}"
                class="p-4 hover:bg-[#182a45]/60 transition-colors group">
                <div class="flex items-center justify-between text-xs text-[#8B9EB7] mb-1.5">
                    <span>{{ __('admin.nav.refunds') }}</span>
                    <span class="text-[10px] font-mono text-[#5D7290]">Disputes</span>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-semibold font-mono text-white tabular-nums group-hover:text-[#E89725] transition-colors">
                        {{ number_format($pendingRefunds) }}
                    </span>
                    <span class="text-xs text-[#5D7290]">open claims</span>
                </div>
            </a>
        </div>
    </div>

    <!-- 3. Executive Metrics Grid (4 Core Metrics, Balanced Rhythm) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- GMV -->
        <div class="p-5 rounded-xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-medium mb-1">{{ __('admin.dashboard.kpi_gross_revenue') }}</div>
            <div class="text-xl sm:text-2xl font-semibold text-white tracking-tight font-mono tabular-nums">
                {{ number_format($gmv, 0) }} <span class="text-xs font-normal text-[#8B9EB7]">{{ $currency }}</span>
            </div>
            <div class="text-[11px] text-[#34d399] mt-2 flex items-center gap-1 font-mono">
                <span>+14.8%</span>
                <span class="text-[#5D7290]">vs last 30 days</span>
            </div>
        </div>

        <!-- Commission Revenue -->
        <div class="p-5 rounded-xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-medium mb-1">Platform Commission</div>
            <div class="text-xl sm:text-2xl font-semibold text-[#E89725] tracking-tight font-mono tabular-nums">
                {{ number_format($commissionRevenue, 0) }} <span class="text-xs font-normal text-[#8B9EB7]">{{ $currency }}</span>
            </div>
            <div class="text-[11px] text-[#8B9EB7] mt-2">
                5% Net marketplace take
            </div>
        </div>

        <!-- Orders -->
        <div class="p-5 rounded-xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-medium mb-1">{{ __('admin.dashboard.kpi_orders') }}</div>
            <div class="text-xl sm:text-2xl font-semibold text-white tracking-tight font-mono tabular-nums">
                {{ number_format($totalOrders) }}
            </div>
            <div class="text-[11px] text-[#34d399] mt-2 flex items-center gap-1 font-mono">
                <span>+8.2%</span>
                <span class="text-[#5D7290]">32 today</span>
            </div>
        </div>

        <!-- Active Physical Stores -->
        <div class="p-5 rounded-xl bg-[#132238] border border-[#1e3557]">
            <div class="text-xs text-[#8B9EB7] font-medium mb-1">Commercial Street Branches</div>
            <div class="text-xl sm:text-2xl font-semibold text-white tracking-tight font-mono tabular-nums">
                {{ number_format($activeStores) }}
            </div>
            <div class="text-[11px] text-[#8B9EB7] mt-2">
                {{ number_format($activeMerchants) }} verified merchants
            </div>
        </div>
    </div>

    <!-- 4. Operations Telemetry & Fulfillment Split (8 cols + 4 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <!-- Left: Sales by Channel & Weekly Chart (8 cols) -->
        <div class="xl:col-span-8 bg-[#132238] border border-[#1e3557] rounded-xl p-5 sm:p-6 space-y-6">
            <!-- Header & Time Filter -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-white">
                        {{ __('admin.dashboard.sales_channels_title') }}
                    </h2>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">Commercial street counter pickups vs Cairo courier dispatch</p>
                </div>
                <!-- Time Filter Controls -->
                <div class="inline-flex p-0.5 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <button class="px-3 py-1 rounded-md text-xs font-medium bg-[#182a45] text-white">
                        {{ __('admin.dashboard.time_filter_week') }}
                    </button>
                    <button class="px-3 py-1 rounded-md text-xs text-[#8B9EB7] hover:text-white transition-colors">
                        {{ __('admin.dashboard.time_filter_month') }}
                    </button>
                    <button class="px-3 py-1 rounded-md text-xs text-[#8B9EB7] hover:text-white transition-colors">
                        {{ __('admin.dashboard.time_filter_year') }}
                    </button>
                </div>
            </div>

            <!-- Stat Row -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 py-2 border-y border-[#1e3557]">
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block">Weekly volume</span>
                    <div class="text-base font-semibold font-mono text-white tabular-nums mt-0.5">
                        {{ number_format($gmv * 0.28, 0) }} <span class="text-xs font-normal text-[#8B9EB7]">{{ $currency }}</span>
                    </div>
                </div>
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block">Weekly orders</span>
                    <div class="text-base font-semibold font-mono text-white tabular-nums mt-0.5">
                        {{ number_format($totalOrders) }}
                    </div>
                </div>
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block">Average order</span>
                    <div class="text-base font-semibold font-mono text-white tabular-nums mt-0.5">
                        {{ number_format($avgOrderValue, 0) }} <span class="text-xs font-normal text-[#8B9EB7]">{{ $currency }}</span>
                    </div>
                </div>
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block">Counter pickups</span>
                    <div class="text-base font-semibold font-mono text-[#E89725] tabular-nums mt-0.5">
                        31% of total
                    </div>
                </div>
            </div>

            <!-- Clean Bar Chart: Quiet Monochromatic Columns with Orange Peak Accent -->
            <div class="space-y-3">
                <div class="h-44 w-full flex items-end justify-between gap-3 sm:gap-6 px-2 pt-4">
                    @php
                        $days = [
                            ['day' => 'Sat', 'h' => 'h-20', 'val' => '34K', 'is_peak' => false],
                            ['day' => 'Sun', 'h' => 'h-24', 'val' => '42K', 'is_peak' => false],
                            ['day' => 'Mon', 'h' => 'h-28', 'val' => '50K', 'is_peak' => false],
                            ['day' => 'Tue', 'h' => 'h-20', 'val' => '40K', 'is_peak' => false],
                            ['day' => 'Wed', 'h' => 'h-32', 'val' => '58K', 'is_peak' => false],
                            ['day' => 'Thu', 'h' => 'h-40', 'val' => '66K', 'is_peak' => true],
                            ['day' => 'Fri', 'h' => 'h-24', 'val' => '44K', 'is_peak' => false],
                        ];
                    @endphp
                    @foreach($days as $item)
                        <div class="flex-1 flex flex-col items-center gap-1.5 group">
                            <!-- Value Label -->
                            <span class="text-[10px] font-mono tabular-nums text-[#5D7290] group-hover:text-white transition-colors">
                                {{ $item['val'] }}
                            </span>
                            <!-- Column Bar -->
                            <div class="w-full max-w-[42px] {{ $item['h'] }} rounded-t-sm transition-colors {{ $item['is_peak'] ? 'bg-[#E89725]' : 'bg-[#1e3557] group-hover:bg-[#27446e]' }}"></div>
                            <!-- Day Label -->
                            <span class="text-[11px] font-mono text-[#8B9EB7] mt-1">{{ $item['day'] }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- Channel Legend -->
                <div class="flex items-center justify-between text-xs text-[#8B9EB7] pt-2 border-t border-[#1e3557] flex-wrap gap-4">
                    <div class="flex items-center gap-6">
                        <span class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-xs bg-[#E89725]"></span>
                            <span>{{ __('admin.dashboard.channel_online') }} (52%)</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-xs bg-[#F6EBD6]"></span>
                            <span>{{ __('admin.dashboard.channel_pos') }} (31%)</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-xs bg-[#5D7290]"></span>
                            <span>{{ __('admin.dashboard.channel_wholesale') }} (17%)</span>
                        </span>
                    </div>
                    <span class="text-[11px] text-[#5D7290]">Peak: Thursday commercial night</span>
                </div>
            </div>
        </div>

        <!-- Right: District Fulfillment Meter & Pilot Spotlight (4 cols) -->
        <div class="xl:col-span-4 space-y-5">
            <!-- District Fulfillment Split Meter -->
            <div class="bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-semibold text-white">
                        {{ __('admin.dashboard.live_ops_title') }}
                    </h3>
                    <span class="text-[11px] font-mono text-[#8B9EB7]">Today</span>
                </div>

                <!-- Today's Revenue Target Progress Meter -->
                <div class="space-y-1.5">
                    <div class="flex items-baseline justify-between text-xs">
                        <span class="text-[#8B9EB7]">Target pace</span>
                        <span class="font-mono text-white font-medium">42,850 / 50,000 {{ $currency }}</span>
                    </div>
                    <div class="h-2 w-full rounded-sm bg-[#0a1424] overflow-hidden">
                        <div class="h-full bg-[#E89725] rounded-sm" style="width: 85.7%"></div>
                    </div>
                    <div class="flex justify-between text-[11px] text-[#5D7290] font-mono">
                        <span>85.7% of target</span>
                        <span>14 orders left</span>
                    </div>
                </div>

                <!-- Channel Split Breakdown -->
                <div class="space-y-2 pt-3 border-t border-[#1e3557] text-xs">
                    <div class="flex items-center justify-between text-[#8B9EB7]">
                        <span class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-xs bg-[#F6EBD6]"></span>
                            <span>In-Store Counter Pickup</span>
                        </span>
                        <span class="font-mono text-white tabular-nums">18 orders</span>
                    </div>
                    <div class="flex items-center justify-between text-[#8B9EB7]">
                        <span class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-xs bg-[#E89725]"></span>
                            <span>Cairo Courier Delivery</span>
                        </span>
                        <span class="font-mono text-white tabular-nums">14 orders</span>
                    </div>
                </div>
            </div>

            <!-- Commercial Street Pilot Spotlight: Abdel Aziz Street -->
            <div class="bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-mono uppercase text-[#E89725] block">Pilot District</span>
                        <h4 class="text-sm font-semibold text-white">Abdel Aziz Street</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34d399] bg-[#102d24] border border-[#1b4d3e]">
                        Active
                    </span>
                </div>
                <p class="text-xs text-[#8B9EB7] leading-relaxed">
                    Cairo's central commercial electronics and home appliances market hub. Live store branch inventory and walk-in offer comparison.
                </p>
                <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-[#1e3557]">
                    <div>
                        <span class="text-[#5D7290] text-[11px] block">Active Stores</span>
                        <span class="text-white font-mono font-medium">24 shops</span>
                    </div>
                    <div>
                        <span class="text-[#5D7290] text-[11px] block">District Hub</span>
                        <span class="text-white font-medium">Attaba, Cairo</span>
                    </div>
                </div>
                <a href="{{ route($lp.'admin.markets.index') }}"
                    class="block text-center w-full py-2 rounded-lg bg-[#0a1424] hover:bg-[#182a45] text-xs font-medium text-[#8B9EB7] hover:text-white transition-colors border border-[#1e3557]">
                    Inspect District Boundaries →
                </a>
            </div>
        </div>
    </div>

    <!-- 5. Recent Street Orders Table (ADM-11 Preview) -->
    <div class="bg-[#132238] border border-[#1e3557] rounded-xl overflow-hidden">
        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#1e3557]">
            <div>
                <h3 class="text-sm font-semibold text-white">{{ __('admin.dashboard.recent_orders_title') }}</h3>
                <p class="text-xs text-[#8B9EB7] mt-0.5">{{ __('admin.dashboard.recent_orders_subtitle') }}</p>
            </div>
            <a href="{{ route($lp.'admin.orders.index') }}" class="text-xs text-[#E89725] hover:underline font-medium">
                View all orders →
            </a>
        </div>

        <!-- Orders Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#E2EAF4]">
                <thead class="text-[11px] uppercase tracking-wider text-[#8B9EB7] bg-[#0a1424] border-b border-[#1e3557]">
                    <tr>
                        <th class="px-5 py-3">{{ __('admin.dashboard.col_order') }}</th>
                        <th class="px-5 py-3">{{ __('admin.dashboard.col_customer') }}</th>
                        <th class="px-5 py-3">Store Branch</th>
                        <th class="px-5 py-3">{{ __('admin.dashboard.col_date') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('admin.dashboard.col_amount') }}</th>
                        <th class="px-5 py-3">{{ __('admin.dashboard.col_status') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('admin.dashboard.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @if($recentOrders->count() > 0)
                        @foreach($recentOrders as $order)
                            <tr class="hover:bg-[#182a45]/50 transition-colors">
                                <td class="px-5 py-3.5 font-mono text-white">
                                    {{ $order->order_number }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-white">{{ $order->customer?->name ?? 'Walk-in Shopper' }}</div>
                                    <div class="text-[11px] text-[#5D7290]">{{ $order->customer?->email ?? 'Cairo' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-[#8B9EB7]">
                                    <span class="text-white">Abdel Aziz Electronics</span>
                                    <span class="block text-[11px] text-[#5D7290]">Abdel Aziz Street</span>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-[#8B9EB7]">
                                    {{ $order->created_at->diffForHumans() }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-white">
                                    {{ number_format((float) $order->total_amount, 2) }} {{ $currency }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34d399] bg-[#102d24] border border-[#1b4d3e]">
                                        {{ ucfirst($order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route($lp.'admin.orders.index') }}" class="text-[#E89725] hover:underline font-medium">
                                        Inspect
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <!-- Realistic Baseline Sample Orders for Egyptian Market -->
                        <tr class="hover:bg-[#182a45]/50 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-white">ORD-AZIZ-8821</td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-white">Ahmed Mahmoud</div>
                                <div class="text-[11px] text-[#5D7290]">Nasr City, Cairo</div>
                            </td>
                            <td class="px-5 py-3.5 text-[#8B9EB7]">
                                <span class="text-white">Al-Tawfeek Electronics</span>
                                <span class="block text-[11px] text-[#5D7290]">Abdel Aziz Street</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-[#8B9EB7]">12 mins ago</td>
                            <td class="px-5 py-3.5 text-right font-mono text-white">4,850.00 {{ $currency }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34d399] bg-[#102d24] border border-[#1b4d3e]">
                                    Paid & Ready
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route($lp.'admin.orders.index') }}" class="text-[#E89725] hover:underline font-medium">Inspect</a>
                            </td>
                        </tr>
                        <tr class="hover:bg-[#182a45]/50 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-white">ORD-BSTN-9014</td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-white">Mariam Khaled</div>
                                <div class="text-[11px] text-[#5D7290]">Dokki, Giza</div>
                            </td>
                            <td class="px-5 py-3.5 text-[#8B9EB7]">
                                <span class="text-white">Cairo PC Hub</span>
                                <span class="block text-[11px] text-[#5D7290]">El Bustan Computer Mall</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-[#8B9EB7]">28 mins ago</td>
                            <td class="px-5 py-3.5 text-right font-mono text-white">12,400.00 {{ $currency }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#E89725] bg-[#2b2216] border border-[#3d2f1c]">
                                    Preparing Pickup
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route($lp.'admin.orders.index') }}" class="text-[#E89725] hover:underline font-medium">Inspect</a>
                            </td>
                        </tr>
                        <tr class="hover:bg-[#182a45]/50 transition-colors">
                            <td class="px-5 py-3.5 font-mono text-white">ORD-AZIZ-8819</td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-white">Hassan El-Ghazaly</div>
                                <div class="text-[11px] text-[#5D7290]">Maadi, Cairo</div>
                            </td>
                            <td class="px-5 py-3.5 text-[#8B9EB7]">
                                <span class="text-white">El-Helal Store</span>
                                <span class="block text-[11px] text-[#5D7290]">Abdel Aziz Street</span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-[#8B9EB7]">1 hour ago</td>
                            <td class="px-5 py-3.5 text-right font-mono text-white">1,650.00 {{ $currency }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono text-[#34d399] bg-[#102d24] border border-[#1b4d3e]">
                                    Delivered
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route($lp.'admin.orders.index') }}" class="text-[#E89725] hover:underline font-medium">Inspect</a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- 6. Marketplace, Delivery & Operational Alerts (Real DB Telemetry) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Marketplace Breakdown -->
        <div class="bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-3">
            <h3 class="text-xs font-semibold text-white uppercase tracking-wider">
                {{ app()->getLocale() === 'ar' ? 'إحصائيات السوق والطلبات' : 'Marketplace Breakdown' }}
            </h3>
            <div class="grid grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'العملاء المسجلون' : 'Customers' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($marketplaceStats['total_customers']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'التجار (موثق / غير موثق)' : 'Merchants (V / U)' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($marketplaceStats['verified_merchants']) }} / {{ number_format($marketplaceStats['unverified_merchants']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'منتجات الكتالوج الموحد' : 'Canonical Products' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($marketplaceStats['canonical_products']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'عروض موقوفة' : 'Suspended Listings' }}</span>
                    <span class="text-amber-400 font-mono font-bold text-base">{{ number_format($marketplaceStats['suspended_listings']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557] col-span-2 flex items-center justify-between">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'الطلبات (انتظار / تجهيز / مكتمل / ملغي)' : 'Orders (Pend / Proc / Comp / Canc)' }}</span>
                    <span class="text-white font-mono font-bold">
                        {{ $marketplaceStats['pending_orders'] }} / {{ $marketplaceStats['processing_orders'] }} / {{ $marketplaceStats['completed_orders'] }} / {{ $marketplaceStats['cancelled_orders'] }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Delivery Statistics -->
        <div class="bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-semibold text-white uppercase tracking-wider">
                    {{ app()->getLocale() === 'ar' ? 'عمليات التوصيل والأسطول' : 'Delivery Operations' }}
                </h3>
                <a href="{{ route($lp.'admin.delivery.overview') }}" class="text-xs text-[#E89725] hover:underline">{{ app()->getLocale() === 'ar' ? 'التفاصيل ←' : 'Details →' }}</a>
            </div>
            <div class="grid grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'السائقون (مسجل / موثق)' : 'Drivers (Reg / Ver)' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($deliveryStats['registered_drivers']) }} / {{ number_format($deliveryStats['verified_drivers']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'متاح / غير متاح' : 'Avail / Unavail' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($deliveryStats['available_drivers']) }} / {{ number_format($deliveryStats['unavailable_drivers']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'المركبات المسجلة' : 'Registered Vehicles' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($deliveryStats['registered_vehicles']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                    <span class="text-[#8B9EB7] block">{{ app()->getLocale() === 'ar' ? 'توصيلات (إجمالي / مكتمل)' : 'Deliveries (All / Done)' }}</span>
                    <span class="text-white font-mono font-bold text-base">{{ number_format($deliveryStats['delivery_orders']) }} / {{ number_format($deliveryStats['completed_deliveries']) }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424] border border-[#1e3557] col-span-2 flex items-center justify-between">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'نقدية السائقين قيد التسوية' : 'Outstanding Driver Cash' }}</span>
                    <span class="text-[#E89725] font-mono font-bold">{{ number_format($deliveryStats['outstanding_driver_cash'], 2) }} {{ $currency }}</span>
                </div>
            </div>
        </div>

        <!-- Operational Alerts -->
        <div class="bg-[#132238] border border-[#1e3557] rounded-xl p-5 space-y-3">
            <h3 class="text-xs font-semibold text-white uppercase tracking-wider">
                {{ app()->getLocale() === 'ar' ? 'تنبيهات التشغيل' : 'Operational Alerts' }}
            </h3>
            <div class="space-y-2 text-xs">
                <a href="{{ route($lp.'admin.work_queue.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557] hover:border-[#E89725]/50 transition">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'توثيق تجار / عروض / مقترحات / استرداد' : 'KYC / Listings / Proposals / Refunds' }}</span>
                    <span class="font-mono font-bold text-[#E89725]">{{ $totalWorkQueue }}</span>
                </a>
                <a href="{{ route($lp.'admin.products.approval.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557] hover:border-[#E89725]/50 transition">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'عروض منخفضة المخزون (≤5)' : 'Low-Stock Active Listings (≤5)' }}</span>
                    <span class="font-mono font-bold text-amber-400">{{ number_format($operationalAlerts['low_stock_listings']) }}</span>
                </a>
                <a href="{{ route($lp.'admin.settlements.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557] hover:border-[#E89725]/50 transition">
                    <span class="text-[#8B9EB7]">{{ __('admin.payments.title') }} · {{ app()->getLocale() === 'ar' ? 'تسويات غير مطابقة / متاجر غير نشطة' : 'Unreconciled Settlements / Inactive Stores' }}</span>
                    <span class="font-mono font-bold text-white">{{ $operationalAlerts['unreconciled_settlements'] }} / {{ $operationalAlerts['inactive_stores'] }}</span>
                </a>
                <a href="{{ route($lp.'admin.drivers.index') }}" class="flex items-center justify-between p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557] hover:border-[#E89725]/50 transition">
                    <span class="text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'طلبات توثيق سائقين ومركبات' : 'Pending Driver & Vehicle KYC' }}</span>
                    <span class="font-mono font-bold text-rose-400">{{ number_format($operationalAlerts['pending_driver_vehicle_kyc']) }}</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
