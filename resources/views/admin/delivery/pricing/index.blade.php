@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إعدادات ومحددات تسعير التوصيل' : 'Delivery Pricing Configuration')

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
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.overview') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'عمليات التوصيل' : 'Delivery' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'تسعير التوصيل' : 'Pricing' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'تسعير التوزيع (تقديرات المناديب)' : 'Dispatch Pricing (Driver Estimates)' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ app()->getLocale() === 'ar' ? 'تُستخدم هذه القيم لحساب تقديرات التوزيع للمناديب فقط.' : 'Used for driver dispatch estimates only.' }}
                <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.settings.index') }}" class="text-[#E89725] hover:underline font-semibold">
                    {{ app()->getLocale() === 'ar' ? 'لتعديل رسوم شحن العميل (11 ج.م/كم والدعم) انتقل إلى الإعدادات ←' : 'To edit customer checkout shipping (11 EGP/km & subsidies), go to Settings →' }}
                </a>
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.preview') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-2">
                <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'الحاسبة التفاعلية' : 'Interactive Calculator' }}</span>
            </a>

            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.create') }}"
               class="px-4 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة إعدادات تسعير' : 'New Pricing Config' }}</span>
            </a>
        </div>
    </div>

    <!-- Pricing Configurations Table -->
    <div class="rounded-2xl bg-[#132238] border border-[#1e3557] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead>
                    <tr class="text-[#5D7290] bg-[#0a1424] border-b border-[#1e3557]">
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'اسم الإعداد' : 'Config Name' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'نوع الوقود' : 'Fuel Type' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'سعر اللتر' : 'Fuel/L' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'أجر البداية' : 'Base Charge' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'تعويض زمني/دقيقة' : 'Time Comp./min' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'مصاريف مناولة' : 'Handling' }}</th>
                        <th class="py-3 px-4 font-semibold">{{ app()->getLocale() === 'ar' ? 'أدنى سعر' : 'Min Price' }}</th>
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
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#0a1424] text-white border border-[#1e3557]">
                                    {{ $cfg->fuel_type->label() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->fuel_price_per_liter }} ج.م
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->base_charge }} ج.م
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->time_compensation_per_minute }} ج.م
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white">
                                {{ $cfg->handling_charge }} ج.م
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#E89725]">
                                {{ $cfg->min_suggested_price }} ج.م
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $cfg->is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-[#0a1424] text-[#8B9EB7]' }}">
                                    {{ $cfg->is_active ? (app()->getLocale() === 'ar' ? 'نشط ومعتمد' : 'Active') : (app()->getLocale() === 'ar' ? 'أرشيف' : 'Inactive') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.edit', $cfg) }}"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-white border border-[#1e3557] transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                    @if(! $cfg->is_active)
                                        <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.set-active', $cfg) }}">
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
                            <td colspan="9" class="py-12 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم إنشاء أي إعدادات تسعير بعد.' : 'No pricing configs created yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

