@extends('admin.layouts.app')

@section('title', "Review: {$merchant->display_name} — " . __('admin.merchants.title'))

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $vStatus = $merchant->verification_status?->value ?? 'not_submitted';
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
    </div>

    <!-- Three Column Layout Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Column 1: Profile & Business Details (4 cols) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Business Info Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                    Merchant Profile
                </h3>

                <!-- Business Description -->
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block">About Business</span>
                    <p class="text-xs text-[#E2EAF4] mt-0.5 leading-relaxed">
                        {{ $merchant->description ?: 'No business description provided.' }}
                    </p>
                </div>

                <!-- Primary Categories -->
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block mb-1">Categories</span>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($merchant->categories as $category)
                            <span class="px-2 py-0.5 rounded-md text-[11px] bg-[#182a45] text-[#E89725] border border-[#27446e]">
                                {{ app()->getLocale() === 'ar' ? $category->name_ar : $category->name_en }}
                                @if($category->pivot->is_primary)
                                    <span class="text-[9px] text-[#E89725] uppercase font-bold ml-1">★ Primary</span>
                                @endif
                            </span>
                        @empty
                            <span class="text-xs text-[#8B9EB7] italic">No categories assigned</span>
                        @endforelse
                    </div>
                </div>

                <!-- Store Locations -->
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block mb-1">Physical Stores ({{ $merchant->stores->count() }})</span>
                    @forelse($merchant->stores as $store)
                        <div class="p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-1 mb-1.5">
                            <div class="font-semibold text-white flex items-center justify-between">
                                <span>{{ $store->name }}</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-[#182a45] text-[#E2EAF4]">{{ ucfirst($store->status?->value ?? 'active') }}</span>
                            </div>
                            @if($store->address_line)
                                <div class="text-[11px] text-[#8B9EB7]">{{ $store->address_line }}</div>
                            @endif
                            @if($store->market)
                                <div class="text-[10px] text-[#E89725]">District: {{ $store->market->name }}</div>
                            @endif
                        </div>
                    @empty
                        <span class="text-xs text-[#8B9EB7] italic">No store registered yet</span>
                    @endforelse
                </div>

                <!-- Owner / Account Representative -->
                @php
                    $owner = $merchant->users->first();
                @endphp
                <div>
                    <span class="text-[11px] text-[#8B9EB7] block mb-1">Account Owner</span>
                    @if($owner)
                        <div class="p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-1">
                            <div class="font-semibold text-white">{{ $owner->name }}</div>
                            <div class="text-[11px] text-[#8B9EB7]">{{ $owner->email }}</div>
                            @if($owner->phone)
                                <div class="text-[11px] text-[#8B9EB7] dir-ltr">{{ $owner->phone }}</div>
                            @endif
                        </div>
                    @else
                        <span class="text-xs text-[#8B9EB7] italic">No owner linked</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Column 2: Uploaded KYC Documents (5 cols) -->
        <div class="lg:col-span-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7]">
                    Uploaded Documents ({{ $merchant->documents->count() }})
                </h3>
            </div>

            @forelse($merchant->documents as $doc)
                <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-4 space-y-3 shadow-sm hover:border-[#27446e] transition">
                    <!-- Doc Header -->
                    <div class="flex items-start justify-between gap-3 pb-2.5 border-b border-[#1e3557]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-[#182a45] border border-[#27446e] flex items-center justify-center text-[#E89725]">
                                @if(str_contains($doc->mime_type ?? '', 'pdf'))
                                    <svg class="w-4 h-4 text-[#f87171]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                    </svg>
                                @else
                                    <svg class="w-4 h-4 text-[#7EA8F8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                        <polyline points="21 15 16 10 5 21"></polyline>
                                    </svg>
                                @endif
                            </div>
                            <div class="leading-tight">
                                <span class="font-semibold text-white text-xs block">
                                    {{ ucwords(str_replace('_', ' ', $doc->document_type)) }}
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
                    <div class="rounded-xl overflow-hidden bg-[#0a1424] border border-[#1e3557] max-h-72 flex items-center justify-center relative group">
                        @if(str_contains($doc->mime_type ?? '', 'image'))
                            <img src="{{ route($lp.'admin.merchants.verification.documents.preview', $doc) }}"
                                 alt="{{ $doc->original_filename }}"
                                 class="max-h-72 w-full object-contain p-2"
                                 loading="lazy" />
                        @elseif(str_contains($doc->mime_type ?? '', 'pdf'))
                            <iframe src="{{ route($lp.'admin.merchants.verification.documents.preview', $doc) }}"
                                    class="w-full h-64 border-none"
                                    title="{{ $doc->original_filename }}"></iframe>
                        @else
                            <div class="py-12 text-center text-[#8B9EB7] text-xs">
                                Preview not available for MIME type ({{ $doc->mime_type }}).
                            </div>
                        @endif
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <a href="{{ route($lp.'admin.merchants.verification.documents.preview', $doc) }}"
                            target="_blank"
                            class="px-2.5 py-1 rounded-lg bg-[#182a45] hover:bg-[#203657] text-[#E2EAF4] hover:text-white text-[11px] font-medium border border-[#27446e] transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                <polyline points="15 3 21 3 21 9"></polyline>
                                <line x1="10" y1="14" x2="21" y2="3"></line>
                            </svg>
                            <span>Open in new tab</span>
                        </a>

                        <a href="{{ route($lp.'admin.merchants.verification.documents.download', $doc) }}"
                            class="px-2.5 py-1 rounded-lg bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] text-[11px] font-bold transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            <span>Download file</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-8 text-center space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-[#182a45] text-[#8B9EB7] flex items-center justify-center mx-auto border border-[#27446e]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        </svg>
                    </div>
                    <div class="text-xs font-semibold text-white">No documents uploaded</div>
                    <p class="text-[11px] text-[#8B9EB7]">This merchant has not submitted any verification documents yet.</p>
                </div>
            @endforelse
        </div>

        <!-- Column 3: Decision Form & Audit Timeline (3 cols) -->
        <div class="lg:col-span-3 space-y-6">

            <!-- Decision Form Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm sticky top-20">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5">
                    Verification Decision
                </h3>

                <form method="POST" action="{{ route($lp.'admin.merchants.verification.decide', $merchant) }}" id="decision-form" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" id="decision-input" value="approved">

                    <!-- Reviewer Notes Field -->
                    <div class="space-y-1">
                        <label for="notes" class="text-[11px] font-medium text-[#E2EAF4] flex items-center justify-between">
                            <span>Reviewer Notes / Feedback</span>
                            <span id="notes-required-badge" class="text-[10px] text-[#E89269] hidden font-semibold">Required for reject/changes</span>
                        </label>
                        <textarea name="notes" id="notes" rows="4"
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
                            <span>Approve Merchant</span>
                        </button>

                        <!-- 2. Request Changes Button -->
                        <button type="button" onclick="submitDecision('needs_changes')"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#2a1d13] hover:bg-[#382618] border border-[#553b1b] text-[#E89269] hover:text-white font-semibold text-xs transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M1 pkg 4v6h6"></path>
                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                            </svg>
                            <span>Request Corrections</span>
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

            <!-- Audit Trail / Decision History Timeline Card -->
            <div class="bg-[#132238] rounded-2xl border border-[#1e3557] p-5 space-y-4 shadow-sm">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#8B9EB7] border-b border-[#1e3557] pb-2.5 flex items-center justify-between">
                    <span>Decision Audit Trail</span>
                    <span class="text-[10px] text-[#8B9EB7] font-normal">{{ $merchant->verificationReviews->count() }} logs</span>
                </h3>

                <div class="space-y-4">
                    @forelse($merchant->verificationReviews->sortByDesc('created_at') as $review)
                        <div class="relative pl-5 border-l-2 border-[#1e3557] space-y-1 text-xs">
                            <div class="absolute -left-[5px] top-1 w-2 h-2 rounded-full {{ $review->decision === 'approved' ? 'bg-[#34D399]' : ($review->decision === 'needs_changes' ? 'bg-[#E89269]' : 'bg-[#f87171]') }}"></div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-white capitalize">{{ str_replace('_', ' ', $review->decision) }}</span>
                                <span class="text-[10px] text-[#8B9EB7]">{{ $review->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="text-[11px] text-[#8B9EB7]">
                                By: <strong class="text-[#E2EAF4] font-normal">{{ $review->reviewer?->name ?? 'Administrator' }}</strong>
                            </div>
                            @if($review->reason)
                                <p class="text-[11px] text-[#E2EAF4] bg-[#0a1424] p-2 rounded-lg border border-[#1e3557] mt-1 italic">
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

