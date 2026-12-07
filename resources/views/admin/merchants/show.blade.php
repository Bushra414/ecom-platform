@extends('admin.layouts.app')

@section('title', $merchant->display_name)

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route($lp.'admin.merchants.index') }}" class="text-xs text-[#E89725] hover:underline">← Back to Merchants</a>
            <h1 class="text-2xl font-bold text-white mt-1">{{ $merchant->display_name }}</h1>
            <p class="text-xs text-[#8B9EB7]">{{ $merchant->legal_name }} · KYC: {{ $merchant->verification_status?->value }} · Status: {{ $merchant->status?->value }}</p>
        </div>
        <a href="{{ route($lp.'admin.merchants.verification.show', $merchant) }}" class="px-4 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-xs font-bold text-[#E89725]">KYC & Documents</a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Stores</span><span class="text-white font-mono font-bold">{{ $merchant->stores->count() }}</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Active / Total Listings</span><span class="text-white font-mono font-bold">{{ $activeListingsCount }} / {{ $listingsCount }}</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">Net Balance</span><span class="text-emerald-400 font-mono font-bold">{{ number_format($ledgerLatest?->running_balance_net ?? 0, 2) }} EGP</span></div>
        <div class="p-4 rounded-xl bg-[#132238] border border-[#1e3557]"><span class="text-[#8B9EB7] block">COD Debt</span><span class="text-amber-300 font-mono font-bold">{{ number_format($ledgerLatest?->running_balance_cod_debt ?? 0, 2) }} EGP</span></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <form method="POST" action="{{ route($lp.'admin.merchants.suspend', $merchant) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
            @csrf
            <h3 class="font-bold text-rose-400">Suspend Merchant</h3>
            <input type="text" name="reason" required placeholder="Mandatory suspension reason..." class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/40 font-bold">Suspend Merchant</button>
        </form>
        <form method="POST" action="{{ route($lp.'admin.merchants.reactivate', $merchant) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
            @csrf
            <h3 class="font-bold text-emerald-400">Reactivate Merchant</h3>
            <input type="text" name="reason" placeholder="Reactivation note (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Reactivate Merchant</button>
        </form>
    </div>

    <div class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
        <h3 class="font-bold text-white">Associated Stores</h3>
        @foreach($merchant->stores as $store)
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-between">
                <div><span class="text-white font-bold">{{ $store->name }}</span> · <span class="text-[#8B9EB7]">{{ $store->market?->name ?? 'No Market' }} · {{ $store->status?->value }}</span></div>
                <a href="{{ route($lp.'admin.stores.show', $store) }}" class="text-[#E89725] hover:underline font-bold">Manage Store →</a>
            </div>
        @endforeach
    </div>
</div>
@endsection
