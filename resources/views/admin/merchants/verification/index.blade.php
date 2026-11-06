@extends('admin.layouts.app')

@section('title', __('admin.merchants.title'))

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
                <span>{{ __('admin.nav.catalog_merchants') }}</span>
                <span>›</span>
                <span class="text-[#CBD7E8]">{{ __('admin.merchants.title') }}</span>
            </div>
            <!-- Title -->
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.merchants.title') }}</h1>
                @if(($counts['pending'] ?? 0) > 0)
                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-[#2b2216] text-[#E89725] font-semibold border border-[#3d2f1c]">
                        {{ $counts['pending'] }} {{ __('admin.merchants.status_pending') }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-[#8B9EB7] mt-1 font-normal">
                {{ __('admin.merchants.subtitle') }}
            </p>
        </div>
    </div>

    <!-- Filter Tabs & Search Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-[#132238] p-3 rounded-2xl border border-[#1e3557]">
        <!-- Status Filter Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
            @php
                $tabs = [
                    'pending' => ['label' => __('admin.merchants.status_pending'), 'count' => $counts['pending'] ?? 0, 'color' => 'text-[#E89725]'],
                    'needs_changes' => ['label' => 'Needs Changes', 'count' => $counts['needs_changes'] ?? 0, 'color' => 'text-[#f5a438]'],
                    'approved' => ['label' => __('admin.merchants.status_verified'), 'count' => $counts['approved'] ?? 0, 'color' => 'text-[#34d399]'],
                    'rejected' => ['label' => __('admin.merchants.status_rejected'), 'count' => $counts['rejected'] ?? 0, 'color' => 'text-[#f87171]'],
                    'all' => ['label' => 'All Submissions', 'count' => $counts['all'] ?? 0, 'color' => 'text-[#8B9EB7]'],
                ];
            @endphp

            @foreach($tabs as $key => $tab)
                <a href="{{ route($lp.'admin.merchants.verification.index', array_merge(request()->query(), ['status' => $key, 'page' => 1])) }}"
                   onclick="window.ShaabyatiLoader.show('merchants-table-loader')"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-medium transition whitespace-nowrap flex items-center gap-2 {{ $status === $key ? 'bg-[#182a45] text-[#E89725] border border-[#27446e] shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#182a45]' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-[#0a1424] font-semibold {{ $tab['color'] }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Filter Search Bar -->
        <form method="GET" action="{{ route($lp.'admin.merchants.verification.index') }}" data-loader-id="merchants-table-loader" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full sm:w-64">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="{{ __('admin.search_placeholder') }}"
                       class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] pl-3 pr-8 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] transition">
                @if($search)
                    <a href="{{ route($lp.'admin.merchants.verification.index', ['status' => $status]) }}" onclick="window.ShaabyatiLoader.show('merchants-table-loader')" class="absolute right-2.5 top-2 text-[#8B9EB7] hover:text-white text-xs">&times;</a>
                @endif
            </div>
            <button type="submit" class="px-3 py-2 bg-[#182a45] hover:bg-[#203454] text-white rounded-xl border border-[#27446e] text-xs font-medium transition">
                Search
            </button>
        </form>
    </div>

    <!-- Merchants Table Card (With In-Place Loader Overlay) -->
    <div class="relative bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-sm min-h-[220px]">
        <!-- In-Place Data Table Loader -->
        <x-shaabyati-loader variant="table" id="merchants-table-loader" :hidden="true" message="Updating merchant applications..." />

        @if($merchants->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#E2EAF4]">
                    <thead class="bg-[#0a1424] text-[#8B9EB7] text-[11px] uppercase tracking-wider border-b border-[#1e3557]">
                        <tr>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.merchants.col_store_name') }}</th>
                            <th class="px-6 py-3.5 font-semibold">Business Model</th>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.merchants.col_submitted') }}</th>
                            <th class="px-6 py-3.5 font-semibold">{{ __('admin.merchants.col_status') }}</th>
                            <th class="px-6 py-3.5 font-semibold">Documents</th>
                            <th class="px-6 py-3.5 font-semibold text-right">{{ __('admin.merchants.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#1e3557]">
                        @foreach($merchants as $merchant)
                            <tr class="hover:bg-[#182a45] transition">
                                <!-- Merchant Name -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-center text-[#E89725] font-bold text-xs flex-shrink-0">
                                            {{ strtoupper(substr($merchant->display_name, 0, 2)) }}
                                        </div>
                                        <div class="leading-tight">
                                            <div class="font-semibold text-white hover:text-[#E89725] transition">
                                                <a href="{{ route($lp.'admin.merchants.verification.show', $merchant) }}">
                                                    {{ $merchant->display_name }}
                                                </a>
                                            </div>
                                            <div class="text-[11px] text-[#8B9EB7] mt-0.5">
                                                {{ $merchant->legal_name ?: 'Legal name not specified' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Business Model -->
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-[#0a1424] text-[#CBD7E8] border border-[#1e3557]">
                                        {{ ucfirst($merchant->business_type?->value ?? 'Retail') }}
                                    </span>
                                </td>

                                <!-- Submitted Date -->
                                <td class="px-6 py-4">
                                    <div class="text-[#E2EAF4]">{{ $merchant->created_at?->format('M d, Y') ?? 'N/A' }}</div>
                                    <div class="text-[10px] text-[#8B9EB7]">{{ $merchant->created_at?->diffForHumans() }}</div>
                                </td>

                                <!-- Status Badge -->
                                <td class="px-6 py-4">
                                    @php
                                        $vStatus = $merchant->verification_status?->value ?? 'not_submitted';
                                        $badgeClasses = match($vStatus) {
                                            'approved' => 'bg-[#102d24] text-[#34d399] border-[#1b4d3e]',
                                            'pending' => 'bg-[#2b2216] text-[#E89725] border-[#3d2f1c]',
                                            'needs_changes' => 'bg-[#362713] text-[#f5a438] border-[#4f3819]',
                                            'rejected' => 'bg-[#301618] text-[#f87171] border-[#522428]',
                                            default => 'bg-[#0a1424] text-[#8B9EB7] border-[#1e3557]',
                                        };
                                        $badgeLabel = match($vStatus) {
                                            'approved' => __('admin.merchants.status_verified'),
                                            'pending' => __('admin.merchants.status_pending'),
                                            'needs_changes' => 'Changes Required',
                                            'rejected' => __('admin.merchants.status_rejected'),
                                            default => 'Not Submitted',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium border {{ $badgeClasses }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $vStatus === 'approved' ? 'bg-[#34d399]' : ($vStatus === 'pending' ? 'bg-[#E89725]' : ($vStatus === 'rejected' ? 'bg-[#f87171]' : 'bg-[#f5a438]')) }}"></span>
                                        {{ $badgeLabel }}
                                    </span>
                                </td>

                                <!-- Documents Count -->
                                <td class="px-6 py-4">
                                    <span class="text-[#8B9EB7] font-medium">
                                        {{ $merchant->documents->count() }} {{ \Illuminate\Support\Str::plural('file', $merchant->documents->count()) }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route($lp.'admin.merchants.verification.show', $merchant) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#E89725] text-[#E2EAF4] hover:text-[#0E1B2E] font-bold text-xs border border-[#27446e] hover:border-transparent transition shadow-sm">
                                        <span>{{ __('admin.merchants.btn_review_docs') }}</span>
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
            @if($merchants->hasPages())
                <div class="px-6 py-4 border-t border-[#1e3557] flex items-center justify-between text-xs text-[#8B9EB7]">
                    <div>
                        Showing {{ $merchants->firstItem() }} to {{ $merchants->lastItem() }} of {{ $merchants->total() }} results
                    </div>
                    <div>
                        {{ $merchants->links() }}
                    </div>
                </div>
            @endif
        @else
            <!-- Empty State -->
            <div class="p-12 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-[#0a1424] border border-[#1e3557] text-[#5D7290] flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                </div>
                <div class="text-sm font-semibold text-white">No merchants found</div>
                <p class="text-xs text-[#8B9EB7] max-w-sm mx-auto">
                    There are no merchant applications currently in the "<span class="text-[#E2EAF4] font-medium">{{ $status }}</span>" state.
                </p>
                @if($status !== 'pending' || $search)
                    <div class="pt-2">
                        <a href="{{ route($lp.'admin.merchants.verification.index') }}" onclick="window.ShaabyatiLoader.show('merchants-table-loader')" class="text-xs text-[#E89725] hover:underline font-semibold">
                            Reset filters & view pending queue
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
