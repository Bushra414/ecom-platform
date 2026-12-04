@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعديل التصنيف' : 'Edit Category')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
        <span>/</span>
        <a href="{{ route($lp.'admin.taxonomy.categories.index') }}" class="hover:text-white transition">{{ app()->getLocale() === 'ar' ? 'التصنيفات' : 'Categories' }}</a>
        <span>/</span>
        <span class="text-white font-medium">{{ $category->name }}</span>
    </div>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-6 sm:p-8 space-y-6">
        <div>
            <h1 class="text-xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'تعديل بيانات التصنيف' : 'Edit Category' }}: {{ $category->name }}</h1>
            <p class="text-xs text-[#8B9EB7] mt-1">{{ app()->getLocale() === 'ar' ? 'تعديل الاسم أو القسم الأب أو أنواع المتاجر المسموح لها.' : 'Update category details and store type associations.' }}</p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route($lp.'admin.taxonomy.categories.update', $category->id) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'القسم الأب (Parent Category)' : 'Parent Category' }}</label>
                    <select name="parent_id" class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                        <option value="">{{ app()->getLocale() === 'ar' ? '-- قسم رئيسي مستقل (Root Department) --' : '-- Root Department (No Parent) --' }}</option>
                        @foreach($selectorCategories as $catOption)
                            @if($catOption['id'] != $category->id)
                                <option value="{{ $catOption['id'] }}" {{ old('parent_id', $category->parent_id) == $catOption['id'] ? 'selected' : '' }}>
                                    {{ str_repeat('— ', $catOption['depth'] ?? 0) }} {{ app()->getLocale() === 'ar' ? $catOption['name_ar'] : $catOption['name_en'] }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم التصنيف بالعربية *' : 'Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $category->name_ar) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'اسم التصنيف بالإنجليزية *' : 'Name (English) *' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en', $category->name_en) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'المعرف اللطيف (Slug)' : 'Slug' }}</label>
                    <input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm font-mono focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'رمز الأيقونة (Material Icon)' : 'Material Icon' }}</label>
                    <input type="text" name="icon" value="{{ old('icon', $category->icon) }}" placeholder="e.g. devices, tv, smartphone"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm font-mono focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Sort Order' }}</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" min="0"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الوصف بالعربية' : 'Description (Arabic)' }}</label>
                    <input type="text" name="description_ar" value="{{ old('description_ar', $category->description_ar) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div class="sm:col-span-2 space-y-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'صورة التصنيف (للموقع والتطبيق)' : 'Category Image (Website & Mobile App)' }}</label>
                    @if(!empty($category->image_key))
                        @php
                            $currentCatImg = \App\Services\ProductImageResolver::resolveCategoryImage($category->image_key, $category->slug);
                        @endphp
                        <div class="flex items-center gap-4 p-3 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                            <img src="{{ $currentCatImg }}" alt="{{ $category->name }}" class="w-16 h-16 rounded-lg object-cover border border-[#1e3557]">
                            <label class="flex items-center gap-2 text-xs text-rose-400 cursor-pointer">
                                <input type="checkbox" name="remove_image" value="1" class="rounded bg-[#132238] border-[#1e3557]">
                                <span>{{ app()->getLocale() === 'ar' ? 'إزالة الصورة الحالية' : 'Remove current image' }}</span>
                            </label>
                        </div>
                    @endif
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                           class="w-full px-3.5 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#E89725] file:text-[#0E1B2E] hover:file:bg-[#d6861d]">
                </div>

                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                    <label class="flex items-center gap-2.5 text-xs text-white font-medium cursor-pointer p-3 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'مفعل في المنصة (Active)' : 'Active Status' }}</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-xs text-white font-medium cursor-pointer p-3 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                        <input type="checkbox" name="is_assignable" value="1" {{ old('is_assignable', $category->is_assignable) ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'قابل لإسناد المنتجات (Assignable Leaf)' : 'Assignable for Products' }}</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-xs text-white font-medium cursor-pointer p-3 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                        <input type="checkbox" name="is_nav_visible" value="1" {{ old('is_nav_visible', $category->is_nav_visible) ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'يظهر في قائمة التصفح (Nav Visible)' : 'Visible in Navigation' }}</span>
                    </label>
                </div>
            </div>

            <!-- Store Types Associated -->
            <div class="pt-4 border-t border-[#1e3557] space-y-3">
                <div>
                    <h2 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'أنواع المتاجر المسموح لها بهذا التصنيف' : 'Permitted Store Types' }}</h2>
                    <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'يمكن ربط هذا التصنيف بعدة أنشطة تجارية (مثل الأجهزة المنزلية، وتجار التجزئة العامين).' : 'Assign to multiple store types.' }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557]">
                    @foreach($storeTypes as $st)
                        <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-[#132238] cursor-pointer text-xs">
                            <input type="checkbox" name="store_type_ids[]" value="{{ $st->id }}"
                                   {{ in_array($st->id, old('store_type_ids', $selectedStoreTypeIds)) ? 'checked' : '' }}
                                   class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                            <span class="font-bold text-white">{{ $st->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-[#1e3557] flex items-center justify-end gap-3">
                <a href="{{ route($lp.'admin.taxonomy.categories.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-[#8B9EB7] hover:text-white text-xs font-semibold transition">
                    {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                </a>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm">
                    {{ app()->getLocale() === 'ar' ? 'تحديث التصنيف' : 'Update Category' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

