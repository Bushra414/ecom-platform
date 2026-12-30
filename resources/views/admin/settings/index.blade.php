@extends('admin.layouts.app')

@section('title', __('admin.nav.settings'))

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-white">{{ __('admin.nav.settings') }}</h1>
        <p class="text-xs text-[#8B9EB7] mt-0.5">{{ app()->getLocale() === 'ar' ? 'إعدادات المنصة الدائمة، عمولة التجار (10%)، تسعير التوصيل (11 ج.م/كم)، وقواعد الدعم.' : 'Persistent platform settings, 10% merchant commission, 11 EGP/km delivery pricing, subsidy rules, and audit history.' }}</p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs">{{ $errors->first() }}</div>
    @endif

    <!-- Fleet & Dispatch Configuration Shortcuts -->
    <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-wrap items-center gap-2 text-xs">
        <span class="text-[#8B9EB7] font-semibold mr-2">{{ app()->getLocale() === 'ar' ? 'إعدادات الأسطول والتشغيل:' : 'Fleet & Dispatch Config:' }}</span>
        <a href="{{ route($lp.'admin.vehicle-types.index') }}" class="px-3 py-1.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white hover:border-[#E89725] transition">
            {{ app()->getLocale() === 'ar' ? 'فئات المركبات' : 'Vehicle Categories' }}
        </a>
        <a href="{{ route($lp.'admin.delivery.pricing.index') }}" class="px-3 py-1.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white hover:border-[#E89725] transition">
            {{ app()->getLocale() === 'ar' ? 'تسعير التوزيع (تقديري للمندوب)' : 'Dispatch Pricing (Driver Estimates)' }}
        </a>
        <a href="{{ route($lp.'admin.delivery.matching.index') }}" class="px-3 py-1.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white hover:border-[#E89725] transition">
            {{ app()->getLocale() === 'ar' ? 'مطابقة المناديب' : 'Driver Matching' }}
        </a>
        <a href="{{ route($lp.'admin.delivery.overview') }}" class="px-3 py-1.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-[#8B9EB7] hover:text-white hover:border-[#E89725] transition">
            {{ app()->getLocale() === 'ar' ? 'ملخص عمليات التوصيل' : 'Delivery Overview' }}
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- A. Marketplace Settings -->
        <form method="POST" action="{{ route($lp.'admin.settings.marketplace.update') }}" class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
            @csrf
            <h3 class="text-base font-bold text-white border-b border-[#1e3557] pb-2">A. Marketplace Settings</h3>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[#8B9EB7] mb-1">Platform Name</label>
                    <input type="text" name="platform_name" value="{{ $grouped['marketplace']['marketplace.platform_name']['value'] ?? 'Shaabyati' }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                </div>
                <div>
                    <label class="block text-[#8B9EB7] mb-1">Default Commission (%)</label>
                    <input type="number" step="0.01" name="commission_rate" value="{{ $grouped['marketplace']['marketplace.commission_rate']['value'] ?? 10.00 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                </div>
                <div>
                    <label class="block text-[#8B9EB7] mb-1">Default Locale</label>
                    <select name="default_locale" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                        <option value="ar" @selected(($grouped['marketplace']['marketplace.default_locale']['value'] ?? 'ar') === 'ar')>Arabic (ar)</option>
                        <option value="en" @selected(($grouped['marketplace']['marketplace.default_locale']['value'] ?? 'ar') === 'en')>English (en)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[#8B9EB7] mb-1">Min Order Value (EGP)</label>
                    <input type="number" step="0.01" name="min_order_value" value="{{ $grouped['marketplace']['marketplace.min_order_value']['value'] ?? 0 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                </div>
            </div>
            <input type="hidden" name="default_currency" value="EGP">
            <input type="hidden" name="available_locales[]" value="ar">
            <input type="hidden" name="available_locales[]" value="en">
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="allow_customer_cancellation" value="1" @checked($grouped['marketplace']['marketplace.allow_customer_cancellation']['value'] ?? true)> Allow customer cancellation before store confirmation</label>
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="require_verified_merchant_for_store" value="1" @checked($grouped['marketplace']['marketplace.require_verified_merchant_for_store']['value'] ?? true)> Require verified merchant KYC for store publication</label>
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="require_listing_moderation" value="1" @checked($grouped['marketplace']['marketplace.require_listing_moderation']['value'] ?? true)> Require listing moderation before publishing</label>
            </div>
            <input type="text" name="reason" placeholder="Change reason (optional)" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Save Marketplace Settings</button>
        </form>

        <!-- B & C. Delivery & Driver Settings -->
        <div class="space-y-6">
            <form method="POST" action="{{ route($lp.'admin.settings.delivery.update') }}" class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
                @csrf
                <h3 class="text-base font-bold text-white border-b border-[#1e3557] pb-2">B. Customer Delivery Pricing (11 EGP/km Model)</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[#8B9EB7] mb-1">Rate per km (EGP)</label>
                        <input type="number" step="0.01" name="rate_per_km" value="{{ $grouped['delivery']['delivery.rate_per_km']['value'] ?? 11.00 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    </div>
                    <div>
                        <label class="block text-[#8B9EB7] mb-1">Max Delivery Weight (kg)</label>
                        <input type="number" step="0.1" name="max_weight_kg" value="{{ $grouped['delivery']['delivery.max_weight_kg']['value'] ?? 20.00 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    </div>
                    <div>
                        <label class="block text-[#8B9EB7] mb-1">Max Customer Delivery Fee (EGP)</label>
                        <input type="number" step="0.01" min="0" name="max_customer_fee" value="{{ $grouped['delivery']['delivery.max_customer_fee']['value'] ?? 30.00 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    </div>
                    <div>
                        <label class="block text-[#8B9EB7] mb-1">COD Fee (EGP)</label>
                        <input type="number" step="0.01" min="0" name="cod_fee" value="{{ $grouped['delivery']['delivery.cod_fee']['value'] ?? 12.00 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[#8B9EB7] mb-1">Free Shipping Threshold (EGP, 0 = disabled)</label>
                        <input type="number" step="0.01" min="0" name="free_shipping_threshold" value="{{ $grouped['delivery']['delivery.free_shipping_threshold']['value'] ?? 2000.00 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="subsidies_enabled" value="1" @checked($grouped['delivery']['delivery.subsidies_enabled']['value'] ?? true)> Enable Platform-Funded Delivery Subsidies</label>
                <div class="flex items-center justify-between">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Save Delivery Settings</button>
                    <a href="{{ route($lp.'admin.delivery.customer-simulator') }}" class="text-[#E89725] hover:underline font-bold">Open 11 EGP/km Simulator →</a>
                </div>
            </form>

            <form method="POST" action="{{ route($lp.'admin.settings.driver-vehicle.update') }}" class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
                @csrf
                <h3 class="text-base font-bold text-white border-b border-[#1e3557] pb-2">C. Driver & Vehicle Eligibility</h3>
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="delivery_enabled" value="1" @checked($grouped['driver_vehicle']['driver_vehicle.delivery_enabled']['value'] ?? true)> Open Delivery Service Enabled</label>
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="require_driver_verification" value="1" @checked($grouped['driver_vehicle']['driver_vehicle.require_driver_verification']['value'] ?? true)> Require Verified Driver KYC</label>
                <label class="flex items-center gap-2 text-white"><input type="checkbox" name="require_vehicle_verification" value="1" @checked($grouped['driver_vehicle']['driver_vehicle.require_vehicle_verification']['value'] ?? true)> Require Verified Vehicle</label>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#182a45] border border-[#1e3557] text-white font-bold">Save Driver Settings</button>
            </form>
        </div>
    </div>

    <!-- Configurable Delivery Subsidy Tiers (Percentage-Based, Half-Open [Min, Max)) -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-white">Configurable Delivery Subsidy Tiers</h3>
                <p class="text-[#8B9EB7]">Percentage of gross delivery cost (`D = L * R`) capped per parent order. Ranges are half-open (`min &lt;= V &lt; max`) and mutually exclusive when active.</p>
            </div>
            <a href="{{ route($lp.'admin.delivery.customer-simulator') }}" class="text-[#E89725] hover:underline font-bold">Test in Simulator →</a>
        </div>

        @if(!empty($subsidyGapWarnings ?? []))
            <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 space-y-1">
                <span class="font-bold block">Configuration Notice</span>
                @foreach($subsidyGapWarnings as $warning)
                    <span class="block">• {{ $warning }}</span>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route($lp.'admin.settings.subsidies.store') }}" class="grid grid-cols-1 md:grid-cols-8 gap-2 p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] items-center">
            @csrf
            <input type="text" name="name_en" required placeholder="Tier Name (EN)" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
            <input type="text" name="name_ar" required placeholder="الاسم (AR)" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
            <input type="number" step="0.01" min="0" name="min_order_value" required placeholder="Min V (inclusive)" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
            <input type="number" step="0.01" min="0" name="max_order_value" placeholder="Max V (exclusive)" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
            <input type="number" step="0.01" min="0" max="100" name="subsidy_percentage" required placeholder="Subsidy %" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
            <input type="number" step="0.01" min="0" name="max_platform_subsidy" placeholder="Max Cap (EGP)" class="py-2 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
            <label class="flex items-center gap-1.5 text-white px-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
            <button type="submit" class="py-2 px-3 rounded bg-[#E89725] text-[#0E1B2E] font-bold">Add Tier</button>
        </form>

        <div class="space-y-2">
            @forelse(($subsidyTiers ?? $subsidyRules) as $rule)
                <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="text-white font-bold">{{ $rule->name_en }} / {{ $rule->name_ar }}</span>
                            <span class="text-[#8B9EB7] block">
                                Subtotal Range: [{{ number_format($rule->min_order_value, 2) }}, {{ $rule->max_order_value !== null ? number_format($rule->max_order_value, 2) : '∞' }}) EGP
                                · Subsidy: {{ number_format($rule->effectivePercentage(), 2) }}%
                                · Max Cap: {{ $rule->max_platform_subsidy !== null ? number_format($rule->max_platform_subsidy, 2).' EGP' : 'Uncapped' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route($lp.'admin.settings.subsidies.toggle', $rule) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-lg font-bold {{ $rule->is_active ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-300' }}">
                                    {{ $rule->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route($lp.'admin.settings.subsidies.destroy', $rule) }}" onsubmit="return confirm('Delete this subsidy tier?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-lg font-bold bg-rose-500/20 text-rose-300 hover:bg-rose-500/30">Delete</button>
                            </form>
                        </div>
                    </div>
                    <details class="pt-1">
                        <summary class="cursor-pointer text-[#E89725] hover:underline">Edit Tier</summary>
                        <form method="POST" action="{{ route($lp.'admin.settings.subsidies.update', $rule) }}" class="grid grid-cols-1 md:grid-cols-8 gap-2 pt-2 items-center">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name_en" value="{{ $rule->name_en }}" required class="py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                            <input type="text" name="name_ar" value="{{ $rule->name_ar }}" required class="py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                            <input type="number" step="0.01" min="0" name="min_order_value" value="{{ $rule->min_order_value }}" required class="py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                            <input type="number" step="0.01" min="0" name="max_order_value" value="{{ $rule->max_order_value }}" placeholder="∞" class="py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                            <input type="number" step="0.01" min="0" max="100" name="subsidy_percentage" value="{{ $rule->effectivePercentage() }}" required class="py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                            <input type="number" step="0.01" min="0" name="max_platform_subsidy" value="{{ $rule->max_platform_subsidy }}" placeholder="Uncapped" class="py-1.5 px-2 rounded bg-[#132238] border border-[#1e3557] text-white">
                            <label class="flex items-center gap-1.5 text-white px-2"><input type="checkbox" name="is_active" value="1" @checked($rule->is_active)> Active</label>
                            <button type="submit" class="py-1.5 px-3 rounded bg-emerald-500/20 text-emerald-300 font-bold">Save</button>
                        </form>
                    </details>
                </div>
            @empty
                <p class="text-[#8B9EB7]">No percentage subsidy tiers configured yet.</p>
            @endforelse
        </div>

        @if(!empty($legacySubsidyRules) && $legacySubsidyRules->isNotEmpty())
            <details class="pt-2 border-t border-[#1e3557]">
                <summary class="cursor-pointer text-[#8B9EB7]">Legacy Archived Fixed Rules ({{ $legacySubsidyRules->count() }}) — Read-Only</summary>
                <div class="space-y-2 mt-2">
                    @foreach($legacySubsidyRules as $legacy)
                        <div class="p-2.5 rounded-lg bg-[#0a1424]/70 border border-[#1e3557]/60 flex items-center justify-between text-[#8B9EB7]">
                            <span>{{ $legacy->name_en }} / {{ $legacy->name_ar }} · Range: {{ number_format($legacy->min_order_value, 2) }}–{{ $legacy->max_order_value ? number_format($legacy->max_order_value, 2) : '∞' }} EGP · Legacy Fixed: {{ $legacy->subsidy_value }} EGP</span>
                            <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-400">Archived (Read-Only)</span>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    <!-- Settings Version History -->
    <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-3 text-xs">
        <h3 class="text-base font-bold text-white">Setting Change Audit History</h3>
        <div class="space-y-2">
            @forelse($histories as $h)
                <div class="p-2.5 rounded-lg bg-[#0a1424] border border-[#1e3557] flex justify-between">
                    <div><span class="text-[#E89725] font-mono">{{ $h->key }}</span>: <span class="text-rose-300">{{ $h->old_value ?? 'default' }}</span> → <span class="text-emerald-300">{{ $h->new_value }}</span></div>
                    <div class="text-[#8B9EB7]">{{ $h->changer?->name ?? 'System' }} · {{ $h->created_at?->diffForHumans() }}</div>
                </div>
            @empty
                <p class="text-[#8B9EB7]">No setting changes recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
