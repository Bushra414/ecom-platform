@extends('admin.layouts.app')

@section('title', (app()->getLocale() === 'ar' ? 'تعديل إعدادات التسعير: ' : 'Edit Pricing Config: ') . $pricing->name)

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
        <span class="text-white font-medium">{{ $pricing->name }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ app()->getLocale() === 'ar' ? 'تعديل إعدادات التسعير' : 'Edit Pricing Configuration' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'تحديث معاملات التكلفة وأجر البداية.' : 'Update cost parameters and base compensation.' }}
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

    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.delivery.pricing.update', $pricing) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'بيانات واسم الإعداد' : 'Configuration Details' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم الإصدار أو الإعداد *' : 'Config Name *' }}</label>
                    <input type="text" name="name" value="{{ old('name', $pricing->name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'نوع الوقود المستهدف *' : 'Target Fuel Type *' }}</label>
                    <select name="fuel_type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="petrol" {{ old('fuel_type', $pricing->fuel_type->value) === 'petrol' ? 'selected' : '' }}>بنزين (Petrol)</option>
                        <option value="diesel" {{ old('fuel_type', $pricing->fuel_type->value) === 'diesel' ? 'selected' : '' }}>سولار (Diesel)</option>
                        <option value="electric" {{ old('fuel_type', $pricing->fuel_type->value) === 'electric' ? 'selected' : '' }}>كهرباء (Electric)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'سعر لتر الوقود (ج.م) *' : 'Fuel Price / Liter (EGP) *' }}</label>
                    <input type="number" step="0.01" name="fuel_price_per_liter" value="{{ old('fuel_price_per_liter', $pricing->fuel_price_per_liter) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أجر البداية الأساسي (ج.م) *' : 'Base Charge (EGP) *' }}</label>
                    <input type="number" step="0.01" name="base_charge" value="{{ old('base_charge', $pricing->base_charge) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'تعويض الوقت / دقيقة (ج.م) *' : 'Time Comp. / min (EGP) *' }}</label>
                    <input type="number" step="0.0001" name="time_compensation_per_minute" value="{{ old('time_compensation_per_minute', $pricing->time_compensation_per_minute) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مصاريف المناولة والاستلام (ج.م) *' : 'Handling Charge (EGP) *' }}</label>
                    <input type="number" step="0.01" name="handling_charge" value="{{ old('handling_charge', $pricing->handling_charge) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الحد الأدنى لسعر التوصيل المقترح (ج.م) *' : 'Min Suggested Price (EGP) *' }}</label>
                    <input type="number" step="0.01" name="min_suggested_price" value="{{ old('min_suggested_price', $pricing->min_suggested_price) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الحد الأقصى للسعر (اختياري)' : 'Max Price (Optional)' }}</label>
                    <input type="number" step="0.01" name="max_suggested_price" value="{{ old('max_suggested_price', $pricing->max_suggested_price) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $pricing->is_active) ? 'checked' : '' }} class="rounded text-[#E89725] bg-[#0a1424] border-[#1e3557]">
                    <span class="text-xs text-white">{{ app()->getLocale() === 'ar' ? 'تفعيل هذا الإعداد كمرجع نشط' : 'Set as active pricing configuration' }}</span>
                </label>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ملاحظات إضافية' : 'Notes' }}</label>
                <textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">{{ old('notes', $pricing->notes) }}</textarea>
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
                {{ app()->getLocale() === 'ar' ? 'تحديث إعدادات التسعير' : 'Update Pricing Config' }}
            </button>
        </div>
    </form>
</div>
@endsection

