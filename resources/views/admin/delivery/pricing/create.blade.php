@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إضافة إعدادات تسعير جديدة' : 'New Pricing Config')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'تسعير التوصيل' : 'Pricing' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'إضافة إعدادات' : 'Create' }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ app()->getLocale() === 'ar' ? 'إضافة إعدادات تسعير جديدة' : 'Create Pricing Configuration' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'تعريف معايير معادلة حساب التكلفة التقديرية للتوصيل.' : 'Define cost parameters for delivery pricing engine.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'إلغاء والعودة' : 'Cancel & Back' }}
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            <p class="font-bold mb-1">{{ app()->getLocale() === 'ar' ? 'يرجى مراجعة الأخطاء التالية:' : 'Please fix the errors below:' }}</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.store') }}" class="space-y-6">
        @csrf

        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'بيانات واسم الإعداد' : 'Configuration Details' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم الإصدار أو الإعداد *' : 'Config Name *' }}</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="تسعيرة الوقود 2026 - الربع الرابع"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'نوع الوقود المستهدف *' : 'Target Fuel Type *' }}</label>
                    <select name="fuel_type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="petrol" {{ old('fuel_type') === 'petrol' ? 'selected' : '' }}>بنزين (Petrol)</option>
                        <option value="diesel" {{ old('fuel_type') === 'diesel' ? 'selected' : '' }}>سولار (Diesel)</option>
                        <option value="electric" {{ old('fuel_type') === 'electric' ? 'selected' : '' }}>كهرباء (Electric)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'سعر لتر الوقود (ج.م) *' : 'Fuel Price / Liter (EGP) *' }}</label>
                    <input type="number" step="0.01" name="fuel_price_per_liter" value="{{ old('fuel_price_per_liter', 15.00) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أجر البداية الأساسي (ج.م) *' : 'Base Charge (EGP) *' }}</label>
                    <input type="number" step="0.01" name="base_charge" value="{{ old('base_charge', 25.00) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'تعويض الوقت / دقيقة (ج.م) *' : 'Time Comp. / min (EGP) *' }}</label>
                    <input type="number" step="0.0001" name="time_compensation_per_minute" value="{{ old('time_compensation_per_minute', 0.50) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مصاريف المناولة والاستلام (ج.م) *' : 'Handling Charge (EGP) *' }}</label>
                    <input type="number" step="0.01" name="handling_charge" value="{{ old('handling_charge', 5.00) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الحد الأدنى لسعر التوصيل المقترح (ج.م) *' : 'Min Suggested Price (EGP) *' }}</label>
                    <input type="number" step="0.01" name="min_suggested_price" value="{{ old('min_suggested_price', 30.00) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الحد الأقصى للسعر (اختياري)' : 'Max Price (Optional)' }}</label>
                    <input type="number" step="0.01" name="max_suggested_price" value="{{ old('max_suggested_price') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded text-[#E89725] bg-[#0a1424] border-[#1e3557]">
                    <span class="text-xs text-white">{{ app()->getLocale() === 'ar' ? 'تفعيل هذا الإعداد كمرجع نشط فور الحفظ' : 'Set as active pricing configuration immediately' }}</span>
                </label>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ملاحظات إضافية' : 'Notes' }}</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.index') }}"
               class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'حفظ إعدادات التسعير' : 'Save Pricing Config' }}
            </button>
        </div>
    </form>
</div>
@endsection

