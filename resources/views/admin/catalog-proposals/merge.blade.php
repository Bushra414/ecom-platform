@extends('admin.layouts.app')

@section('title', 'Merge Canonical Products')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <a href="{{ route($lp.'admin.catalog_proposals.index') }}" class="text-xs text-[#E89725] hover:underline">← Back to Catalog Proposals</a>
        <h1 class="text-2xl font-bold text-white mt-1">{{ app()->getLocale() === 'ar' ? 'دمج المنتجات الموحدة المكررة' : 'Merge Duplicate Canonical Products' }}</h1>
        <p class="text-xs text-[#8B9EB7]">Safely reassigns variants and merchant listings to the primary product while preserving historical order snapshots.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route($lp.'admin.catalog_proposals.merge.execute') }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-[#8B9EB7] mb-1">Primary Canonical Product (Keep)</label>
                <select name="primary_product_id" required class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">#{{ $p->id }} — {{ $p->name_en ?: $p->name_ar }} ({{ $p->variants->count() }} variants)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[#8B9EB7] mb-1">Duplicate Products (Merge Into Primary)</label>
                <select name="duplicate_ids[]" multiple required size="5" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">#{{ $p->id }} — {{ $p->name_en ?: $p->name_ar }} ({{ $p->brand?->name ?? 'No Brand' }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="block text-[#8B9EB7] mb-1">Merge Reason (Required for Audit Log)</label>
            <input type="text" name="reason" required class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white" placeholder="e.g. Duplicate Samsung Galaxy A55 entries">
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Execute Controlled Merge</button>
    </form>

    <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3">
        <h2 class="text-sm font-bold text-white">Recent Merge History</h2>
        <div class="space-y-2 text-xs">
            @forelse($mergeHistories as $h)
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] flex justify-between">
                    <div>
                        <span class="text-white font-semibold">Merged #{{ $h->merged_product_id }} → #{{ $h->primary_product_id }}</span>
                        <span class="text-[#8B9EB7] block">{{ $h->reason }} ({{ $h->reassigned_variants_count }} variants, {{ $h->reassigned_listings_count }} listings)</span>
                    </div>
                    <span class="text-[#5D7290]">{{ $h->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-[#8B9EB7]">No merge operations recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
