@extends('admin.layouts.app')

@section('title', (app()->getLocale() === 'ar' ? 'تعديل فئة: ' : 'Edit Vehicle Type: ') . $vehicleType->name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.index') }}" class="hover:text-white transition">
            {{ app()->getLocale() === 'ar' ? 'فئات المركبات' : 'Vehicle Categories' }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ $vehicleType->name }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ app()->getLocale() === 'ar' ? 'تعديل فئة المركبة والتكاليف' : 'Edit Vehicle Category & Costs' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'تحديث معاملات التكلفة التشغيلية وسعة الحمولة.' : 'Update operating cost parameters and payload limits.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.index') }}"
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

    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.update', $vehicleType) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Category Identity -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'التعريف والاسم' : 'Category Identity' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم الفئة بالعربية *' : 'Category Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $vehicleType->name_ar) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم الفئة بالإنجليزية' : 'Category Name (English)' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en', $vehicleType->name_en) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'نوع الوقود *' : 'Fuel Type *' }}</label>
                    <select name="fuel_type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="petrol" {{ old('fuel_type', $vehicleType->fuel_type->value) === 'petrol' ? 'selected' : '' }}>بنزين (Petrol)</option>
                        <option value="diesel" {{ old('fuel_type', $vehicleType->fuel_type->value) === 'diesel' ? 'selected' : '' }}>سولار (Diesel)</option>
                        <option value="electric" {{ old('fuel_type', $vehicleType->fuel_type->value) === 'electric' ? 'selected' : '' }}>كهرباء (Electric)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ترتيب الظهور' : 'Sort Order' }}</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $vehicleType->sort_order) }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $vehicleType->is_active) ? 'checked' : '' }} class="rounded text-[#E89725] bg-[#0a1424] border-[#1e3557]">
                        <span class="text-xs text-white">{{ app()->getLocale() === 'ar' ? 'الفئة نشطة ومتاحة للاستخدام' : 'Active Category' }}</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'وصف الفئة' : 'Description' }}</label>
                <textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">{{ old('description', $vehicleType->description) }}</textarea>
            </div>
        </div>

        <!-- Operating Cost Parameters -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                {{ app()->getLocale() === 'ar' ? 'محددات التكلفة التشغيلية (الوقود والصيانة)' : 'Operating Cost Parameters' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'متوسط الاستهلاك (لتر لكل 100 كم) *' : 'Average Consumption (L/100km) *' }}</label>
                    <input type="number" step="0.001" name="avg_consumption_per_100km" value="{{ old('avg_consumption_per_100km', $vehicleType->avg_consumption_per_100km) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'سعر لتر الوقود المرجعي (ج.م) *' : 'Reference Fuel Price per Liter (EGP) *' }}</label>
                    <input type="number" step="0.01" name="fuel_price_reference" value="{{ old('fuel_price_reference', $vehicleType->fuel_price_reference) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'تكلفة الصيانة لكل كم (ج.م) *' : 'Maintenance Cost / km (EGP) *' }}</label>
                    <input type="number" step="0.0001" name="maintenance_cost_per_km" value="{{ old('maintenance_cost_per_km', $vehicleType->maintenance_cost_per_km) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'تكاليف تشغيل أخرى لكل كم (ج.م) *' : 'Other Operating Cost / km (EGP) *' }}</label>
                    <input type="number" step="0.0001" name="other_operating_cost_per_km" value="{{ old('other_operating_cost_per_km', $vehicleType->other_operating_cost_per_km) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الحد الأدنى لأجر البداية (ج.م) *' : 'Base Compensation (EGP) *' }}</label>
                    <input type="number" step="0.01" name="base_compensation" value="{{ old('base_compensation', $vehicleType->base_compensation) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>
        </div>

        <!-- Capacities & Dimensions -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                {{ app()->getLocale() === 'ar' ? 'طاقة الشحن والحدود القصوى للحمولة' : 'Payload Capacity & Dimensions' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى وزن (كجم) *' : 'Max Weight (kg) *' }}</label>
                    <input type="number" step="0.1" name="max_weight_kg" value="{{ old('max_weight_kg', $vehicleType->max_weight_kg) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى طول (سم) *' : 'Max Length (cm) *' }}</label>
                    <input type="number" name="max_length_cm" value="{{ old('max_length_cm', $vehicleType->max_length_cm) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى عرض (سم) *' : 'Max Width (cm) *' }}</label>
                    <input type="number" name="max_width_cm" value="{{ old('max_width_cm', $vehicleType->max_width_cm) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أقصى ارتفاع (سم) *' : 'Max Height (cm) *' }}</label>
                    <input type="number" name="max_height_cm" value="{{ old('max_height_cm', $vehicleType->max_height_cm) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono outline-none focus:border-[#E89725]">
                </div>
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.vehicle-types.index') }}"
               class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'حفظ التعديلات' : 'Update Vehicle Type' }}
            </button>
        </div>
    </form>
</div>
@endsection

