@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إعدادات مطابقة مناديب التوصيل' : 'Driver Proximity Matching Config')

@section('content')
<div class="space-y-6">
    <!-- Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs flex items-center justify-between">
            <span>{{ session('success') }}</span>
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
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.overview') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'عمليات التوصيل' : 'Delivery' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'محرك المطابقة' : 'Driver Matching' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'إعدادات محرك مطابقة القرب الجغرافي' : 'Proximity Matching Configurations' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'ضبط نطاقات البحث المبدئي وحلقات التوسع والحد الأقصى للمسافة وعدد المرشحين المؤهلين لكل طلب.' : 'Configure initial search radius, concentric expansion intervals, batch sizes, and eligibility.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.preview') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-2">
                <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <circle cx="12" cy="12" r="6"></circle>
                    <circle cx="12" cy="12" r="2"></circle>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'محاكاة المطابقة' : 'Matching Preview' }}</span>
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.create') }}"
               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة إعداد مطابقة' : 'New Matching Config' }}</span>
            </a>
        </div>
    </div>

    <!-- Matching Configurations Table -->
    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] bg-[#0a1424] border-b border-[#1e3557]">
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'اسم الإعداد' : 'Config Name' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'النطاق المبدئي' : 'Initial Radius' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'خطوة التوسع' : 'Expansion Step' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'أقصى نطاق' : 'Max Radius' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المرشحين / دفعة' : 'Batch Size' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'صلاحية GPS (دقيقة)' : 'Max GPS Age' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th class="py-3 px-4 font-semibold text-center">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($configs as $cfg)
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3.5 px-4 font-bold text-white">
                                {{ $cfg->name }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->initial_radius_km }} كم
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                +{{ $cfg->radius_expansion_km }} كم
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#E89725]">
                                {{ $cfg->max_radius_km }} كم
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->max_drivers_per_batch }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->max_location_age_minutes }} دقيقة
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $cfg->is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-[#0a1424] text-[#8B9EB7]' }}">
                                    {{ $cfg->is_active ? (app()->getLocale() === 'ar' ? 'نشط ومعتمد' : 'Active') : (app()->getLocale() === 'ar' ? 'أرشيف' : 'Inactive') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.edit', $cfg) }}"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                    @if(! $cfg->is_active)
                                        <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.set-active', $cfg) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-emerald-400 hover:bg-emerald-500/10 transition">
                                                {{ app()->getLocale() === 'ar' ? 'تفعيل' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم إنشاء أي إعدادات مطابقة بعد.' : 'No matching configs configured yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

