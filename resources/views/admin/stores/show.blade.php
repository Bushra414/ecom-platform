@extends('admin.layouts.app')

@section('title', $store->name)

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <a href="{{ route($lp.'admin.stores.index') }}" class="text-xs text-[#E89725] hover:underline">← Back to Stores</a>
        <h1 class="text-2xl font-bold text-white mt-1">{{ $store->name }}</h1>
        <p class="text-xs text-[#8B9EB7]">Merchant: {{ $store->merchant?->display_name }} · District: {{ $store->market?->name ?? '—' }} · Status: {{ $store->status?->value }}</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <form method="POST" action="{{ route($lp.'admin.stores.suspend', $store) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
            @csrf
            <h3 class="font-bold text-rose-400">Suspend Store</h3>
            <input type="text" name="reason" required placeholder="Mandatory suspension reason..." class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <label class="flex items-center gap-2 text-white"><input type="checkbox" name="disable_listings" value="1"> Also pause active listings</label>
            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500/20 text-rose-300 border border-rose-500/40 font-bold">Suspend Store</button>
        </form>
        <form method="POST" action="{{ route($lp.'admin.stores.disable-listings', $store) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
            @csrf
            <h3 class="font-bold text-amber-400">Pause All Store Listings</h3>
            <input type="text" name="reason" required placeholder="Reason for pausing listings..." class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/40 font-bold">Pause Listings</button>
        </form>
        <form method="POST" action="{{ route($lp.'admin.stores.reactivate', $store) }}" class="p-4 rounded-xl bg-[#132238] border border-[#1e3557] space-y-2">
            @csrf
            <h3 class="font-bold text-emerald-400">Reactivate Store</h3>
            <input type="text" name="reason" placeholder="Reactivation note (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 text-[#0E1B2E] font-bold">Reactivate Store</button>
        </form>
    </div>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Product</th><th class="p-3">Price</th><th class="p-3">Stock</th><th class="p-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($listings as $l)
                    <tr>
                        <td class="p-3 text-white">{{ $l->variant?->product?->name ?? 'Listing #'.$l->id }}</td>
                        <td class="p-3 font-mono text-white">{{ number_format($l->price, 2) }} EGP</td>
                        <td class="p-3 font-mono text-white">{{ $l->stock_quantity }}</td>
                        <td class="p-3 text-[#E89725]">{{ $l->status?->value }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-[#8B9EB7]">No listings for this store.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $listings->links() }}</div>
</div>
@endsection
