@extends('admin.layouts.app')

@section('title', 'Stores Oversight')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'إدارة المتاجر' : 'Stores Directory' }}</h1>
        <p class="text-xs text-[#8B9EB7]">Physical store oversight, commercial districts, listings, and suspension controls.</p>
    </div>

    <form method="GET" class="flex gap-3 text-xs">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search store name..." class="flex-1 py-2 px-3 rounded-lg bg-[#132238] border border-[#1e3557] text-white">
        <select name="status" class="py-2 px-3 rounded-lg bg-[#132238] border border-[#1e3557] text-white">
            <option value="all" @selected($status === 'all')>All Statuses</option>
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="suspended" @selected($status === 'suspended')>Suspended</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold">Filter</button>
    </form>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Store</th><th class="p-3">Merchant</th><th class="p-3">District</th><th class="p-3">Status</th><th class="p-3">Listings</th><th class="p-3">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($stores as $s)
                    <tr>
                        <td class="p-3 text-white font-semibold">{{ $s->name }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $s->merchant?->display_name }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $s->market?->name ?? '—' }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-[#0a1424] text-[#E89725]">{{ $s->status?->value }}</span></td>
                        <td class="p-3 font-mono text-white">{{ $s->listings_count }}</td>
                        <td class="p-3"><a href="{{ route($lp.'admin.stores.show', $s) }}" class="text-[#E89725] hover:underline font-bold">Manage →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-[#8B9EB7]">No stores found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $stores->links() }}</div>
</div>
@endsection
