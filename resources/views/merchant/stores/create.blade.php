@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إضافة متجر جديد' : 'Register New Store')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'لوحة التحكم' : 'Dashboard' }}
                </a>
                <span>/</span>
                <a href="{{ route($lp.'merchant.stores.index') }}" class="hover:text-white transition">
                    {{ app()->getLocale() === 'ar' ? 'المتاجر المدارة' : 'Managed Stores' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'متجر جديد' : 'New Store' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'تسجيل متجر إضافي تحت حسابك' : 'Register an Additional Store' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'أضف فرعاً أو نشاطاً تجارياً جديداً مستقلاً بمنتجاته وعروضه ومخزونه.' : 'Add an independent managed store or location with its own products, inventory, and verification.' }}
            </p>
        </div>

        <a href="{{ route($lp.'merchant.stores.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'العودة للمتاجر' : 'Back to Stores' }}
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            <div class="font-bold mb-1">{{ app()->getLocale() === 'ar' ? 'يرجى تصحيح الأخطاء التالية:' : 'Please correct the following errors:' }}</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route($lp.'merchant.stores.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- 1. Store Type Selection -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">1</span>
                <span>{{ app()->getLocale() === 'ar' ? 'نوع النشاط التجاري للمتجر' : 'Store & Business Type' }}</span>
            </h2>
            <p class="text-xs text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'يحدد نوع المتجر الأقسام المتاحة والخصائص الفنية التي تظهر عند إضافة المنتجات.' : 'Store type dictates available product categories, dynamic specs, and storefront filters.' }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2">
                @foreach($storeTypes as $type)
                    <label class="relative flex items-start gap-3 p-4 rounded-xl border border-[#1e3557] bg-[#0E1B2E] cursor-pointer hover:border-[#E89725]/50 transition has-[:checked]:border-[#E89725] has-[:checked]:bg-[#E89725]/5">
                        <input type="radio" name="store_type_id" value="{{ $type->id }}" class="mt-1 text-[#E89725] focus:ring-[#E89725] bg-[#182a45] border-[#1e3557]" {{ old('store_type_id', $storeTypes->first()?->id) == $type->id ? 'checked' : '' }} required>
                        <div class="space-y-0.5">
                            <div class="text-sm font-bold text-white">{{ $type->name }}</div>
                            <div class="text-[11px] text-[#8B9EB7] leading-relaxed">{{ $type->description }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- 2. Basic Store Info -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">2</span>
                <span>{{ app()->getLocale() === 'ar' ? 'بيانات المتجر الأساسية' : 'Store Information' }}</span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم المتجر (بالعربية) *' : 'Store Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم المتجر (بالإنجليزية)' : 'Store Name (English)' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'وصف المتجر ونشاطه' : 'Store Description' }}</label>
                    <textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'هاتف التواصل بالمحل' : 'Contact Phone' }}</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone') }}" dir="ltr"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'واتساب المبيعات' : 'WhatsApp Phone' }}</label>
                    <input type="text" name="whatsapp_phone" value="{{ old('whatsapp_phone') }}" dir="ltr"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                </div>
            </div>
        </div>

        <!-- 3. Location & Commercial Market -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">3</span>
                <span>{{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي والشارع التجاري' : 'Location & Commercial Market' }}</span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الشارع / السوق التجاري *' : 'Commercial Market *' }}</label>
                    <select name="market_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                        @foreach($markets as $market)
                            <option value="{{ $market->id }}" {{ old('market_id') == $market->id ? 'selected' : '' }}>
                                {{ $market->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'المحافظة' : 'Governorate' }}</label>
                    <select name="governorate_id" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]">
                        <option value="">{{ app()->getLocale() === 'ar' ? '-- اختر المحافظة --' : '-- Select Governorate --' }}</option>
                        @foreach($governorates as $gov)
                            <option value="{{ $gov->id }}" {{ old('governorate_id') == $gov->id ? 'selected' : '' }}>
                                {{ $gov->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الحي / المنطقة' : 'District' }}</label>
                    <input type="text" name="district" value="{{ old('district') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]"
                           placeholder="مثلاً: العتبة، الموسكي">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'العنوان التفصيلي للمحل *' : 'Full Street Address *' }}</label>
                    <input type="text" name="address_text" value="{{ old('address_text') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#E89725]"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'رقم المحل، اسم العمارة، الشارع المتفرع...' : 'Store number, building, landmark...' }}">
                </div>
            </div>
        </div>

        <!-- 4. Verification & Photos (Just Commercial Register) -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">4</span>
                <span>{{ app()->getLocale() === 'ar' ? 'صور المتجر ومستند السجل التجاري' : 'Store Photos & Commercial Register' }}</span>
            </h2>
            <p class="text-xs text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'صور واجهة المحل والسجل التجاري مطلوبة لتوثيق هذا المتجر ليصبح نشطاً للجمهور.' : 'Storefront photo and Commercial Register are required for verification and public visibility.' }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'صورة واجهة المحل (Storefront)' : 'Storefront Photo' }}</label>
                    <input type="file" name="storefront_file" accept="image/*"
                           class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'صورة داخلية للمحل' : 'Interior Photo' }}</label>
                    <input type="file" name="interior_file" accept="image/*"
                           class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'السجل التجاري (Commercial Register)' : 'Commercial Register Document' }}</label>
                    <input type="file" name="commercial_register_file" accept=".pdf,image/*"
                           class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-[#E89725] hover:file:bg-[#1e3557]">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route($lp.'merchant.stores.index') }}" class="px-5 py-2.5 rounded-xl font-semibold text-xs text-[#8B9EB7] hover:text-white transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-md">
                {{ app()->getLocale() === 'ar' ? 'حفظ وتسجيل المتجر' : 'Save & Register Store' }}
            </button>
        </div>
    </form>
</div>
@endsection

