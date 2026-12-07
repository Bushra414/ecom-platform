@extends('admin.layouts.app')

@section('title', 'Merchants Oversight')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'إدارة التجار' : 'Merchants Directory' }}</h1>
            <p class="text-xs text-[#8B9EB7]">Complete merchant oversight, stores, verification, and suspension controls.</p>
        </div>
        <a href="{{ route($lp.'admin.stores.index') }}" class="px-4 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-xs font-bold text-[#E89725]">View All Stores →</a>
    </div>

    <form method="GET" class="flex gap-3 text-xs">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search merchant name..." class="flex-1 py-2 px-3 rounded-lg bg-[#132238] border border-[#1e3557] text-white">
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
                <tr><th class="p-3">Merchant</th><th class="p-3">KYC</th><th class="p-3">Status</th><th class="p-3">Stores</th><th class="p-3">Members</th><th class="p-3">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($merchants as $m)
                    <tr>
                        <td class="p-3 text-white font-semibold">{{ $m->display_name }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $m->verification_status?->value ?? $m->verification_status }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-[#0a1424] text-[#E89725]">{{ $m->status?->value ?? $m->status }}</span></td>
                        <td class="p-3 font-mono text-white">{{ $m->stores_count }}</td>
                        <td class="p-3 font-mono text-white">{{ $m->members_count }}</td>
                        <td class="p-3"><a href="{{ route($lp.'admin.merchants.show', $m) }}" class="text-[#E89725] hover:underline font-bold">Inspect →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-[#8B9EB7]">No merchants found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $merchants->links() }}</div>
</div>
@endsection
