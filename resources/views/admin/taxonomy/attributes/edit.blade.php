@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعديل الخاصية الفنية' : 'Edit Attribute')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    // Format options_json into value|label_ar|label_en text lines
    $optionsRaw = '';
    if (!empty($attribute->options_json) && is_array($attribute->options_json)) {
        $lines = [];
        foreach ($attribute->options_json as $opt) {
            $val = $opt['value'] ?? '';
            $ar = $opt['label_ar'] ?? $val;
            $en = $opt['label_en'] ?? $val;
            $lines[] = "{$val}|{$ar}|{$en}";
        }
        $optionsRaw = implode("\n", $lines);
    }
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
        <span>/</span>
        <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}" class="hover:text-white transition">{{ app()->getLocale() === 'ar' ? 'الخصائص' : 'Attributes' }}</a>
        <span>/</span>
        <span class="text-white font-medium">{{ $attribute->name }}</span>
    </div>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-6 sm:p-8 space-y-6">
        <div>
            <h1 class="text-xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'تعديل الخاصية الفنية' : 'Edit Attribute' }}: {{ $attribute->name }}</h1>
            <p class="text-xs text-[#8B9EB7] mt-1">{{ app()->getLocale() === 'ar' ? 'تعديل مسميات الخاصية أو وحدات القياس أو خيارات الفلترة.' : 'Update attribute configuration and filter widgets.' }}</p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route($lp.'admin.taxonomy.attributes.update', $attribute->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'التصنيف التابع له *' : 'Target Category *' }}</label>
                    <select name="category_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $attribute->category_id) == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }} {{ $cat->parent ? '('.$cat->parent->name.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالعربية *' : 'Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $attribute->name_ar) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالإنجليزية *' : 'Name (English) *' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en', $attribute->name_en) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'كود الخاصية الداخلي (Code) *' : 'Attribute Code *' }}</label>
                    <input type="text" name="code" value="{{ old('code', $attribute->code) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm font-mono focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'نوع الحقل والبيانات *' : 'Data Type *' }}</label>
                    <select name="type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                        @foreach($types as $t)
                            <option value="{{ $t->value }}" {{ old('type', $attribute->type->value) === $t->value ? 'selected' : '' }}>
                                {{ $t->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مجموعة المواصفة (بالإنجليزية)' : 'Spec Group (English)' }}</label>
                    <input type="text" name="spec_group_en" value="{{ old('spec_group_en', $attribute->spec_group_en) }}" placeholder="e.g. Display, Performance, Battery"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مجموعة المواصفة (بالعربية)' : 'Spec Group (Arabic)' }}</label>
                    <input type="text" name="spec_group_ar" value="{{ old('spec_group_ar', $attribute->spec_group_ar) }}" placeholder="مثال: الشاشة، الأداء، البطارية"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'مستوى الإلزام' : 'Requirement Level' }}</label>
                    @php $currentReqLevel = old('requirement_level', $attribute->effective_requirement_level); @endphp
                    <select name="requirement_level" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                        <option value="optional" {{ $currentReqLevel === 'optional' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'اختياري (Optional)' : 'Optional' }}</option>
                        <option value="recommended" {{ $currentReqLevel === 'recommended' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'موصى به (Recommended)' : 'Recommended' }}</option>
                        <option value="required" {{ $currentReqLevel === 'required' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'إلزامي (Required)' : 'Required' }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ترتيب المجموعة' : 'Spec Group Order' }}</label>
                    <input type="number" name="spec_group_order" value="{{ old('spec_group_order', $attribute->spec_group_order ?? 0) }}" min="0"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'وحدة القياس (إن وجدت)' : 'Unit (Optional)' }}</label>
                    <input type="text" name="unit" value="{{ old('unit', $attribute->unit) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'نوع عنصر الفلتر (Filter Widget)' : 'Filter Widget Type' }}</label>
                    <select name="filter_type" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                        <option value="checkbox" {{ old('filter_type', $attribute->filter_type) === 'checkbox' ? 'selected' : '' }}>مربعات اختيار متعددة (Checkboxes)</option>
                        <option value="radio" {{ old('filter_type', $attribute->filter_type) === 'radio' ? 'selected' : '' }}>اختيار أحادي دائري (Radio Buttons)</option>
                        <option value="range_slider" {{ old('filter_type', $attribute->filter_type) === 'range_slider' ? 'selected' : '' }}>شريط نطاق رقمي (Range Slider / Min-Max)</option>
                        <option value="boolean_pill" {{ old('filter_type', $attribute->filter_type) === 'boolean_pill' ? 'selected' : '' }}>أزرار اختيار سريعة (Boolean Pills: نعم / لا)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'ترتيب ظهور الفلتر' : 'Filter Order' }}</label>
                    <input type="number" name="filter_order" value="{{ old('filter_order', $attribute->filter_order) }}" min="0"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الترتيب العام' : 'Sort Order' }}</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $attribute->sort_order) }}" min="0"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'خيارات القائمة المسبقة - سطر لكل خيار بتنسيق: value|العربية|English' : 'Predefined Options (value|Arabic|English per line)' }}
                    </label>
                    <textarea name="options_raw" rows="4"
                              class="w-full px-3.5 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-xs font-mono focus:border-[#E89725] outline-none">{{ old('options_raw', $optionsRaw) }}</textarea>
                </div>

                <!-- Toggles -->
                <div class="sm:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                    <label class="flex items-center gap-2 text-xs text-white cursor-pointer">
                        <input type="checkbox" name="is_required" value="1" {{ old('is_required', $attribute->is_required) ? 'checked' : '' }}
                               class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'حقل إلزامي للتاجر' : 'Required' }}</span>
                    </label>

                    <label class="flex items-center gap-2 text-xs text-white cursor-pointer">
                        <input type="checkbox" name="is_filter" value="1" {{ old('is_filter', $attribute->is_filter) ? 'checked' : '' }}
                               class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'فلتر بالمتجر' : 'Storefront Filter' }}</span>
                    </label>

                    <label class="flex items-center gap-2 text-xs text-white cursor-pointer">
                        <input type="checkbox" name="is_displayable" value="1" {{ old('is_displayable', $attribute->is_displayable) ? 'checked' : '' }}
                               class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'يعرض بجدول المواصفات' : 'Display on Specs' }}</span>
                    </label>

                    <label class="flex items-center gap-2 text-xs text-white cursor-pointer">
                        <input type="checkbox" name="is_merchant_editable" value="1" {{ old('is_merchant_editable', $attribute->is_merchant_editable) ? 'checked' : '' }}
                               class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'قابل لتعديل التاجر' : 'Merchant Editable' }}</span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-[#1e3557] flex items-center justify-end gap-3">
                <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-[#8B9EB7] hover:text-white text-xs font-semibold transition">
                    {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                </a>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm">
                    {{ app()->getLocale() === 'ar' ? 'تحديث الخاصية' : 'Update Attribute' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

