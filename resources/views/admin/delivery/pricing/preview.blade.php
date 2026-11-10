@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'حاسبة ومعاينة تسعير التوصيل' : 'Delivery Pricing Simulator')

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
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'إعدادات التسعير' : 'Pricing' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'المعاينة والحاسبة' : 'Calculator' }}</span>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'حاسبة ومعاينة تسعير التوصيل التقديري' : 'Delivery Price Estimation Calculator' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'محاكاة واختبار معادلة تسعير التوصيل لأي مسافة أو فئة مركبة مع فحص عناصر التكلفة.' : 'Simulate and test price calculation with transparent line-item breakdown.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'إعدادات التسعير' : 'Pricing Settings' }}
        </a>
    </div>

    <!-- Calculation Input Bar -->
    <form method="GET" class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
        <h2 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
            {{ app()->getLocale() === 'ar' ? 'معايير رحلة التوصيل التجريبية' : 'Test Delivery Trip Parameters' }}
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'إعدادات التسعير المستخدمة' : 'Pricing Config' }}</label>
                <select name="pricing_config_id" class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                    @foreach($configs as $cfg)
                        <option value="{{ $cfg->id }}" {{ ($selectedConfig?->id == $cfg->id) ? 'selected' : '' }}>
                            {{ $cfg->name }} ({{ $cfg->fuel_type->label() }}) {{ $cfg->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'فئة المركبة' : 'Vehicle Category' }}</label>
                <select name="vehicle_type_id" class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}" {{ ($selectedVehicleType?->id == $vt->id) ? 'selected' : '' }}>
                            {{ $vt->name }} ({{ $vt->fuel_type->label() }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مسافة المسار (كم)' : 'Route Distance (km)' }}</label>
                <input type="number" step="0.1" name="distance_km" value="{{ $distanceKm }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مدة الرحلة التقديرية (دقيقة)' : 'Duration (minutes)' }}</label>
                <input type="number" step="0.5" name="duration_minutes" value="{{ $durationMinutes }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'حساب ومحاكاة التسعير' : 'Calculate & Simulate Price' }}
            </button>
        </div>
    </form>

    <!-- Calculation Breakdown Result -->
    @if($estimate)
        @php
            $b = $estimate->breakdown_json;
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Final Price Hero -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#E89725]/40 flex flex-col justify-between space-y-4">
                <div>
                    <span class="text-xs font-semibold text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'سعر التوصيل المقترح النهائي' : 'Suggested Delivery Price' }}</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-4xl font-extrabold text-[#E89725] font-mono">{{ number_format($estimate->suggested_price, 2) }}</span>
                        <span class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'جنيه مصري' : 'EGP' }}</span>
                    </div>

                    @if($b['clamping']['applied_clamping'] === 'min')
                        <div class="mt-3 p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs">
                            {{ app()->getLocale() === 'ar' ? 'تم تطبيق الحد الأدنى لسعر التوصيل (' . $b['clamping']['min_price'] . ' ج.م) لأن القيمة المحسوبة (' . $b['raw_calculated_price'] . ' ج.م) أقل منه.' : 'Clamped to minimum threshold (' . $b['clamping']['min_price'] . ' EGP).' }}
                        </div>
                    @elseif($b['clamping']['applied_clamping'] === 'max')
                        <div class="mt-3 p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs">
                            {{ app()->getLocale() === 'ar' ? 'تم تحديد السقف الأقصى لسعر التوصيل (' . $b['clamping']['max_price'] . ' ج.م).' : 'Clamped to maximum threshold (' . $b['clamping']['max_price'] . ' EGP).' }}
                        </div>
                    @else
                        <div class="mt-3 p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
                            {{ app()->getLocale() === 'ar' ? 'تسعير قياسي بدون تطبيق حدود قصوى أو دنيا.' : 'Calculated within standard bounds.' }}
                        </div>
                    @endif
                </div>

                <div class="pt-4 border-t border-[#1e3557] text-xs space-y-1 text-[#8B9EB7]">
                    <div class="flex justify-between">
                        <span>المسافة المعتمدة:</span>
                        <span class="font-mono text-white">{{ $estimate->route_distance_km }} كم</span>
                    </div>
                    <div class="flex justify-between">
                        <span>المدة المقدرة:</span>
                        <span class="font-mono text-white">{{ $estimate->route_duration_minutes }} دقيقة</span>
                    </div>
                    <div class="flex justify-between">
                        <span>فئة المركبة:</span>
                        <span class="text-white">{{ $selectedVehicleType->name }}</span>
                    </div>
                </div>
            </div>

            <!-- Line Items Breakdown -->
            <div class="md:col-span-2 p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                        <span>{{ app()->getLocale() === 'ar' ? 'تفصيل عناصر معادلة التسعير' : 'Cost Line-Items Breakdown' }}</span>
                    </span>
                    <span class="text-xs font-mono text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'المجموع المحسوب: ' : 'Calculated Sum: ' }}{{ number_format($b['raw_calculated_price'], 2) }} ج.م</span>
                </h2>

                <div class="space-y-2 text-xs">
                    <!-- Base Charge -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'أجر البداية الأساسي (Base Charge)' : 'Base Trip Charge' }}</span>
                            <span class="text-[11px] text-[#5D7290]">الأعلى بين أجر المركبة الأساسي ومحدد الإعداد</span>
                        </div>
                        <span class="font-mono font-bold text-white">{{ number_format($estimate->base_charge, 2) }} ج.م</span>
                    </div>

                    <!-- Fuel Cost -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'تكلفة استهلاك الوقود' : 'Fuel Cost' }}</span>
                            <span class="text-[11px] text-[#5D7290]">
                                {{ $b['distance_km'] }} كم × ({{ $b['rates']['fuel_price_per_liter'] }} ج.م × {{ $b['rates']['avg_consumption_per_100km'] }} لتر ÷ 100) = {{ $b['rates']['fuel_cost_per_km'] }} ج.م/كم
                            </span>
                        </div>
                        <span class="font-mono font-bold text-white">{{ number_format($estimate->fuel_cost, 2) }} ج.م</span>
                    </div>

                    <!-- Maintenance Cost -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'تكلفة صيانة واستهلاك المركبة' : 'Vehicle Maintenance' }}</span>
                            <span class="text-[11px] text-[#5D7290]">{{ $b['distance_km'] }} كم × {{ $b['rates']['maintenance_cost_per_km'] }} ج.م/كم</span>
                        </div>
                        <span class="font-mono font-bold text-white">{{ number_format($estimate->maintenance_cost, 2) }} ج.م</span>
                    </div>

                    <!-- Other Operating Cost -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'تكاليف تشغيل أخرى للمركبة' : 'Other Operating Costs' }}</span>
                            <span class="text-[11px] text-[#5D7290]">{{ $b['distance_km'] }} كم × {{ $b['rates']['other_operating_cost_per_km'] }} ج.م/كم</span>
                        </div>
                        <span class="font-mono font-bold text-white">{{ number_format($estimate->operating_cost, 2) }} ج.م</span>
                    </div>

                    <!-- Time Compensation -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'التعويض الزمني للرحلة' : 'Time Compensation' }}</span>
                            <span class="text-[11px] text-[#5D7290]">{{ $b['duration_minutes'] }} دقيقة × {{ $b['rates']['time_compensation_per_minute'] }} ج.م/دقيقة</span>
                        </div>
                        <span class="font-mono font-bold text-white">{{ number_format($estimate->time_compensation, 2) }} ج.م</span>
                    </div>

                    <!-- Handling Charge -->
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#0a1424] border border-[#1e3557]">
                        <div>
                            <span class="font-bold text-white block">{{ app()->getLocale() === 'ar' ? 'مصاريف المناولة والاستلام' : 'Merchant Pickup & Handling' }}</span>
                            <span class="text-[11px] text-[#5D7290]">استلام وتعبئة وتجهيز الشحنة</span>
                        </div>
                        <span class="font-mono font-bold text-white">{{ number_format($estimate->handling_charge, 2) }} ج.م</span>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

