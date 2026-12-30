@extends('admin.layouts.app')

@section('title', __('admin.nav.catalog_proposals'))

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ __('admin.nav.catalog_proposals') }}
                @if($counts['pending'] > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E89725] text-[#0E1B2E]">{{ $counts['pending'] }}</span>
                @endif
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">{{ app()->getLocale() === 'ar' ? 'مراجعة مقترحات المنتجات والربط بالكتالوج الموحد ودمج التكرارات.' : 'Review merchant product proposals, match canonical items, and merge duplicates.' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route($lp.'admin.catalog_proposals.barcode-conflicts') }}" class="px-4 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-xs font-bold text-amber-300 transition">
                {{ app()->getLocale() === 'ar' ? 'تعارضات الباركود' : 'Barcode Conflicts' }}
            </a>
            <a href="{{ route($lp.'admin.catalog_proposals.bulk-imports') }}" class="px-4 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-xs font-bold text-sky-300 transition">
                {{ app()->getLocale() === 'ar' ? 'الإضافة بالجملة' : 'Bulk Imports' }}
            </a>
            <a href="{{ route($lp.'admin.catalog_proposals.merge') }}" class="px-4 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-xs font-bold text-[#E89725] transition">
                {{ app()->getLocale() === 'ar' ? 'دمج المنتجات المكررة' : 'Merge Duplicate Products' }}
            </a>
        </div>
    </div>

    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-3 overflow-x-auto text-sm">
        @foreach(['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'duplicate' => 'Duplicate', 'needs_modification' => 'Needs Mod', 'rejected' => 'Rejected'] as $key => $label)
            <a href="{{ route($lp.'admin.catalog_proposals.index', ['status' => $key]) }}"
               class="px-3.5 py-1.5 rounded-xl font-medium transition flex items-center gap-2 {{ $status === $key ? 'bg-[#E89725] text-[#0E1B2E] font-bold' : 'text-[#8B9EB7] hover:text-white hover:bg-[#132238]' }}">
                <span>{{ $label }}</span>
                <span class="text-xs px-1.5 py-0.5 rounded-full {{ $status === $key ? 'bg-[#0E1B2E] text-[#E89725]' : 'bg-[#1e3557] text-[#8B9EB7]' }}">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route($lp.'admin.catalog_proposals.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 p-4 rounded-xl bg-[#132238] border border-[#1e3557] text-xs">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search name, model, GTIN..." class="md:col-span-2 py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
        <select name="merchant_id" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <option value="">All Merchants</option>
            @foreach($merchants as $m)
                <option value="{{ $m->id }}" @selected((string)$merchantId === (string)$m->id)>{{ $m->display_name }}</option>
            @endforeach
        </select>
        <select name="category_id" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <option value="">All Categories</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected((string)$categoryId === (string)$c->id)>{{ $c->name_en ?: $c->name_ar }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <button type="submit" class="py-2 px-4 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold">Filter</button>
    </form>

    <div class="space-y-3">
        @forelse($proposals as $proposal)
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2 flex-wrap text-xs">
                        <span class="px-2.5 py-0.5 rounded-full font-bold bg-[#182a45] text-[#E89725] border border-[#1e3557]">{{ $proposal->status }}</span>
                        <span class="text-[#8B9EB7]">{{ $proposal->created_at->diffForHumans() }}</span>
                        <span class="text-[#5D7290] font-mono">GTIN: {{ $proposal->suggested_gtin ?? 'N/A' }}</span>
                    </div>
                    <h3 class="text-base font-bold text-white">{{ $proposal->name_ar }} @if($proposal->name_en) <span class="text-xs text-[#8B9EB7] font-normal">({{ $proposal->name_en }})</span> @endif</h3>
                    <p class="text-xs text-[#8B9EB7]">
                        Merchant: <span class="text-white">{{ $proposal->merchant?->display_name }}</span> ·
                        Category: <span class="text-white">{{ $proposal->category?->name_en ?? $proposal->category?->name_ar ?? '—' }}</span> ·
                        Brand: <span class="text-white">{{ $proposal->brand?->name ?? $proposal->brand_name ?? '—' }}</span>
                    </p>
                </div>
                <a href="{{ route($lp.'admin.catalog_proposals.show', $proposal) }}" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold text-xs hover:bg-[#d77a0a] transition shrink-0">
                    {{ app()->getLocale() === 'ar' ? 'مراجعة واتخاذ قرار' : 'Inspect & Decide' }}
                </a>
            </div>
        @empty
            <div class="p-10 text-center rounded-2xl bg-[#132238] border border-[#1e3557] text-sm text-[#8B9EB7]">
                No catalog proposals match the current filter.
            </div>
        @endforelse
    </div>

    <div>{{ $proposals->links() }}</div>
</div>
@endsection
