@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'فئات المركبات وتكاليف التشغيل' : 'Vehicle Categories & Operating Costs')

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
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'عمليات التوصيل' : 'Delivery' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'فئات المركبات' : 'Vehicle Categories' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'فئات المركبات ومحددات التكلفة التشغيلية' : 'Vehicle Categories & Cost Profiles' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'تعريف فئات أسطول التوصيل (موتوسيكل، سيارة، تروسيكل، فان...) ومعدلات استهلاك الوقود والصيانة وحمولات الشحن.' : 'Define vehicle types, fuel consumption rates, maintenance costs, and payload capacities.' }}
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'قائمة المناديب' : 'Drivers List' }}
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.create') }}"
               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة فئة مركبة جديدة' : 'Add Vehicle Type' }}</span>
            </a>
        </div>
    </div>

    <!-- Vehicle Types Table -->
    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] bg-[#0a1424] border-b border-[#1e3557]">
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الفئة' : 'Category' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'نوع الوقود' : 'Fuel Type' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الاستهلاك (لكل 100 كم)' : 'Consumption (L/100km)' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'تكلفة صيانة/كم' : 'Maint./km' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'أقصى وزن (كجم)' : 'Max Weight' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'أجر البداية' : 'Base Pay' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المركبات المسجلة' : 'Fleet Count' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th class="py-3 px-4 font-semibold text-center">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($vehicleTypes as $type)
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-white block">
                                    {{ app()->getLocale() === 'ar' ? $type->name_ar : ($type->name_en ?: $type->name_ar) }}
                                </span>
                                @if($type->name_en && app()->getLocale() === 'ar')
                                    <span class="text-[11px] text-[#5D7290]">{{ $type->name_en }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#0a1424] text-white border border-[#1e3557]">
                                    {{ $type->fuel_type->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $type->avg_consumption_per_100km }} لتر
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $type->maintenance_cost_per_km }} ج.م
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $type->max_weight_kg }} كجم
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#E89725]">
                                {{ $type->base_compensation }} ج.م
                            </td>
                            <td class="py-3.5 px-4 font-mono">
                                {{ $type->vehicles_count }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $type->is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-[#0a1424] text-[#8B9EB7]' }}">
                                    {{ $type->is_active ? (app()->getLocale() === 'ar' ? 'نشطة' : 'Active') : (app()->getLocale() === 'ar' ? 'معطلة' : 'Inactive') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.edit', $type) }}"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.toggle-active', $type) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-1.5 rounded-lg text-xs font-medium text-[#8B9EB7] hover:text-white transition">
                                            {{ $type->is_active ? (app()->getLocale() === 'ar' ? 'تعطيل' : 'Disable') : (app()->getLocale() === 'ar' ? 'تفعيل' : 'Enable') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم تعريف أي فئات مركبات بعد.' : 'No vehicle categories configured yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

