@extends('admin.layouts.app')

@section('title', __('admin.nav.work_queue'))

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ __('admin.nav.work_queue') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.work_queue') }}
                @if($counts['all'] > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E89725] text-[#0E1B2E]">
                        {{ $counts['all'] }}
                    </span>
                @endif
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'طابور المهام التشغيلية الموحد بحسب أولوية اتفاقية مستوى الخدمة (SLA).' : 'Central operations queue prioritized by operational SLA and urgency.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#132238] border border-[#1e3557] text-xs text-[#8B9EB7]">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                {{ app()->getLocale() === 'ar' ? 'نظام التحكيم متصل' : 'Queue Engine Live' }}
            </span>
        </div>
    </div>

    <!-- Tabs Navigation -->
    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    @endphp
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-sm">
        <a href="{{ route($lp.'admin.work_queue.index', ['tab' => 'all']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $tab === 'all' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'الكل' : 'All Tasks' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $tab === 'all' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['all'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.work_queue.index', ['tab' => 'kyc']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $tab === 'kyc' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'توثيق المتاجر (KYC)' : 'Merchant KYC' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $tab === 'kyc' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['kyc'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.work_queue.index', ['tab' => 'listings']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $tab === 'listings' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'مراجعة عروض الأسعار' : 'Listing Offers' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $tab === 'listings' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['listings'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.work_queue.index', ['tab' => 'proposals']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $tab === 'proposals' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'مقترحات الكتالوج' : 'Catalog Proposals' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $tab === 'proposals' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['proposals'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.work_queue.index', ['tab' => 'refunds']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $tab === 'refunds' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'طلبات الاسترداد' : 'Refund Disputes' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $tab === 'refunds' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['refunds'] }}</span>
        </a>
    </div>

    <!-- Filters & Sorting Bar -->
    <form method="GET" action="{{ route($lp.'admin.work_queue.index') }}" class="flex flex-wrap items-center gap-3 p-3 rounded-xl bg-[#132238] border border-[#1e3557] text-xs">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="{{ app()->getLocale() === 'ar' ? 'بحث بالاسم، الطلب، أو GTIN...' : 'Search name, order #, or GTIN...' }}"
               class="flex-1 min-w-[200px] py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
        <select name="priority" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
            <option value="all" @selected($priority === 'all')>{{ app()->getLocale() === 'ar' ? 'كل الأولويات' : 'All Priorities' }}</option>
            <option value="high" @selected($priority === 'high')>{{ app()->getLocale() === 'ar' ? 'أولوية عالية (>24 ساعة)' : 'High SLA (>24h)' }}</option>
            <option value="normal" @selected($priority === 'normal')>{{ app()->getLocale() === 'ar' ? 'عادي (≤24 ساعة)' : 'Normal (≤24h)' }}</option>
        </select>
        <select name="sort" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
            <option value="oldest" @selected($sort === 'oldest')>{{ app()->getLocale() === 'ar' ? 'الأقدم أولاً (SLA)' : 'Oldest First (SLA)' }}</option>
            <option value="newest" @selected($sort === 'newest')>{{ app()->getLocale() === 'ar' ? 'الأحدث أولاً' : 'Newest First' }}</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold hover:bg-[#d77a0a] transition">
            {{ app()->getLocale() === 'ar' ? 'تصفية' : 'Filter' }}
        </button>
    </form>

    <!-- Queue Items List -->
    <div class="space-y-4">
        @if($counts['all'] === 0)
            <div class="p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557]">
                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-[#1e3557] text-emerald-400 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-white mb-1">{{ app()->getLocale() === 'ar' ? 'طابور العمل خالٍ تماماً!' : 'Work Queue is Clear!' }}</h3>
                <p class="text-sm text-[#8B9EB7] max-w-md mx-auto">{{ app()->getLocale() === 'ar' ? 'تمت مراجعة جميع ملفات التوثيق والعروض والمقترحات والنزاعات بنجاح.' : 'All merchant verifications, listing offers, catalog proposals, and refunds have been processed.' }}</p>
            </div>
        @else
            <!-- 1. Merchant KYC Items -->
            @if(in_array($tab, ['all', 'kyc']))
                @foreach($pendingMerchants as $merchant)
                    <div class="p-4 sm:p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/40 transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-[#E89725] shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <path d="m9 12 2 2 4-4"></path>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs px-2 py-0.5 rounded font-bold bg-[#E89725]/10 text-[#E89725] border border-[#E89725]/30">
                                        {{ app()->getLocale() === 'ar' ? 'توثيق متجر' : 'Merchant KYC' }}
                                    </span>
                                    <span class="text-xs text-[#8B9EB7]">{{ $merchant->created_at->diffForHumans() }}</span>
                                </div>
                                <h3 class="text-base font-bold text-white mt-1">{{ $merchant->display_name }} ({{ $merchant->legal_name }})</h3>
                                <p class="text-xs text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'نوع النشاط:' : 'Business Type:' }} <span class="text-white">{{ $merchant->business_type }}</span> · {{ app()->getLocale() === 'ar' ? 'المسؤول:' : 'Owner:' }} <span class="text-white">{{ $merchant->members->first()?->user?->name ?? 'N/A' }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            <a href="{{ route($lp.'admin.merchants.verification.show', $merchant) }}"
                               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                                {{ app()->getLocale() === 'ar' ? 'فحص ومراجعة المستندات' : 'Review Documents' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            @endif

            <!-- 2. Listing Offers Items -->
            @if(in_array($tab, ['all', 'listings']))
                @foreach($pendingListings as $listing)
                    <div class="p-4 sm:p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/40 transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-blue-400 shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                    <line x1="7" x2="7.01" y1="7" y2="7"></line>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs px-2 py-0.5 rounded font-bold bg-blue-500/10 text-blue-400 border border-blue-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'مراجعة عرض سعر' : 'Listing Offer' }}
                                    </span>
                                    <span class="text-xs text-[#8B9EB7]">{{ $listing->created_at->diffForHumans() }}</span>
                                </div>
                                <h3 class="text-base font-bold text-white mt-1">
                                    {{ app()->getLocale() === 'ar' ? ($listing->variant?->product?->name_ar ?? 'منتج غير محدد') : ($listing->variant?->product?->name_en ?? $listing->variant?->product?->name_ar ?? 'Product') }}
                                </h3>
                                <p class="text-xs text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'المتجر:' : 'Store:' }} <span class="text-white">{{ $listing->store?->name_ar ?? $listing->merchant?->display_name }}</span> · {{ app()->getLocale() === 'ar' ? 'السعر المقترح:' : 'Price:' }} <span class="text-[#E89725] font-bold">{{ number_format($listing->price, 2) }} {{ $listing->currency }}</span> · {{ app()->getLocale() === 'ar' ? 'المخزون:' : 'Stock:' }} <span class="text-white">{{ $listing->stock_quantity }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            <a href="{{ route($lp.'admin.products.approval.show', $listing) }}"
                               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                {{ app()->getLocale() === 'ar' ? 'مقارنة وقرار المراجعة' : 'Review & Decide' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            @endif

            <!-- 3. Catalog Proposals Items -->
            @if(in_array($tab, ['all', 'proposals']))
                @foreach($pendingProposals as $proposal)
                    <div class="p-4 sm:p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/40 transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-purple-400 shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs px-2 py-0.5 rounded font-bold bg-purple-500/10 text-purple-400 border border-purple-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'مقترح إضافة منتج للكتالوج' : 'Catalog Proposal' }}
                                    </span>
                                    <span class="text-xs text-[#8B9EB7]">{{ $proposal->created_at->diffForHumans() }}</span>
                                </div>
                                <h3 class="text-base font-bold text-white mt-1">{{ $proposal->name_ar }}</h3>
                                <p class="text-xs text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'التاجر المقترح:' : 'Proposing Merchant:' }} <span class="text-white">{{ $proposal->merchant?->display_name }}</span> · {{ app()->getLocale() === 'ar' ? 'الماركة:' : 'Brand:' }} <span class="text-white">{{ $proposal->brand?->name ?? $proposal->brand_name ?? 'N/A' }}</span> · {{ app()->getLocale() === 'ar' ? 'الباركود المقترح:' : 'GTIN:' }} <span class="font-mono text-white">{{ $proposal->suggested_gtin ?? 'N/A' }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            <a href="{{ route($lp.'admin.catalog_proposals.index') }}"
                               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                {{ app()->getLocale() === 'ar' ? 'فحص المقترح والدمج' : 'Inspect & Merge' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            @endif

            <!-- 4. Refund Disputes Items -->
            @if(in_array($tab, ['all', 'refunds']))
                @foreach($pendingRefunds as $refund)
                    <div class="p-4 sm:p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/40 transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-rose-400 shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                                    <polyline points="1 4 1 10 7 10"></polyline>
                                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs px-2 py-0.5 rounded font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'طلب استرداد / نزاع' : 'Refund Dispute' }}
                                    </span>
                                    <span class="text-xs text-[#8B9EB7]">{{ $refund->created_at->diffForHumans() }}</span>
                                </div>
                                <h3 class="text-base font-bold text-white mt-1">{{ app()->getLocale() === 'ar' ? 'نزاع على طلب بقيمة:' : 'Dispute on order amount:' }} {{ number_format($refund->amount, 2) }} EGP</h3>
                                <p class="text-xs text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'العميل:' : 'Customer:' }} <span class="text-white">{{ $refund->customer?->name }}</span> · {{ app()->getLocale() === 'ar' ? 'المتجر:' : 'Merchant:' }} <span class="text-white">{{ $refund->merchant?->display_name }}</span> · {{ app()->getLocale() === 'ar' ? 'السبب:' : 'Reason:' }} <span class="text-rose-300">{{ $refund->reason }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            <a href="{{ route($lp.'admin.refunds.index') }}"
                               class="px-4 py-2 rounded-xl font-bold text-xs bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/40 transition">
                                {{ app()->getLocale() === 'ar' ? 'فحص أدلة النزاع' : 'Review Evidence' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            @endif
        @endif
    </div>
</div>
@endsection

