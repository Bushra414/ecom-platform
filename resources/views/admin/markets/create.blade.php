@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إضافة سوق تجاري جديد' : 'New Commercial District')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.dashboard') }}" class="hover:text-white transition">
            {{ __('admin.nav.dashboard') }}
        </a>
        <span>/</span>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.index') }}" class="hover:text-white transition">
            {{ __('admin.nav.markets') }}
        </a>
        <span>/</span>
        <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'إضافة سوق جديد' : 'Create District' }}</span>
    </div>

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ app()->getLocale() === 'ar' ? 'إضافة سوق أو شارع تجاري جديد' : 'Add New Commercial District' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'تعريف وتوثيق التجمع التجاري الحقيقي، إحداثيات الموقع، والأنشطة المتخصصة.' : 'Define physical commercial hub, GPS coordinates, and market specialties.' }}
            </p>
        </div>
        <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
            {{ app()->getLocale() === 'ar' ? 'إلغاء والعودة' : 'Cancel & Back' }}
        </a>
    </div>

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
            <p class="font-bold mb-1">{{ app()->getLocale() === 'ar' ? 'يرجى مراجعة وتصحيح الأخطاء التالية:' : 'Please fix the following validation errors:' }}</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- General Information Card -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                {{ app()->getLocale() === 'ar' ? 'البيانات الأساسية للمركز التجاري' : 'Basic District Information' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'اسم السوق بالعربية *' : 'District Name (Arabic) *' }}
                    </label>
                    <input type="text" name="name_ar" value="{{ old('name_ar') }}" required
                           placeholder="مثال: شارع عبد العزيز"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'اسم السوق بالإنجليزية' : 'District Name (English)' }}
                    </label>
                    <input type="text" name="name_en" value="{{ old('name_en') }}"
                           placeholder="e.g. Abdel Aziz Street"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'المدينة التابع لها *' : 'Associated City *' }}
                    </label>
                    <select name="city_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="">{{ app()->getLocale() === 'ar' ? 'اختر المدينة' : 'Select City' }}</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" {{ old('city_id') == $city->id ? 'selected' : '' }}>
                                {{ app()->getLocale() === 'ar' ? $city->name_ar : ($city->name_en ?: $city->name_ar) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'الرابط المخصص (Slug)' : 'Custom Slug' }}
                    </label>
                    <input type="text" name="slug" value="{{ old('slug') }}"
                           placeholder="abdel-aziz-street"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">
                    <span class="text-[10px] text-[#5D7290] mt-1 block">{{ app()->getLocale() === 'ar' ? 'يُترك فارغاً للإنشاء التلقائي' : 'Leave empty for auto generation' }}</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'الحالة التشغيلية *' : 'Operational Status *' }}
                    </label>
                    <select name="status" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'نشط ومفتوح' : 'Active' }}</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'متوقف مؤقتاً' : 'Inactive' }}</option>
                        <option value="coming_soon" {{ old('status') === 'coming_soon' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'قريباً' : 'Coming Soon' }}</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'الوصف بالعربية' : 'Description (Arabic)' }}
                    </label>
                    <textarea name="description_ar" rows="3"
                              placeholder="نبذة عن السوق التجاري وما يشتهر به من منتجات..."
                              class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">{{ old('description_ar') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'الوصف بالإنجليزية' : 'Description (English)' }}
                    </label>
                    <textarea name="description_en" rows="3"
                              placeholder="Brief market overview, specialties, and commercial importance..."
                              class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">{{ old('description_en') }}</textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                    {{ app()->getLocale() === 'ar' ? 'ملاحظات مواعيد وساعات العمل' : 'Opening Hours Note' }}
                </label>
                <input type="text" name="opening_hours_note" value="{{ old('opening_hours_note') }}"
                       placeholder="مثال: يومياً من 10 صباحاً حتى 11 مساءً، الجمعة من 1 ظهراً"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                    {{ app()->getLocale() === 'ar' ? 'صورة الغلاف / البانر' : 'Banner Image' }}
                </label>
                <input type="file" name="banner_image" accept="image/*"
                       class="w-full text-xs text-[#8B9EB7] file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
            </div>
        </div>

        <!-- Geography & Coordinates Card -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                {{ app()->getLocale() === 'ar' ? 'الموقع الجغرافي والحدود' : 'Geographical Location & Boundaries' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'خط العرض (Latitude)' : 'Latitude' }}
                    </label>
                    <input type="text" name="latitude" value="{{ old('latitude') }}"
                           placeholder="30.0444"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ app()->getLocale() === 'ar' ? 'خط الطول (Longitude)' : 'Longitude' }}
                    </label>
                    <input type="text" name="longitude" value="{{ old('longitude') }}"
                           placeholder="31.2357"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                    {{ app()->getLocale() === 'ar' ? 'إحداثيات المضلع الجغرافي (JSON Polygon Boundaries)' : 'Geographical Boundary Coordinates (JSON)' }}
                </label>
                <textarea name="boundary_coordinates" rows="3"
                          placeholder='[[30.045, 31.235], [30.046, 31.237], [30.042, 31.238], [30.041, 31.234]]'
                          class="w-full px-3.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono placeholder-[#5D7290] focus:border-[#E89725] focus:ring-1 focus:ring-[#E89725] outline-none">{{ old('boundary_coordinates') }}</textarea>
                <span class="text-[11px] text-[#5D7290] mt-1 block">
                    {{ app()->getLocale() === 'ar' ? 'ملاحظة: حدود السوق تستخدم للتعريف الجغرافي وربط المتاجر، ولا تقيّد أهلية توصيل الطلبات.' : 'Note: District boundaries are used for store organization and visualization, and do not restrict delivery eligibility.' }}
                </span>
            </div>
        </div>

        <!-- Assigned Categories & Specialties -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <h2 class="text-sm font-bold text-white border-b border-[#1e3557] pb-3 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                {{ app()->getLocale() === 'ar' ? 'الأنشطة والتصنيفات المتخصصة بالسوق' : 'Market Specialties & Categories' }}
            </h2>

            <p class="text-xs text-[#8B9EB7]">
                {{ app()->getLocale() === 'ar' ? 'حدد التصنيفات الرئيسية التي يشتهر بها هذا السوق التجاري لتسهيل الاستكشاف المقارن للعملاء:' : 'Select primary categories that this commercial street is famous for:' }}
            </p>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-56 overflow-y-auto p-1">
                @foreach($categories as $category)
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] hover:border-[#E89725]/40 cursor-pointer transition">
                        <input type="checkbox" name="category_ids[]" value="{{ $category->id }}"
                               {{ in_array($category->id, old('category_ids', [])) ? 'checked' : '' }}
                               class="rounded bg-[#132238] border-[#1e3557] text-[#E89725] focus:ring-[#E89725]">
                        <span class="text-xs text-white">
                            {{ app()->getLocale() === 'ar' ? $category->name_ar : ($category->name_en ?: $category->name_ar) }}
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Submit Bar -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.markets.index') }}"
               class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-[#132238] hover:bg-[#182a45] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-sm">
                {{ app()->getLocale() === 'ar' ? 'حفظ وإنشاء السوق' : 'Save & Create District' }}
            </button>
        </div>
    </form>
</div>
@endsection

