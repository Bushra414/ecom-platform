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

        <!-- 3. Location & Commercial Market (Stitch Redesign) -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#1e3557]">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-[#fea619]/10 text-[#fea619] text-xs font-bold flex items-center justify-center border border-[#fea619]/20">3</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي والشارع التجاري' : 'Location & Commercial Market' }}</span>
                    </h2>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ app()->getLocale() === 'ar' ? 'حدد موقع محلك بدقة لتسهيل وصول مندوبي التوصيل والزبائن عبر خرائط الشارع التجاري.' : 'Pinpoint your exact storefront location on the street map for couriers and marketplace shoppers.' }}
                    </p>
                </div>

                <button type="button" id="btn-open-store-map"
                        class="px-4 py-2 rounded-xl bg-[#fea619] hover:bg-[#e69512] text-[#091426] font-bold text-xs flex items-center justify-center gap-1.5 shadow-md transition-all active:scale-95 cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-base">pin_drop</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'تحديد موقع المحل على الخريطة' : 'Pin Store Location on Map' }}</span>
                </button>
            </div>

            <!-- Map Location Status Preview Banner -->
            <div class="p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-[#fea619] shrink-0">
                        <span class="material-symbols-outlined text-xl">storefront</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-white" id="preview-store-address">{{ app()->getLocale() === 'ar' ? 'موقع المتجر التجاري' : 'Storefront Physical Location' }}</span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-medium text-emerald-400 bg-emerald-950/60 border border-emerald-500/30 px-2 py-0.5 rounded">
                                <span class="material-symbols-outlined text-xs">pin_drop</span>
                                <span id="preview-store-status">{{ app()->getLocale() === 'ar' ? 'جاهز للتحديد' : 'Ready to Pin' }}</span>
                            </span>
                        </div>
                        <p class="text-[11px] text-[#8B9EB7] mt-0.5 font-mono" id="preview-store-coords">
                            {{ app()->getLocale() === 'ar' ? 'انقر على زر "تحديد موقع المحل على الخريطة" لاختيار الموقع بدقة' : 'Click "Pin Store Location on Map" to select exact coordinates' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الشارع / السوق التجاري *' : 'Commercial Market *' }}</label>
                    <select name="market_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]">
                        @foreach($markets as $market)
                            <option value="{{ $market->id }}" {{ old('market_id') == $market->id ? 'selected' : '' }}>
                                {{ $market->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'المحافظة' : 'Governorate' }}</label>
                    <select name="governorate_id" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]">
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
                    <input type="text" name="district" id="store-district-input" value="{{ old('district') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]"
                           placeholder="مثلاً: العتبة، الموسكي">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'العنوان التفصيلي للمحل *' : 'Full Street Address *' }}</label>
                    <input type="text" name="address_text" id="store-address-input" value="{{ old('address_text') }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#fea619]"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'رقم المحل، اسم العمارة، الشارع المتفرع...' : 'Store number, building, landmark...' }}">
                </div>

                <input type="hidden" name="latitude" id="store-lat-input" value="{{ old('latitude', '30.049444') }}">
                <input type="hidden" name="longitude" id="store-lng-input" value="{{ old('longitude', '31.248611') }}">
                <input type="hidden" name="plus_code" id="store-plus-code-input" value="{{ old('plus_code') }}">

                <!-- Plus Code Doorstep Accuracy -->
                <div class="sm:col-span-3">
                    <div class="p-3.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-[#FEA619]/10 border border-[#FEA619]/30 flex items-center justify-center flex-shrink-0">
                                <span class="material-symbols-outlined text-[#FEA619] text-base">explore</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-white">{{ app()->getLocale() === 'ar' ? 'رمز بلس كود للعنوان الفائق الدقة (Plus Code)' : 'Google Plus Code Doorstep Accuracy' }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        {{ app()->getLocale() === 'ar' ? 'دقة ٣ أمتار' : '3m Doorstep Accuracy' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                                    {{ app()->getLocale() === 'ar' ? 'يُولد تلقائياً من خريطة جوجل لتمكين مناديب الشحن وسيارات التوصيل من الوصول لباب محلك مباشرة.' : 'Automatically generated from Google Maps so couriers navigate directly to your doorstep.' }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 self-stretch sm:self-auto justify-between sm:justify-end">
                            <div class="px-3 py-1.5 rounded-lg bg-[#091426] border border-[#1e3557] font-mono text-xs font-bold text-[#FEA619] tracking-wider" dir="ltr" id="store-display-plus-code">
                                {{ old('plus_code', '8G4P2QC9+XX') }}
                            </div>
                        </div>
                    </div>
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
            <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#fea619] hover:bg-[#e69512] text-[#091426] transition shadow-md cursor-pointer">
                {{ app()->getLocale() === 'ar' ? 'حفظ وتسجيل المتجر' : 'Save & Register Store' }}
            </button>
        </div>
    </form>
</div>

<!-- ========================================================================= -->
<!-- STITCH MERCHANT STORE LOCATION PICKER MODAL -->
<!-- ========================================================================= -->
<div id="store-map-modal"
     aria-labelledby="store-modal-headline"
     aria-modal="true"
     role="dialog"
     class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-sm hidden">
    
    <div class="relative w-full max-w-4xl bg-[#091426] border border-[#1c2d42] rounded-2xl shadow-2xl flex flex-col overflow-hidden max-h-[92vh] animate-in fade-in zoom-in-95 duration-200">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 bg-[#0d1c2d] border-b border-[#1c2d42] shrink-0">
            <h3 class="text-base font-bold text-white tracking-tight flex items-center gap-2" id="store-modal-headline">
                <span class="material-symbols-outlined text-[#fea619] text-xl">storefront</span>
                <span>{{ app()->getLocale() === 'ar' ? 'تحديد موقع واجهة المحل على خريطة الشارع التجاري' : 'Pin Storefront Location on Market Map' }}</span>
            </h3>
            <button type="button" id="btn-close-store-modal" aria-label="Close modal"
                    class="w-8 h-8 rounded-lg bg-[#142336] hover:bg-[#1e314b] text-slate-400 hover:text-white flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <!-- Map Viewport -->
        <div class="relative flex-1 min-h-[380px] sm:min-h-[420px] bg-[#1a293c] overflow-hidden">
            <!-- Search & GPS Floating Overlay -->
            <div class="absolute top-4 start-4 end-4 z-20 flex flex-col sm:flex-row items-center gap-2.5">
                <div id="autocomplete-slot-store" class="relative flex-1 w-full shadow-xl">
                    <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-slate-400">
                        <span class="material-symbols-outlined text-lg">search</span>
                    </span>
                    <input id="store-map-search-input"
                           type="text"
                           placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث عن الشارع، السوق التجاري، مبنى المحل...' : 'Search for street, commercial market, store building...' }}"
                           value="Abdel Aziz Street, Cairo"
                           class="w-full ps-10 pe-4 py-2.5 text-xs sm:text-sm bg-[#0d1c2d]/95 hover:bg-[#0d1c2d] focus:bg-[#0d1c2d] text-white placeholder-slate-400 rounded-xl border border-[#1c2d42] focus:border-[#fea619] focus:ring-1 focus:ring-[#fea619] outline-none shadow-lg transition-all">
                </div>

                <button type="button" id="btn-store-gps"
                        class="w-full sm:w-auto shrink-0 px-4 py-2.5 bg-[#142336]/95 hover:bg-[#1e314b] border border-[#2563EB]/40 hover:border-[#2563EB] text-[#38bdf8] hover:text-sky-300 text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 shadow-lg backdrop-blur-md transition-all active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-base">my_location</span>
                    <span>{{ app()->getLocale() === 'ar' ? 'موقع المحل الحالي (GPS)' : 'Store GPS Location' }}</span>
                </button>
            </div>

            <!-- Live Dynamic Google Map Surface -->
            <div id="gmap-viewport-merchant-store" class="absolute inset-0 z-10 w-full h-full"></div>

            <!-- Vector Map Viewport (Fallback Container) -->
            <div id="merchant-google-map-container" class="absolute inset-0 bg-[#122131]"
                 style="background-image: radial-gradient(circle at 50% 50%, rgba(254, 166, 25, 0.05) 0%, transparent 60%), linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px), linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px); background-size: 100% 100%, 48px 48px, 48px 48px;">
                <svg class="w-full h-full" preserveAspectRatio="xMidYMid slice" viewBox="0 0 900 500" xmlns="http://www.w3.org/2000/svg">
                    <rect fill="#152233" stroke="#1e334d" height="90" rx="8" width="180" x="50" y="40"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="120" rx="8" width="220" x="260" y="30"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="90" rx="8" width="310" x="520" y="50"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="150" rx="8" width="170" x="70" y="160"></rect>
                    <rect fill="#143336" stroke="#1b4b4e" height="110" rx="8" width="150" x="270" y="180"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="140" rx="8" width="210" x="470" y="170"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="130" rx="8" width="200" x="60" y="340"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="140" rx="8" width="230" x="290" y="320"></rect>
                    <rect fill="#152233" stroke="#1e334d" height="130" rx="8" width="290" x="550" y="330"></rect>

                    <path stroke="#253952" stroke-width="2.5" d="M 50 140 L 850 135"></path>
                    <path stroke="#253952" stroke-width="2.5" d="M 60 320 L 850 310"></path>
                    <path stroke="#2e4460" stroke-width="8" stroke-linecap="round" d="M 120 490 L 460 250 L 780 40"></path>
                    <path stroke="#3c5475" stroke-width="4.5" stroke-linecap="round" d="M 120 490 L 460 250 L 780 40"></path>

                    <g transform="translate(460, 250)">
                        <circle cx="0" cy="0" fill="#fea619" r="14" opacity="0.3"></circle>
                        <circle cx="0" cy="0" fill="#fea619" r="8"></circle>
                    </g>
                </svg>
            </div>

            <!-- Central Storefront Pin (Fallback Mode) -->
            <div id="fallback-store-marker-pin" class="absolute inset-0 flex items-center justify-center pointer-events-none z-30">
                <div class="relative flex flex-col items-center -translate-y-6">
                    <div class="bg-[#051424] text-white text-xs font-bold px-3.5 py-1.5 rounded-lg shadow-2xl border border-[#fea619] flex items-center gap-1.5 whitespace-nowrap">
                        <span class="material-symbols-outlined text-sm text-[#fea619]">storefront</span>
                        <span>{{ app()->getLocale() === 'ar' ? 'واجهة المحل التجاري' : 'Storefront Entrance' }}</span>
                    </div>
                    <div class="w-3 h-3 bg-[#051424] border-e border-b border-[#fea619] transform rotate-45 -mt-1.5 shadow-md"></div>
                    <div class="mt-1 relative flex items-center justify-center">
                        <div class="w-8 h-8 rounded-full bg-[#fea619] flex items-center justify-center shadow-2xl border-2 border-white animate-pulse">
                            <span class="material-symbols-outlined text-sm text-[#091426] font-bold">store</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attribution Bar -->
            <div class="absolute bottom-2 start-3 z-20 text-[10px] text-slate-400 font-semibold bg-[#091426]/90 px-2.5 py-0.5 rounded backdrop-blur-sm border border-[#1c2d42]/60">
                Google Maps Platform • Commercial Street Map • gmp_git_agentskills_v1
            </div>
        </div>

        <!-- Footer Confirmation -->
        <div class="p-4 sm:p-5 bg-[#0d1c2d] border-t border-[#1c2d42] flex flex-col sm:flex-row sm:items-center justify-between gap-4 shrink-0">
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-[#38bdf8]">
                    {{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي المحدد' : 'Selected Store Location' }}
                </p>
                <h4 id="store-modal-summary-title" class="text-sm font-bold text-white mt-0.5">
                    {{ app()->getLocale() === 'ar' ? 'شارع عبد العزيز — العتبة، القاهرة' : 'Abdel Aziz Street — Downtown Cairo' }}
                </h4>
                <p id="store-modal-summary-coords" class="text-xs text-slate-400 font-mono">
                    30.049444, 31.248611
                </p>
            </div>

            <button type="button" id="btn-confirm-store-location"
                    class="w-full sm:w-auto px-7 py-3 text-xs sm:text-sm font-extrabold text-[#091426] bg-[#fea619] hover:bg-[#e69512] active:scale-95 rounded-xl shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer">
                <span>{{ app()->getLocale() === 'ar' ? 'تأكيد موقع المحل' : 'CONFIRM STORE LOCATION' }}</span>
                <span class="material-symbols-outlined text-base rtl:rotate-180">check</span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/google-maps-manager.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapsApiKey = @json(config('services.google.maps_api_key'));
    const mapsMapId = @json(config('services.google.maps_map_id', 'DEMO_MAP_ID'));
    const currentLocale = @json(app()->getLocale());

    const modal = document.getElementById('store-map-modal');
    const btnOpen = document.getElementById('btn-open-store-map');
    const btnClose = document.getElementById('btn-close-store-modal');
    const btnConfirm = document.getElementById('btn-confirm-store-location');
    const btnGps = document.getElementById('btn-store-gps');
    const searchInput = document.getElementById('store-map-search-input');

    const latInput = document.getElementById('store-lat-input');
    const lngInput = document.getElementById('store-lng-input');
    const addressInput = document.getElementById('store-address-input');

    const previewAddress = document.getElementById('preview-store-address');
    const previewCoords = document.getElementById('preview-store-coords');
    const previewStatus = document.getElementById('preview-store-status');
    const summaryTitle = document.getElementById('store-modal-summary-title');
    const summaryCoords = document.getElementById('store-modal-summary-coords');

    let merchantMapPicker = null;
    if (mapsApiKey && window.GoogleMapPicker) {
        merchantMapPicker = new window.GoogleMapPicker({
            apiKey: mapsApiKey,
            mapId: mapsMapId,
            locale: currentLocale,
            containerId: 'gmap-viewport-merchant-store',
            fallbackContainerId: 'fallback-store-marker-pin',
            initialLat: parseFloat(latInput ? latInput.value : 30.049444) || 30.049444,
            initialLng: parseFloat(lngInput ? lngInput.value : 31.248611) || 31.248611,
            zoom: 16,
            pinLabel: @json(app()->getLocale() === 'ar' ? 'واجهة المحل الجديد' : 'New Storefront'),
            latInputId: 'store-lat-input',
            lngInputId: 'store-lng-input',
            plusCodeInputId: 'store-plus-code-input',
            plusCodeDisplayId: 'store-display-plus-code',
            searchInputId: 'store-map-search-input',
            autocompleteSlotId: 'autocomplete-slot-store',
            streetInputId: 'store-address-input',
            summaryDistrictId: 'store-modal-summary-title',
            summaryLocationId: 'store-modal-summary-coords',
            onLocationChanged: function(data) {
                if (previewAddress && data.formattedAddress) {
                    previewAddress.textContent = data.formattedAddress;
                }
                if (previewCoords && data.plusCode) {
                    previewCoords.textContent = 'Plus Code: ' + data.plusCode;
                } else if (previewCoords && data.lat && data.lng) {
                    previewCoords.textContent = 'GPS: ' + parseFloat(data.lat).toFixed(6) + ', ' + parseFloat(data.lng).toFixed(6);
                }
                if (previewStatus) {
                    previewStatus.textContent = @json(app()->getLocale() === 'ar' ? 'تم تحديد الموقع' : 'Location Pinned');
                }
            }
        });
        merchantMapPicker.init();
    }

    function openModal() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (merchantMapPicker) {
            merchantMapPicker.refresh();
        }
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    if (btnOpen) btnOpen.addEventListener('click', openModal);
    if (btnClose) btnClose.addEventListener('click', closeModal);

    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Confirm button syncs coordinates and address to form
    if (btnConfirm) {
        btnConfirm.addEventListener('click', function () {
            const currentSearch = searchInput ? searchInput.value.trim() : '';
            if (currentSearch && (!addressInput.value || addressInput.value.trim() === '')) {
                addressInput.value = currentSearch;
            }

            if (previewAddress && addressInput.value) {
                previewAddress.textContent = addressInput.value;
            }

            if (previewCoords && latInput && lngInput) {
                previewCoords.textContent = 'GPS: ' + latInput.value + ', ' + lngInput.value;
            }

            if (previewStatus) {
                previewStatus.textContent = @json(app()->getLocale() === 'ar' ? 'تم تحديد الإحداثيات' : 'GPS Pinned');
            }

            closeModal();
        });
    }

    // GPS Location
    if (btnGps) {
        btnGps.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }

            btnGps.classList.add('opacity-70');
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btnGps.classList.remove('opacity-70');
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    if (latInput) latInput.value = lat;
                    if (lngInput) lngInput.value = lng;
                    if (summaryCoords) summaryCoords.textContent = lat + ', ' + lng;
                    if (summaryTitle) summaryTitle.textContent = 'GPS: ' + lat + ', ' + lng;

                    if (merchantMapPicker) {
                        merchantMapPicker.setPosition(lat, lng, true);
                    }
                },
                function (err) {
                    btnGps.classList.remove('opacity-70');
                    alert('Could not retrieve current location.');
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    }
});
</script>
@endpush
@endsection

