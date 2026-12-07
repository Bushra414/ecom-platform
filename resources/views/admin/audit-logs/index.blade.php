@extends('admin.layouts.app')

@section('title', 'Administrative Audit Logs')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'سجل تدقيق الإدارة' : 'Administrative Audit Logs' }}</h1>
        <p class="text-xs text-[#8B9EB7]">Immutable, append-only trail of sensitive administrative actions.</p>
    </div>

    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-2 p-4 rounded-xl bg-[#132238] border border-[#1e3557] text-xs">
        <input type="text" name="action" value="{{ $action }}" placeholder="Action (e.g. settlement.approved)" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <input type="text" name="search" value="{{ $search }}" placeholder="Reason or Reference ID..." class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
        <button type="submit" class="py-2 px-4 rounded-lg bg-[#E89725] text-[#0E1B2E] font-bold">Filter</button>
    </form>

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Time</th><th class="p-3">Admin</th><th class="p-3">Action</th><th class="p-3">Target / Ref</th><th class="p-3">Reason</th><th class="p-3">Changes</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @forelse($logs as $log)
                    <tr>
                        <td class="p-3 font-mono text-[#8B9EB7] whitespace-nowrap">{{ $log->created_at?->toDateTimeString() }}</td>
                        <td class="p-3 text-white">{{ $log->admin?->name ?? 'System' }}</td>
                        <td class="p-3 font-mono text-[#E89725]">{{ $log->action }}</td>
                        <td class="p-3 font-mono text-[#8B9EB7]">{{ $log->reference_id ?? $log->auditable_id }}</td>
                        <td class="p-3 text-white">{{ $log->reason ?? '—' }}</td>
                        <td class="p-3 font-mono text-[11px] text-[#8B9EB7]">{{ $log->new_values ? json_encode($log->new_values) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-[#8B9EB7]">No audit logs recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $logs->links() }}</div>
</div>
@endsection
