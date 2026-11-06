@extends('admin.layouts.app')

@section('title', __('admin.nav.catalog_proposals'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ __('admin.nav.catalog_proposals') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.catalog_proposals') }}
                @if($counts['pending'] > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E89725] text-[#0E1B2E]">
                        {{ $counts['pending'] }}
                    </span>
                @endif
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'مقترحات المنتجات الجديدة المقدمة من التجار عند عدم العثور عليها في الكتالوج الموحد.' : 'Merchant-submitted new canonical product requests when barcode or model is not found in the catalog.' }}
            </p>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    @php
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    @endphp
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-sm">
        <a href="{{ route($lp.'admin.catalog_proposals.index', ['status' => 'all']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === 'all' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'الكل' : 'All Proposals' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === 'all' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['all'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.catalog_proposals.index', ['status' => 'pending']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === 'pending' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending Review' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === 'pending' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['pending'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.catalog_proposals.index', ['status' => 'approved']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === 'approved' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'تمت الموافقة' : 'Approved' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === 'approved' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['approved'] }}</span>
        </a>

        <a href="{{ route($lp.'admin.catalog_proposals.index', ['status' => 'rejected']) }}"
           class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === 'rejected' ? 'bg-[#E89725] text-[#0E1B2E] font-bold shadow-sm' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
            <span>{{ app()->getLocale() === 'ar' ? 'مرفوضة' : 'Rejected' }}</span>
            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === 'rejected' ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts['rejected'] }}</span>
        </a>
    </div>

    <!-- Proposals List -->
    <div class="space-y-4">
        @forelse($proposals as $proposal)
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/40 transition flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-bold
                            {{ $proposal->status === 'approved' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($proposal->status === 'pending' ? 'bg-[#E89725]/10 text-[#E89725] border border-[#E89725]/30' : 'bg-rose-500/10 text-rose-400 border border-rose-500/30') }}">
                            {{ $proposal->status }}
                        </span>

                        <span class="text-xs text-[#8B9EB7]">{{ $proposal->created_at->diffForHumans() }}</span>

                        <span class="text-xs text-[#5D7290] font-mono">GTIN: {{ $proposal->suggested_gtin ?? 'N/A' }}</span>
                    </div>

                    <h3 class="text-base font-bold text-white">{{ $proposal->name_ar }}</h3>
                    @if($proposal->name_en)
                        <p class="text-xs text-[#8B9EB7]">{{ $proposal->name_en }}</p>
                    @endif

                    <div class="flex items-center gap-4 text-xs text-[#8B9EB7] pt-1">
                        <span>{{ app()->getLocale() === 'ar' ? 'التاجر:' : 'Merchant:' }} <strong class="text-white">{{ $proposal->merchant?->display_name }}</strong></span>
                        <span>{{ app()->getLocale() === 'ar' ? 'الماركة:' : 'Brand:' }} <strong class="text-white">{{ $proposal->brand?->name ?? $proposal->brand_name ?? 'N/A' }}</strong></span>
                        <span>{{ app()->getLocale() === 'ar' ? 'الموديل:' : 'Model:' }} <strong class="text-white">{{ $proposal->model ?? 'N/A' }}</strong></span>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end md:self-center shrink-0">
                    <button type="button" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                        {{ app()->getLocale() === 'ar' ? 'اعتماد كمنتج قياسي' : 'Approve as Canonical' }}
                    </button>
                    <button type="button" class="px-3 py-2 rounded-xl text-xs font-bold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                        {{ app()->getLocale() === 'ar' ? 'دمج مع موجود' : 'Merge Duplicate' }}
                    </button>
                </div>
            </div>
        @empty
            <div class="p-12 text-center rounded-2xl bg-[#132238] border border-[#1e3557]">
                <p class="text-sm text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'لا توجد مقترحات منتجات في هذا التبويب.' : 'No catalog proposals in this view.' }}</p>
            </div>
        @endforelse
    </div>

    @if($proposals->hasPages())
        <div class="mt-4">
            {{ $proposals->links() }}
        </div>
    @endif
</div>
@endsection

