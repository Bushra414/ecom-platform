@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة مناديب التوصيل' : 'Delivery Drivers')

@section('content')
<div class="space-y-6">
    <!-- Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'المناديب والأسطول' : 'Drivers & Fleet' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'إدارة مناديب التوصيل المستقلين' : 'Independent Drivers Management' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'تسجيل ومراجعة وتدقيق مستندات المناديب المستقلين ومركباتهم وحالات حساباتهم.' : 'Register, review, verify, and govern independent delivery drivers and vehicles.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.index') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-2">
                <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="1" y="3" width="15" height="13"></rect>
                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'فئات المركبات' : 'Vehicle Categories' }}</span>
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.create') }}"
               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'تسجيل مندوب جديد' : 'Register Driver' }}</span>
            </a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'إجمالي المناديب' : 'Total Drivers' }}</span>
            <span class="text-xl font-bold text-white">{{ $stats['total'] }}</span>
        </div>
        <div class="p-4 rounded-2xl bg-[#132238] border border-amber-500/20">
            <span class="text-xs text-amber-400 block mb-1">{{ app()->getLocale() === 'ar' ? 'قيد المراجعة والتوثيق' : 'Pending Verification' }}</span>
            <span class="text-xl font-bold text-amber-400">{{ $stats['pending'] }}</span>
        </div>
        <div class="p-4 rounded-2xl bg-[#132238] border border-emerald-500/20">
            <span class="text-xs text-emerald-400 block mb-1">{{ app()->getLocale() === 'ar' ? 'مناديب موثقين ومعتمدين' : 'Verified Active' }}</span>
            <span class="text-xl font-bold text-emerald-400">{{ $stats['verified'] }}</span>
        </div>
        <div class="p-4 rounded-2xl bg-[#132238] border border-rose-500/20">
            <span class="text-xs text-rose-400 block mb-1">{{ app()->getLocale() === 'ar' ? 'حسابات موقوفة' : 'Suspended' }}</span>
            <span class="text-xl font-bold text-rose-400">{{ $stats['suspended'] }}</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-col sm:flex-row items-center gap-3">
        <div class="relative flex-1 w-full">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'البحث بالاسم، رقم الهاتف، أو الرقم القومي...' : 'Search by name, phone, or national ID...' }}"
                   class="w-full pl-10 pr-4 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">
            <svg class="w-4 h-4 text-[#5D7290] absolute left-3.5 top-2.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </div>

        <select name="verification_status" class="w-full sm:w-44 py-2 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
            <option value="">{{ app()->getLocale() === 'ar' ? 'حالة التوثيق (الكل)' : 'All Verification' }}</option>
            <option value="pending" {{ request('verification_status') === 'pending' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending' }}</option>
            <option value="verified" {{ request('verification_status') === 'verified' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'موثق' : 'Verified' }}</option>
            <option value="rejected" {{ request('verification_status') === 'rejected' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'مرفوض' : 'Rejected' }}</option>
            <option value="suspended" {{ request('verification_status') === 'suspended' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'معلق' : 'Suspended' }}</option>
        </select>

        <select name="account_status" class="w-full sm:w-40 py-2 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
            <option value="">{{ app()->getLocale() === 'ar' ? 'حالة الحساب (الكل)' : 'All Account Status' }}</option>
            <option value="active" {{ request('account_status') === 'active' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}</option>
            <option value="suspended" {{ request('account_status') === 'suspended' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'موقوف' : 'Suspended' }}</option>
            <option value="deactivated" {{ request('account_status') === 'deactivated' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'معطل' : 'Deactivated' }}</option>
        </select>

        <button type="submit" class="w-full sm:w-auto px-5 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] text-white text-xs font-bold border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'تصفية' : 'Filter' }}
        </button>
    </form>

    <!-- Drivers Table -->
    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] bg-[#0a1424] border-b border-[#1e3557]">
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المندوب' : 'Driver' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الهاتف / الرقم القومي' : 'Phone / National ID' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'رقم الرخصة' : 'License No.' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المركبات المسجلة' : 'Vehicles' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'حالة التوثيق' : 'Verification' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'حالة الحساب' : 'Account' }}</th>
                        <th class="py-3 px-4 font-semibold text-center">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($drivers as $driver)
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3.5 px-4">
                                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $driver) }}" class="font-bold text-white hover:text-[#E89725] transition block">
                                    {{ app()->getLocale() === 'ar' ? $driver->name_ar : ($driver->name_en ?: $driver->name_ar) }}
                                </a>
                                <span class="font-mono text-[11px] text-[#5D7290]">{{ $driver->public_id }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-mono text-white block">{{ $driver->phone }}</span>
                                <span class="font-mono text-[11px] text-[#5D7290]">{{ $driver->national_id }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono">
                                {{ $driver->license_number }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($driver->vehicles->isNotEmpty())
                                    <span class="px-2 py-0.5 rounded-lg bg-[#0a1424] text-white border border-[#1e3557] font-semibold text-[11px]">
                                        {{ $driver->vehicles->count() }} مركبة
                                    </span>
                                @else
                                    <span class="text-[#5D7290] text-[11px]">بدون مركبة</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($driver->verification_status->value === 'verified')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'موثق' : 'Verified' }}
                                    </span>
                                @elseif($driver->verification_status->value === 'rejected')
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'مرفوض' : 'Rejected' }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                                        {{ app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($driver->account_status->value === 'active')
                                    <span class="text-xs text-emerald-400 font-semibold">{{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}</span>
                                @else
                                    <span class="text-xs text-rose-400 font-semibold">{{ app()->getLocale() === 'ar' ? 'موقوف' : 'Suspended' }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $driver) }}"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                        {{ app()->getLocale() === 'ar' ? 'الملف' : 'Profile' }}
                                    </a>
                                    <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.edit', $driver) }}"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لا يوجد مناديب مسجلين مطابقين لمعايير البحث.' : 'No drivers found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($drivers->hasPages())
        <div class="mt-4">
            {{ $drivers->links() }}
        </div>
    @endif
</div>
@endsection

