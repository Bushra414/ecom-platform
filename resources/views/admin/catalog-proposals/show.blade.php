@extends('admin.layouts.app')

@section('title', $proposal->name_en ?: $proposal->name_ar)

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route($lp.'admin.catalog_proposals.index') }}" class="text-xs text-[#E89725] hover:underline">← Back to Proposals</a>
            <h1 class="text-2xl font-bold text-white mt-1">{{ $proposal->name_ar }}</h1>
            @if($proposal->name_en)
                <p class="text-sm text-[#8B9EB7]">{{ $proposal->name_en }}</p>
            @endif
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#132238] border border-[#1e3557] text-[#E89725]">{{ strtoupper($proposal->status) }}</span>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Proposal Details & Specs -->
        <div class="lg:col-span-2 space-y-5">
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-2">Proposed Product Details</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div><span class="text-[#8B9EB7] block">Merchant</span><span class="text-white font-semibold">{{ $proposal->merchant?->display_name }}</span></div>
                    <div><span class="text-[#8B9EB7] block">Store</span><span class="text-white font-semibold">{{ $proposal->store?->name ?? '—' }}</span></div>
                    <div><span class="text-[#8B9EB7] block">Suggested Brand</span><span class="text-white font-semibold">{{ $proposal->brand?->name ?? $proposal->brand_name ?? '—' }}</span></div>
                    <div><span class="text-[#8B9EB7] block">GTIN / Model</span><span class="text-white font-mono">{{ $proposal->suggested_gtin ?? '—' }} / {{ $proposal->model ?? '—' }}</span></div>
                </div>

                @if(!empty($proposal->specifications))
                    <div>
                        <h3 class="text-xs font-bold text-[#8B9EB7] mb-2">Proposed Specifications</h3>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            @foreach($proposal->specifications as $k => $v)
                                <div class="p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557]">
                                    <span class="text-[#8B9EB7]">{{ $k }}:</span> <span class="text-white font-medium">{{ is_array($v) ? json_encode($v) : $v }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Possible Canonical Matches -->
            <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3">
                <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-2">Possible Canonical Product Matches</h2>
                @forelse($possibleMatches as $match)
                    <form method="POST" action="{{ route($lp.'admin.catalog_proposals.match-existing', $proposal) }}" class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-between gap-4 text-xs">
                        @csrf
                        <input type="hidden" name="canonical_product_id" value="{{ $match->id }}">
                        <div>
                            <div class="font-bold text-white">{{ $match->name_en ?: $match->name_ar }}</div>
                            <div class="text-[#8B9EB7]">Brand: {{ $match->brand?->name ?? '—' }} · Model: {{ $match->model ?? '—' }} · Variants: {{ $match->variants->count() }}</div>
                        </div>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 font-bold hover:bg-emerald-500/30">
                            Match This Product
                        </button>
                    </form>
                @empty
                    <p class="text-xs text-[#8B9EB7]">No close canonical matches found by GTIN, model, or title.</p>
                @endforelse
            </div>
        </div>

        <!-- Actions Panel -->
        <div class="space-y-5">
            <!-- A. Approve as New Canonical Product -->
            <form method="POST" action="{{ route($lp.'admin.catalog_proposals.approve-new', $proposal) }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
                @csrf
                <h3 class="text-sm font-bold text-emerald-400">Approve as New Canonical Product</h3>
                <input type="text" name="name_ar" value="{{ $proposal->name_ar }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white" placeholder="Arabic Name">
                <input type="text" name="name_en" value="{{ $proposal->name_en }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white" placeholder="English Name">
                <select name="brand_id" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    <option value="">Auto-detect / Keep Brand</option>
                    @foreach($brands as $b)
                        <option value="{{ $b->id }}" @selected($proposal->brand_id === $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
                <select name="category_id" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected($proposal->category_id === $c->id)>{{ $c->name_en ?: $c->name_ar }}</option>
                    @endforeach
                </select>
                <textarea name="admin_notes" rows="2" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white" placeholder="Admin notes (optional)"></textarea>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold hover:bg-emerald-400">Approve & Create Canonical</button>
            </form>

            <!-- D. Reject / Request Modification -->
            <form method="POST" action="{{ route($lp.'admin.catalog_proposals.reject', $proposal) }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
                @csrf
                <h3 class="text-sm font-bold text-rose-400">Reject or Request Modification</h3>
                <select name="decision" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    <option value="rejected">Reject Proposal</option>
                    <option value="needs_modification">Needs Modification</option>
                </select>
                <textarea name="rejection_reason" required rows="3" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white" placeholder="Required reason for merchant..."></textarea>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/40 font-bold hover:bg-rose-500/30">Submit Decision</button>
            </form>
        </div>
    </div>
</div>
@endsection
