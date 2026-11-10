@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'محاكاة ومعاينة مطابقة المناديب' : 'Driver Proximity Matching Simulation')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.overview') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'عمليات التوصيل' : 'Delivery' }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'محرك المطابقة' : 'Matching' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'المحاكاة والمعاينة' : 'Simulation' }}</span>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'محاكاة واختبار مطابقة المناديب بالقرب الجغرافي' : 'Driver Proximity Matching Simulator' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'اختبار خوارزمية العثور على أقرب المناديب المؤهلين بناءً على إحداثيات المتجر وحلقات التوسع الدائري.' : 'Test driver discovery algorithm using store coordinates and concentric expansion rings.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'إعدادات المطابقة' : 'Matching Configs' }}
        </a>
    </div>

    <!-- Parameters Form -->
    <form method="GET" class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h2 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
            {{ app()->getLocale() === 'ar' ? 'موقع المتجر أو نقطة الاستلام' : 'Merchant Pickup Location' }}
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اختيار سوق تجاري معروف' : 'Select Commercial Market' }}</label>
                <select name="market_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                    <option value="">{{ app()->getLocale() === 'ar' ? 'إحداثيات مخصصة...' : 'Custom Coordinates...' }}</option>
                    @foreach($markets as $market)
                        <option value="{{ $market->id }}" {{ request('market_id') == $market->id ? 'selected' : '' }}>
                            {{ app()->getLocale() === 'ar' ? $market->name_ar : ($market->name_en ?: $market->name_ar) }} ({{ $market->city?->name_ar }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'خط العرض (Latitude)' : 'Merchant Lat' }}</label>
                <input type="text" name="merchant_lat" value="{{ $merchantLat }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'خط الطول (Longitude)' : 'Merchant Lng' }}</label>
                <input type="text" name="merchant_lng" value="{{ $merchantLng }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الوزن المطلوب للشحنة (كجم)' : 'Package Weight (kg)' }}</label>
                <input type="number" step="0.5" name="required_weight_kg" value="{{ $requiredWeightKg }}" placeholder="اختياري (e.g. 15)"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
            </div>
        </div>

        <div class="flex items-center justify-between pt-2">
            <span class="text-xs text-[#5D7290]">
                {{ app()->getLocale() === 'ar' ? 'الإعداد النشط: ' : 'Active Config: ' }}
                <span class="text-white font-semibold">{{ $activeConfig?->name ?? 'Default' }}</span>
                (حلقات: {{ $activeConfig?->initial_radius_km ?? 3 }} كم ثم +{{ $activeConfig?->radius_expansion_km ?? 2 }} كم حتى {{ $activeConfig?->max_radius_km ?? 15 }} كم)
            </span>

            <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'تشغيل المحاكاة' : 'Run Simulation' }}
            </button>
        </div>
    </form>

    <!-- Results Table -->
    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="p-4 bg-[#0a1424] border-b border-[#1e3557] flex items-center justify-between">
            <h2 class="text-xs font-bold text-white flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>{{ app()->getLocale() === 'ar' ? 'المناديب المؤهلين الأقرب لنقطة الاستلام' : 'Eligible Drivers Ranked by Proximity' }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#182a45] text-[#8B9EB7]">{{ $matchedDrivers->count() }}</span>
            </h2>
            <span class="text-[11px] text-[#5D7290]">
                {{ app()->getLocale() === 'ar' ? 'المسافة تحسب لمعرفة المندوب الأقرب فقط ولا تدخل في تسعير العميل' : 'Driver-to-merchant distance is for discovery only, not customer pricing' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] border-b border-[#1e3557]">
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Rank' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المندوب' : 'Driver' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المركبة المعتمدة' : 'Verified Vehicle' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'المسافة إلى المتجر' : 'Distance' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'وقت الوصول المقدر' : 'Arrival Time' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'حلقة التوسع (Expansion Ring)' : 'Expansion Ring' }}</th>
                        <th class="py-3 px-4 font-semibold text-center">{{ app()->getLocale() === 'ar' ? 'الملف' : 'Profile' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($matchedDrivers as $index => $candidate)
                        @php
                            $d = $candidate['driver'];
                            $v = $candidate['vehicle'];
                        @endphp
                        <tr class="hover:bg-[#182a45]/40 transition text-[#8B9EB7]">
                            <td class="py-3.5 px-4 font-mono font-bold text-white">
                                #{{ $index + 1 }}
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $d) }}" class="font-bold text-white hover:text-[#E89725] transition block">
                                    {{ app()->getLocale() === 'ar' ? $d->name_ar : ($d->name_en ?: $d->name_ar) }}
                                </a>
                                <span class="font-mono text-[11px] text-[#5D7290]">{{ $d->phone }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($v)
                                    <span class="text-white block font-semibold">{{ $v->make }} {{ $v->model }}</span>
                                    <span class="font-mono text-[11px] text-[#5D7290]">{{ $v->plate_number }} ({{ $v->vehicleType?->name }})</span>
                                @else
                                    <span class="text-[#5D7290]">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#E89725]">
                                {{ $candidate['distance_km'] }} كم
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                ~{{ $candidate['estimated_duration_minutes'] }} دقيقة
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $candidate['ring'] === 1 ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : ($candidate['ring'] === 2 ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'bg-amber-500/10 text-amber-400 border border-amber-500/30') }}">
                                    الحلقة {{ $candidate['ring'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.show', $d) }}"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                    {{ app()->getLocale() === 'ar' ? 'عرض' : 'View' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم العثور على مناديب مؤهلين ضمن نطاق البحث المحدد.' : 'No eligible drivers found within search radius.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

