@extends('admin.layouts.app')

@section('title', "Review: {$merchant->display_name} — " . __('admin.merchants.title'))

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $vStatus = $merchant->verification_status?->value ?? 'not_submitted';
    $store = $merchant->stores->first();

    $stage1Review = $merchant->verificationReviews->where('stage', 'stage1')->sortByDesc('created_at')->first();
    $stage2Review = $merchant->verificationReviews->where('stage', 'stage2')->sortByDesc('created_at')->first();
    $stage3Review = $merchant->verificationReviews->where('stage', 'stage3')->sortByDesc('created_at')->first();

    $getStageBadge = function(?\App\Modules\Merchants\Models\MerchantVerificationReview $review) {
        $dec = $review?->decision ?? 'pending';
        return match($dec) {
            'approved' => ['bg-[#122e23]', 'text-[#34D399]', 'border-[#1e4e3b]', 'Verified'],
            'needs_changes' => ['bg-[#3b2319]', 'text-[#E89269]', 'border-[#593424]', 'Changes Required'],
            'rejected' => ['bg-[#351a1a]', 'text-[#f87171]', 'border-[#542828]', 'Rejected'],
            default => ['bg-[#182a45]', 'text-[#8B9EB7]', 'border-[#27446e]', 'Pending Review'],
        };
    };

    [$s1Bg, $s1Text, $s1Border, $s1Label] = $getStageBadge($stage1Review);
    [$s2Bg, $s2Text, $s2Border, $s2Label] = $getStageBadge($stage2Review);
    [$s3Bg, $s3Text, $s3Border, $s3Label] = $getStageBadge($stage3Review);
@endphp

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Back Link -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
            <a href="{{ route($lp.'admin.merchants.verification.index') }}" class="text-[#8B9EB7] hover:text-[#E89725] flex items-center gap-1.5 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
                <span>{{ __('admin.merchants.title') }}</span>
            </a>
            <span>›</span>
            <span class="text-white font-medium">{{ $merchant->display_name }}</span>
        </div>

        <a href="{{ route($lp.'admin.merchants.verification.index') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#182a45] hover:bg-[#203657] border border-[#27446e] text-xs font-medium text-[#E2EAF4] transition shadow-sm">
            <span>&larr; Back to queue</span>
        </a>
    </div>

    <!-- Merchant Header Card -->
    <div class="bg-[#132238] p-5 sm:p-6 rounded-2xl border border-[#1e3557] shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#182a45] border border-[#27446e] flex items-center justify-center text-[#E89725] font-bold text-lg flex-shrink-0 shadow-inner">
                {{ strtoupper(substr($merchant->display_name, 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold text-white">{{ $merchant->display_name }}</h1>
                    @php
                        $badgeClasses = match($vStatus) {
                            'approved' => 'bg-[#122e23] text-[#34D399] border-[#1e4e3b]',
                            'pending' => 'bg-[#352514] text-[#E89725] border-[#553b1b]',
                            'needs_changes' => 'bg-[#3b2319] text-[#E89269] border-[#593424]',
                            'rejected' => 'bg-[#351a1a] text-[#f87171] border-[#542828]',
                            default => 'bg-[#182a45] text-[#8B9EB7] border-[#27446e]',
                        };
                        $badgeLabel = match($vStatus) {
                            'approved' => __('admin.merchants.status_verified'),
                            'pending' => __('admin.merchants.status_pending'),
                            'needs_changes' => 'Changes Required',
                            'rejected' => __('admin.merchants.status_rejected'),
                            default => 'Not Submitted',
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {{ $badgeClasses }}">
                        <span class="w-2 h-2 rounded-full {{ $vStatus === 'approved' ? 'bg-[#34D399]' : ($vStatus === 'pending' ? 'bg-[#E89725]' : ($vStatus === 'rejected' ? 'bg-[#f87171]' : 'bg-[#E89269]')) }}"></span>
                        {{ $badgeLabel }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-[#8B9EB7] mt-1.5">
                    <span>Legal: <strong class="text-[#E2EAF4] font-normal">{{ $merchant->legal_name ?: 'None' }}</strong></span>
                    <span>&bull;</span>
                    <span>Type: <strong class="text-[#E2EAF4] font-normal">{{ ucfirst($merchant->business_type?->value ?? 'Retail') }}</strong></span>
                    <span>&bull;</span>
                    <span>Registered: <strong class="text-[#E2EAF4] font-normal">{{ $merchant->created_at?->format('M d, Y') }}</strong></span>
                    <span>&bull;</span>
                    <span>Public ID: <code class="text-[#E89725] bg-[#0a1424] px-1.5 py-0.5 rounded text-[11px] border border-[#1e3557]">{{ $merchant->public_id }}</code></span>
                </div>
            </div>
        </div>

        <!-- Stage Readiness Mini Bar -->
        <div class="flex items-center gap-2 bg-[#0a1424] p-2.5 rounded-xl border border-[#1e3557] text-xs">
            <span class="text-[#8B9EB7] text-[11px] font-medium mr-1">Stages:</span>
            <span class="px-2 py-0.5 rounded border text-[10px] font-semibold {{ $s1Bg }} {{ $s1Text }} {{ $s1Border }}">
                1. Identity: {{ $s1Label }}
            </span>
            <span class="px-2 py-0.5 rounded border text-[10px] font-semibold {{ $s2Bg }} {{ $s2Text }} {{ $s2Border }}">
                2. Store: {{ $s2Label }}
            </span>
            <span class="px-2 py-0.5 rounded border text-[10px] font-semibold {{ $s3Bg }} {{ $s3Text }} {{ $s3Border }}">
                3. Docs: {{ $s3Label }}
            </span>
        </div>
    </div>

    <!-- Main Content Layout: Stage Panels (8 cols) + Sticky Decision Rail (4 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Sequential Onboarding Stages (8 cols) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- ========================================== -->
            <!-- STAGE 1: Commercial Identity & Legal Entity -->
            <!-- ========================================== -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-sm">
                <!-- Stage Header -->
                <div class="p-5 bg-[#0e1b2e] border-b border-[#1e3557] flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-[#182a45] text-[#FEA619] font-bold flex items-center justify-center text-sm border border-[#27446e]">
                            1
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                                <span>Stage 1: Commercial Identity & Legal Entity</span>
                            </h2>
                            <p class="text-[11px] text-[#8B9EB7]">Display name, registered legal entity, trade model, categories, and account owner</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $s1Bg }} {{ $s1Text }} {{ $s1Border }}">
                        {{ $s1Label }}
                    </span>
                </div>

                <!-- Stage Details Body -->
                <div class="p-5 space-y-4 text-xs">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                            <span class="text-[11px] text-[#8B9EB7] block">Commercial Display Name</span>
                            <span class="text-white font-semibold text-sm block">{{ $merchant->display_name }}</span>
                        </div>
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                            <span class="text-[11px] text-[#8B9EB7] block">Legal Business Name</span>
                            <span class="text-[#E2EAF4] font-medium block">{{ $merchant->legal_name ?: $merchant->display_name }}</span>
                            @if($merchant->legal_name && $merchant->legal_name !== $merchant->display_name)
                                <span class="text-[10px] text-[#E89725] font-semibold block">★ Differs from display name</span>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                            <span class="text-[11px] text-[#8B9EB7] block">Trade Nature / Business Model</span>
                            <span class="inline-block px-2 py-0.5 rounded bg-[#182a45] text-[#E2EAF4] font-medium border border-[#27446e] capitalize">
                                {{ $merchant->business_type?->value ?? 'Retail' }}
                            </span>
                        </div>
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                            <span class="text-[11px] text-[#8B9EB7] block">Primary & Assigned Categories</span>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @forelse($merchant->categories as $category)
                                    <span class="px-2 py-0.5 rounded text-[11px] bg-[#182a45] text-[#E89725] border border-[#27446e]">
                                        {{ app()->getLocale() === 'ar' ? $category->name_ar : $category->name_en }}
                                        @if($category->pivot->is_primary)
                                            <span class="text-[9px] uppercase font-bold text-amber-300 ml-1">★ Primary</span>
                                        @endif
                                    </span>
                                @empty
                                    <span class="text-[#8B9EB7] italic">No categories assigned</span>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Business Description & Account Owner -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                            <span class="text-[11px] text-[#8B9EB7] block">Storefront & Business Bio</span>
                            <p class="text-[#E2EAF4] text-xs leading-relaxed">
                                {{ $merchant->description ?: 'No bio provided.' }}
                            </p>
                        </div>

                        @php $owner = $merchant->users->first(); @endphp
                        <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                            <span class="text-[11px] text-[#8B9EB7] block">Account Representative / Owner</span>
                            @if($owner)
                                <div class="font-semibold text-white">{{ $owner->name }}</div>
                                <div class="text-[11px] text-[#8B9EB7]">{{ $owner->email }}</div>
                                @if($owner->phone)
                                    <div class="text-[11px] text-[#8B9EB7] font-mono">{{ $owner->phone }}</div>
                                @endif
                            @else
                                <span class="text-[#8B9EB7] italic">No owner account linked</span>
                            @endif
                        </div>
                    </div>

                    <!-- Stage 1 Review Feedback & Controls -->
                    <div class="pt-3 border-t border-[#1e3557]">
                        @if($stage1Review && $stage1Review->reason)
                            <div class="mb-3 p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-1">
                                <div class="flex items-center justify-between text-[11px] text-[#8B9EB7]">
                                    <span>Latest Note ({{ $stage1Review->created_at?->diffForHumans() }}):</span>
                                    <span class="capitalize text-white font-medium">{{ $stage1Review->decision }}</span>
                                </div>
                                <p class="text-[#E2EAF4] italic">"{{ $stage1Review->reason }}"</p>
                            </div>
                        @endif

                        <!-- Action Form -->
                        <form method="POST" action="{{ route($lp.'admin.merchants.verification.flag', $merchant) }}" class="flex flex-col sm:flex-row items-center gap-2">
                            @csrf
                            <input type="hidden" name="stage" value="stage1">
                            <input type="text" name="notes" placeholder="Reviewer feedback or required corrections for Stage 1..."
                                   class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] px-3 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725]">
                            <div class="flex items-center gap-2 w-full sm:w-auto flex-shrink-0">
                                <button type="submit" name="decision" value="approved"
                                        class="px-3 py-2 rounded-xl bg-[#122e23] hover:bg-[#1a4031] text-[#34D399] border border-[#1e4e3b] font-bold text-xs transition flex items-center gap-1">
                                    <span>✓ Verify Stage 1</span>
                                </button>
                                <button type="submit" name="decision" value="needs_changes"
                                        class="px-3 py-2 rounded-xl bg-[#3b2319] hover:bg-[#4f2f22] text-[#E89269] border border-[#593424] font-semibold text-xs transition flex items-center gap-1">
                                    <span>⚑ Request Changes</span>
                                </button>
                                <button type="submit" name="decision" value="rejected"
                                        class="px-3 py-2 rounded-xl bg-[#351a1a] hover:bg-[#4a2424] text-[#f87171] border border-[#542828] font-semibold text-xs transition flex items-center gap-1">
                                    <span>✕ Reject</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- STAGE 2: Physical Storefront & Map Location -->
            <!-- ========================================== -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-sm">
                <!-- Stage Header -->
                <div class="p-5 bg-[#0e1b2e] border-b border-[#1e3557] flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-[#182a45] text-[#FEA619] font-bold flex items-center justify-center text-sm border border-[#27446e]">
                            2
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                                <span>Stage 2: Physical Storefront & Map Location</span>
                            </h2>
                            <p class="text-[11px] text-[#8B9EB7]">Storefront naming, commercial district, detailed address, GPS map coordinates, and facade photo</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $s2Bg }} {{ $s2Text }} {{ $s2Border }}">
                        {{ $s2Label }}
                    </span>
                </div>

                <!-- Stage Details Body -->
                <div class="p-5 space-y-4 text-xs">
                    @if($store)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                                <span class="text-[11px] text-[#8B9EB7] block">Branch / Store Name</span>
                                <div class="text-white font-semibold text-sm">{{ $store->name_ar }}</div>
                                @if($store->name_en && $store->name_en !== $store->name_ar)
                                    <div class="text-[11px] text-[#8B9EB7]">{{ $store->name_en }}</div>
                                @endif
                            </div>
                            <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                                <span class="text-[11px] text-[#8B9EB7] block">Commercial District / Market</span>
                                <div class="text-[#E89725] font-semibold text-sm flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"></path></svg>
                                    <span>{{ $store->market?->name ?? 'Downtown Cairo Market' }}</span>
                                </div>
                                <span class="text-[10px] text-[#8B9EB7] block">Status: {{ ucfirst($store->status?->value ?? 'active') }}</span>
                            </div>
                        </div>

                        <!-- Address & Coordinates -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                                <span class="text-[11px] text-[#8B9EB7] block">Physical Address</span>
                                <p class="text-[#E2EAF4] leading-relaxed">{{ $store->location?->address_text ?: ($store->address_line ?: 'No address specified') }}</p>
                                @if($store->district)
                                    <span class="text-[10px] text-[#8B9EB7] block">District / Zone: {{ $store->district }}</span>
                                @endif
                            </div>

                            <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                                <span class="text-[11px] text-[#8B9EB7] block">Spatial GPS Coordinates & Plus Code</span>
                                <div class="space-y-1 text-[11px]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#8B9EB7]">Plus Code:</span>
                                        <code class="text-[#E89725] bg-[#182a45] px-1.5 py-0.5 rounded font-mono text-[10px] border border-[#27446e]">{{ $store->location?->plus_code ?: 'N/A' }}</code>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[#8B9EB7]">Coordinates:</span>
                                        <span class="text-[#E2EAF4] font-mono text-[10px]">
                                            {{ $store->location?->latitude ?? '30.0494' }}, {{ $store->location?->longitude ?? '31.2486' }}
                                        </span>
                                    </div>
                                    @if($store->location?->latitude && $store->location?->longitude)
                                        <div class="pt-1">
                                            <a href="https://www.google.com/maps?q={{ $store->location->latitude }},{{ $store->location->longitude }}" target="_blank"
                                               class="text-[#E89725] hover:underline text-[10px] flex items-center gap-1 font-semibold">
                                                <span>Open in Google Maps ↗</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Contact Phone & Storefront Facade Photo -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-1">
                                <span class="text-[11px] text-[#8B9EB7] block">Store Phone Contacts</span>
                                <div class="text-[#E2EAF4] font-mono text-xs">
                                    Phone: <strong class="text-white">{{ $store->contact_phone ?: 'None' }}</strong>
                                </div>
                            </div>

                            <div class="bg-[#0a1424] p-3 rounded-xl border border-[#1e3557] space-y-2">
                                <span class="text-[11px] text-[#8B9EB7] block">Storefront Signage & Facade Photo</span>
                                @if($store->storefront_photo_key)
                                    <div class="rounded-xl overflow-hidden bg-[#051424] border border-[#1e3557] max-h-44 flex items-center justify-center relative group">
                                        <img src="{{ route($lp.'admin.merchants.verification.stores.photos.preview', [$store, 'storefront']) }}"
                                             alt="Storefront Facade"
                                             class="max-h-44 w-full object-cover"
                                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'p-4 text-center text-xs text-[#8B9EB7]\'>Storefront photo on file: {{ basename($store->storefront_photo_key) }}</div>';" />
                                    </div>
                                @else
                                    <div class="p-3 text-center rounded-lg bg-[#182a45] text-[#8B9EB7] text-[11px]">
                                        No storefront facade photo submitted.
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-4 text-center rounded-xl bg-[#0a1424] text-[#8B9EB7] text-xs">
                            No store location or physical branch registered for this merchant yet.
                        </div>
                    @endif

                    <!-- Stage 2 Review Feedback & Controls -->
                    <div class="pt-3 border-t border-[#1e3557]">
                        @if($stage2Review && $stage2Review->reason)
                            <div class="mb-3 p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-1">
                                <div class="flex items-center justify-between text-[11px] text-[#8B9EB7]">
                                    <span>Latest Note ({{ $stage2Review->created_at?->diffForHumans() }}):</span>
                                    <span class="capitalize text-white font-medium">{{ $stage2Review->decision }}</span>
                                </div>
                                <p class="text-[#E2EAF4] italic">"{{ $stage2Review->reason }}"</p>
                            </div>
                        @endif

                        <!-- Action Form -->
                        <form method="POST" action="{{ route($lp.'admin.merchants.verification.flag', $merchant) }}" class="flex flex-col sm:flex-row items-center gap-2">
                            @csrf
                            <input type="hidden" name="stage" value="stage2">
                            <input type="text" name="notes" placeholder="Reviewer feedback or required corrections for Stage 2..."
                                   class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] px-3 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725]">
                            <div class="flex items-center gap-2 w-full sm:w-auto flex-shrink-0">
                                <button type="submit" name="decision" value="approved"
                                        class="px-3 py-2 rounded-xl bg-[#122e23] hover:bg-[#1a4031] text-[#34D399] border border-[#1e4e3b] font-bold text-xs transition flex items-center gap-1">
                                    <span>✓ Verify Stage 2</span>
                                </button>
                                <button type="submit" name="decision" value="needs_changes"
                                        class="px-3 py-2 rounded-xl bg-[#3b2319] hover:bg-[#4f2f22] text-[#E89269] border border-[#593424] font-semibold text-xs transition flex items-center gap-1">
                                    <span>⚑ Request Changes</span>
                                </button>
                                <button type="submit" name="decision" value="rejected"
                                        class="px-3 py-2 rounded-xl bg-[#351a1a] hover:bg-[#4a2424] text-[#f87171] border border-[#542828] font-semibold text-xs transition flex items-center gap-1">
                                    <span>✕ Reject</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- STAGE 3: Official Verification & Documents -->
            <!-- ========================================== -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] overflow-hidden shadow-sm">
                <!-- Stage Header -->
                <div class="p-5 bg-[#0e1b2e] border-b border-[#1e3557] flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-[#182a45] text-[#FEA619] font-bold flex items-center justify-center text-sm border border-[#27446e]">
                            3
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                                <span>Stage 3: Official Verification & Documents</span>
                            </h2>
                            <p class="text-[11px] text-[#8B9EB7]">National ID, Commercial Register extract, Tax Authority Card, and premises proof</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $s3Bg }} {{ $s3Text }} {{ $s3Border }}">
                        {{ $s3Label }}
                    </span>
                </div>

                <!-- Stage Details Body -->
                <div class="p-5 space-y-4 text-xs">
                    <div class="space-y-4">
                        @forelse($merchant->documents as $doc)
                            <div class="bg-[#0a1424] rounded-xl border border-[#1e3557] p-4 space-y-3">
                                <!-- Doc Header -->
                                <div class="flex items-start justify-between gap-3 pb-2 border-b border-[#1e3557]">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-[#182a45] border border-[#27446e] flex items-center justify-center text-[#E89725]">
                                            @if(str_contains($doc->mime_type ?? '', 'pdf'))
                                                <svg class="w-4 h-4 text-[#f87171]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                            @else
                                                <svg class="w-4 h-4 text-[#7EA8F8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="font-semibold text-white text-xs block">
                                                {{ ucwords(str_replace('_', ' ', $doc->document_type)) }}
                                                @if($doc->document_type === 'national_id')
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-[#FEA619]/20 text-[#FEA619] border border-[#FEA619]/30 font-bold ml-1">Fast-Track Primary</span>
                                                @endif
                                            </span>
                                            <span class="text-[10px] text-[#8B9EB7]">
                                                {{ $doc->original_filename }} &bull; {{ number_format(($doc->file_size_bytes ?? 0) / 1024, 1) }} KB
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Status Badge -->
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider {{ $doc->status === 'approved' ? 'bg-[#122e23] text-[#34D399]' : ($doc->status === 'rejected' ? 'bg-[#351a1a] text-[#f87171]' : 'bg-[#352514] text-[#E89725]') }}">
                                        {{ $doc->status ?? 'pending' }}
                                    </span>
                                </div>

                                <!-- Inline Document Preview -->
                                <div class="rounded-xl overflow-hidden bg-[#051424] border border-[#1e3557] max-h-64 flex items-center justify-center relative">
                                    @if(str_contains($doc->mime_type ?? '', 'image'))
                                        <img src="{{ route($lp.'admin.merchants.verification.documents.preview', $doc) }}"
                                             alt="{{ $doc->original_filename }}"
                                             class="max-h-64 w-full object-contain p-2"
                                             loading="lazy" />
                                    @elseif(str_contains($doc->mime_type ?? '', 'pdf'))
                                        <iframe src="{{ route($lp.'admin.merchants.verification.documents.preview', $doc) }}"
                                                class="w-full h-56 border-none"
                                                title="{{ $doc->original_filename }}"></iframe>
                                    @else
                                        <div class="py-8 text-center text-[#8B9EB7] text-xs">
                                            Preview not available for MIME type ({{ $doc->mime_type }}).
                                        </div>
                                    @endif
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <a href="{{ route($lp.'admin.merchants.verification.documents.preview', $doc) }}"
                                       target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-[#182a45] hover:bg-[#203657] text-[#E2EAF4] hover:text-white text-[11px] font-medium border border-[#27446e] transition flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                        <span>Open in new tab</span>
                                    </a>

                                    <a href="{{ route($lp.'admin.merchants.verification.documents.download', $doc) }}"
                                       class="px-2.5 py-1 rounded-lg bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] text-[11px] font-bold transition flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                        <span>Download file</span>
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="bg-[#0a1424] rounded-xl border border-[#1e3557] p-6 text-center space-y-1">
                                <div class="text-xs font-semibold text-white">No documents uploaded</div>
                                <p class="text-[11px] text-[#8B9EB7]">This merchant has not submitted any verification documents yet.</p>
                            </div>
                        @endforelse
                    </div>

                    <!-- Stage 3 Review Feedback & Controls -->
                    <div class="pt-3 border-t border-[#1e3557]">
                        @if($stage3Review && $stage3Review->reason)
                            <div class="mb-3 p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-1">
                                <div class="flex items-center justify-between text-[11px] text-[#8B9EB7]">
                                    <span>Latest Note ({{ $stage3Review->created_at?->diffForHumans() }}):</span>
                                    <span class="capitalize text-white font-medium">{{ $stage3Review->decision }}</span>
                                </div>
                                <p class="text-[#E2EAF4] italic">"{{ $stage3Review->reason }}"</p>
                            </div>
                        @endif

                        <!-- Action Form -->
                        <form method="POST" action="{{ route($lp.'admin.merchants.verification.flag', $merchant) }}" class="flex flex-col sm:flex-row items-center gap-2">
                            @csrf
                            <input type="hidden" name="stage" value="stage3">
                            <input type="text" name="notes" placeholder="Reviewer feedback or required corrections for Stage 3..."
                                   class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] px-3 py-2 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725]">
                            <div class="flex items-center gap-2 w-full sm:w-auto flex-shrink-0">
                                <button type="submit" name="decision" value="approved"
                                        class="px-3 py-2 rounded-xl bg-[#122e23] hover:bg-[#1a4031] text-[#34D399] border border-[#1e4e3b] font-bold text-xs transition flex items-center gap-1">
                                    <span>✓ Verify Stage 3</span>
                                </button>
                                <button type="submit" name="decision" value="needs_changes"
                                        class="px-3 py-2 rounded-xl bg-[#3b2319] hover:bg-[#4f2f22] text-[#E89269] border border-[#593424] font-semibold text-xs transition flex items-center gap-1">
                                    <span>⚑ Request Changes</span>
                                </button>
                                <button type="submit" name="decision" value="rejected"
                                        class="px-3 py-2 rounded-xl bg-[#351a1a] hover:bg-[#4a2424] text-[#f87171] border border-[#542828] font-semibold text-xs transition flex items-center gap-1">
                                    <span>✕ Reject</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column: Overall Decision Rail & Audit History (4 cols) -->
        <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-20">

            <!-- Decision Form Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5 flex items-center justify-between">
                    <span>Overall Verification Decision</span>
                    <span class="text-[10px] text-[#FEA619] font-bold">Platform Wide</span>
                </h3>

                <form method="POST" action="{{ route($lp.'admin.merchants.verification.decide', $merchant) }}" id="decision-form" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" id="decision-input" value="approved">

                    <!-- Reviewer Notes Field -->
                    <div class="space-y-1">
                        <label for="notes" class="text-[11px] font-medium text-[#E2EAF4] flex items-center justify-between">
                            <span>Final Reviewer Notes / Feedback</span>
                            <span id="notes-required-badge" class="text-[10px] text-[#E89269] hidden font-semibold">Required for reject/changes</span>
                        </label>
                        <textarea name="notes" id="notes" rows="3"
                            class="w-full bg-[#0a1424] text-xs text-[#E2EAF4] placeholder-[#5D7290] p-3 rounded-xl border border-[#1e3557] focus:outline-none focus:border-[#E89725] transition"
                            placeholder="Provide constructive feedback or explain reason for decision...">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="text-[11px] text-[#f87171] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-2 pt-1">
                        <!-- 1. Approve Button -->
                        <button type="button" onclick="submitDecision('approved')"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] font-bold text-xs transition shadow-sm flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>Approve Merchant & Activate Selling</span>
                        </button>

                        <!-- 2. Request Changes Button -->
                        <button type="button" onclick="submitDecision('needs_changes')"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#2a1d13] hover:bg-[#382618] border border-[#553b1b] text-[#E89269] hover:text-white font-semibold text-xs transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M1 4v6h6"></path>
                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                            </svg>
                            <span>Request Corrections (Needs Changes)</span>
                        </button>

                        <!-- 3. Reject Button -->
                        <button type="button" onclick="submitDecision('rejected')"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#2e1919] hover:bg-[#422222] border border-[#542828] text-[#f87171] hover:text-white font-semibold text-xs transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                            <span>Reject Verification</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Audit Trail / Complete Decision History Timeline Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5 flex items-center justify-between">
                    <span>Verification Audit Trail</span>
                    <span class="text-[10px] text-[#8B9EB7] font-normal">{{ $merchant->verificationReviews->count() }} logs</span>
                </h3>

                <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
                    @forelse($merchant->verificationReviews->sortByDesc('created_at') as $review)
                        <div class="relative pl-5 border-l-2 border-[#1e3557] space-y-1 text-xs">
                            <div class="absolute -left-[5px] top-1 w-2 h-2 rounded-full {{ $review->decision === 'approved' ? 'bg-[#34D399]' : ($review->decision === 'needs_changes' ? 'bg-[#E89269]' : 'bg-[#f87171]') }}"></div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-white capitalize">
                                    {{ str_replace('_', ' ', $review->decision) }}
                                    @if($review->stage)
                                        <span class="text-[9px] px-1.5 py-0.2 rounded bg-[#182a45] text-[#FEA619] border border-[#27446e] uppercase font-bold ml-1">
                                            {{ $review->stage }}
                                        </span>
                                    @else
                                        <span class="text-[9px] px-1.5 py-0.2 rounded bg-[#182a45] text-slate-300 border border-[#27446e] uppercase font-bold ml-1">
                                            Global
                                        </span>
                                    @endif
                                </span>
                                <span class="text-[10px] text-[#8B9EB7]">{{ $review->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="text-[11px] text-[#8B9EB7]">
                                By: <strong class="text-[#E2EAF4] font-normal">{{ $review->reviewer?->name ?? 'Administrator' }}</strong>
                            </div>
                            @if($review->reason)
                                <p class="text-[11px] text-[#E2EAF4] bg-[#0a1424] p-2 rounded-lg border border-[#1e3557] mt-1 italic leading-relaxed">
                                    "{{ $review->reason }}"
                                </p>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-4 text-xs text-[#8B9EB7] italic">
                            No review decisions logged yet.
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
        const notesInput = document.getElementById('notes');
        const badge = document.getElementById('notes-required-badge');

        decisionInput.value = decision;

        if (decision === 'rejected' || decision === 'needs_changes') {
            if (!notesInput.value.trim()) {
                badge.classList.remove('hidden');
                notesInput.focus();
                notesInput.classList.add('border-[#E89269]', 'ring-1', 'ring-[#E89269]');
                alert('Please enter reviewer notes explaining what corrections are required or why the application was rejected.');
                return;
            }
        }

        const confirmMsg = decision === 'approved'
            ? 'Are you sure you want to APPROVE this merchant for platform onboarding?'
            : (decision === 'needs_changes'
                ? 'Request document corrections from this merchant?'
                : 'Are you sure you want to REJECT this merchant application?');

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
