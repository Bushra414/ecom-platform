@extends('admin.layouts.app')

@section('title', 'Administrator Management')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'إدارة المشرفين والصلاحيات' : 'Administrator & MFA Management' }}</h1>
            <p class="text-xs text-[#8B9EB7]">Manage administrative roles, granular permissions, and TOTP MFA status (ADMIN_MFA_ENABLED={{ config('admin.mfa_enabled') ? 'true' : 'false' }}).</p>
        </div>
        <a href="{{ route($lp.'admin.mfa.setup') }}" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold text-xs">Configure My TOTP MFA</a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#0a1424] text-[#8B9EB7]">
                <tr><th class="p-3">Administrator</th><th class="p-3">Email</th><th class="p-3">MFA</th><th class="p-3">Current Roles</th><th class="p-3">Update Role</th></tr>
            </thead>
            <tbody class="divide-y divide-[#1e3557]">
                @foreach($admins as $admin)
                    <tr>
                        <td class="p-3 text-white font-semibold">{{ $admin->name }}</td>
                        <td class="p-3 text-[#8B9EB7]">{{ $admin->email }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded {{ $admin->totp_enabled_at ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' }}">
                                {{ $admin->totp_enabled_at ? 'TOTP Active' : 'Not Set' }}
                            </span>
                        </td>
                        <td class="p-3 font-mono text-[#E89725]">{{ $admin->roles->pluck('name')->implode(', ') }}</td>
                        <td class="p-3">
                            <form method="POST" action="{{ route($lp.'admin.users.roles.update', $admin) }}" class="flex items-center gap-2">
                                @csrf
                                <select name="roles[]" class="py-1.5 px-2 rounded bg-[#0a1424] border border-[#1e3557] text-white">
                                    @foreach($roles as $role)
                                        <option value="{{ $role->name }}" @selected($admin->hasRole($role->name))>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="reason" required placeholder="Audit reason" class="py-1.5 px-2 rounded bg-[#0a1424] border border-[#1e3557] text-white">
                                <button type="submit" class="px-3 py-1.5 rounded bg-[#E89725] text-[#0E1B2E] font-bold">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
