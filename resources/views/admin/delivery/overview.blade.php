@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'نظرة عامة على عمليات التوصيل' : 'Delivery Operations Overview')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
                    {{ __('admin.nav.dashboard') }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'عمليات التوصيل' : 'Delivery' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'مركز إدارة عمليات التوصيل المفتوحة' : 'Open Delivery Operations' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'متابعة أسطول المناديب المستقلين، محددات التكلفة، محرك التسعير، ومطابقة القرب الجغرافي.' : 'Coordinate independent delivery drivers, vehicle cost profiles, pricing engine, and proximity matching.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.preview') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-2">
                <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'حاسبة تسعير التوصيل' : 'Pricing Calculator' }}</span>
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.preview') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-2">
                <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <circle cx="12" cy="12" r="6"></circle>
                    <circle cx="12" cy="12" r="2"></circle>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'محاكاة مطابقة المناديب' : 'Matching Preview' }}</span>
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.create') }}"
               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? '+ تسجيل مندوب' : '+ Register Driver' }}
            </a>
        </div>
    </div>

    <!-- Real Status Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/50 transition block">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'إجمالي المناديب المستقلين' : 'Total Registered Drivers' }}</span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-bold text-white">{{ $driverStats['total'] }}</span>
                <span class="text-xs text-emerald-400 font-semibold">{{ $driverStats['active'] }} نشط</span>
            </div>
        </a>

        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index', ['verification_status' => 'pending']) }}" class="p-5 rounded-2xl bg-[#132238] border border-amber-500/20 hover:border-amber-500/50 transition block">
            <span class="text-xs text-amber-400 block mb-1">{{ app()->getLocale() === 'ar' ? 'مناديب قيد مراجعة التوثيق' : 'Pending Verification' }}</span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-bold text-amber-400">{{ $driverStats['pending'] }}</span>
                <span class="text-xs text-[#8B9EB7]">{{ $driverStats['verified'] }} معتمد</span>
            </div>
        </a>

        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.finance.ledger') }}" class="p-5 rounded-2xl bg-[#132238] border {{ ($openDiscrepanciesCount ?? 0) > 0 ? 'border-rose-500/40' : 'border-[#1e3557]' }} hover:border-[#E89725]/50 transition block">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'نقدية COD لدى المناديب' : 'Outstanding Driver COD' }}</span>
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-2xl font-bold font-mono text-[#E89725]">{{ number_format($outstandingDriverCod ?? 0, 2) }} <span class="text-xs font-normal">EGP</span></span>
                <span class="text-xs {{ ($openDiscrepanciesCount ?? 0) > 0 ? 'text-rose-400 font-bold' : 'text-[#8B9EB7]' }}">{{ $openDiscrepanciesCount ?? 0 }} {{ app()->getLocale() === 'ar' ? 'فروقات' : 'disc.' }}</span>
            </div>
        </a>

        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.drivers.index') }}" class="p-5 rounded-2xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725]/50 transition block">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'التوصيلات النشطة الآن' : 'Active Deliveries' }}</span>
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-bold text-white">{{ $activeDeliveriesCount ?? 0 }}</span>
                <span class="text-xs text-[#8B9EB7]">{{ $vehicleStats['total'] }} {{ app()->getLocale() === 'ar' ? 'مركبات' : 'vehicles' }}</span>
            </div>
        </a>
    </div>

    <!-- Configurations & Engine Status -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <!-- Active Pricing Configs -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex items-center justify-between border-b border-[#1e3557] pb-3">
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                    <span>{{ app()->getLocale() === 'ar' ? 'محرك تسعير التوصيل (مفعل حالياً)' : 'Delivery Pricing Engine' }}</span>
                </h2>
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.index') }}" class="text-xs text-[#E89725] hover:underline font-semibold">
                    {{ app()->getLocale() === 'ar' ? 'إدارة الإعدادات' : 'Manage' }}
                </a>
            </div>

            <div class="space-y-3">
                @forelse($activePricingConfigs as $cfg)
                    <div class="p-3.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-white">{{ $cfg->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                {{ $cfg->fuel_type->label() }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-[#8B9EB7]">
                            <div>سعر الوقود: <span class="text-white font-mono">{{ $cfg->fuel_price_per_liter }} ج.م/لتر</span></div>
                            <div>أجر البداية: <span class="text-white font-mono">{{ $cfg->base_charge }} ج.م</span></div>
                            <div>أدنى سعر: <span class="text-[#E89725] font-mono font-bold">{{ $cfg->min_suggested_price }} ج.م</span></div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-[#5D7290]">
                        {{ app()->getLocale() === 'ar' ? 'لا توجد إعدادات تسعير مفعلة حالياً.' : 'No active pricing configuration set.' }}
                        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.create') }}" class="block mt-2 text-[#E89725] font-bold">
                            {{ app()->getLocale() === 'ar' ? '+ إضافة إعدادات تسعير' : '+ Create pricing config' }}
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Active Matching Config -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex items-center justify-between border-b border-[#1e3557] pb-3">
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                    <span>{{ app()->getLocale() === 'ar' ? 'محرك مطابقة القرب الجغرافي (مفعل حالياً)' : 'Proximity Matching Engine' }}</span>
                </h2>
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.index') }}" class="text-xs text-[#E89725] hover:underline font-semibold">
                    {{ app()->getLocale() === 'ar' ? 'إدارة الإعدادات' : 'Manage' }}
                </a>
            </div>

            @if($activeMatchingConfig)
                <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white text-sm">{{ $activeMatchingConfig->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                            {{ app()->getLocale() === 'ar' ? 'مفعل' : 'Active' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-[#8B9EB7]">
                        <div class="p-2.5 rounded-lg bg-[#132238] border border-[#1e3557]">
                            <span class="block text-[11px] mb-0.5">{{ app()->getLocale() === 'ar' ? 'نطاق البحث المبدئي:' : 'Initial Radius:' }}</span>
                            <span class="font-mono font-bold text-white">{{ $activeMatchingConfig->initial_radius_km }} كم</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-[#132238] border border-[#1e3557]">
                            <span class="block text-[11px] mb-0.5">{{ app()->getLocale() === 'ar' ? 'حلقات التوسع الجغرافي:' : 'Expansion Interval:' }}</span>
                            <span class="font-mono font-bold text-white">+{{ $activeMatchingConfig->radius_expansion_km }} كم</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-[#132238] border border-[#1e3557]">
                            <span class="block text-[11px] mb-0.5">{{ app()->getLocale() === 'ar' ? 'أقصى مسافة مطابقة:' : 'Max Search Radius:' }}</span>
                            <span class="font-mono font-bold text-[#E89725]">{{ $activeMatchingConfig->max_radius_km }} كم</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-[#132238] border border-[#1e3557]">
                            <span class="block text-[11px] mb-0.5">{{ app()->getLocale() === 'ar' ? 'المرشحين لكل دفعة:' : 'Max per Batch:' }}</span>
                            <span class="font-mono font-bold text-white">{{ $activeMatchingConfig->max_drivers_per_batch }} مناديب</span>
                        </div>
                    </div>
                </div>
            @else
                <div class="p-6 text-center text-xs text-[#5D7290]">
                    {{ app()->getLocale() === 'ar' ? 'لا توجد إعدادات مطابقة نشطة حالياً.' : 'No active matching config set.' }}
                    <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.matching.create') }}" class="block mt-2 text-[#E89725] font-bold">
                        {{ app()->getLocale() === 'ar' ? '+ إضافة إعدادات مطابقة' : '+ Create matching config' }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

