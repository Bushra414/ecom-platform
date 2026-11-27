@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعديل نوع المتجر' : 'Edit Store Type')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center gap-2 text-xs text-[#8B9EB7]">
        <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
        <span>/</span>
        <a href="{{ route($lp.'admin.taxonomy.store_types.index') }}" class="hover:text-white transition">{{ app()->getLocale() === 'ar' ? 'أنواع المتاجر' : 'Store Types' }}</a>
        <span>/</span>
        <span class="text-white font-medium">{{ $storeType->name }}</span>
    </div>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-6 sm:p-8 space-y-6">
        <div>
            <h1 class="text-xl font-bold text-white">{{ app()->getLocale() === 'ar' ? 'تعديل نوع المتجر' : 'Edit Store Type' }}: {{ $storeType->name }}</h1>
            <p class="text-xs text-[#8B9EB7] mt-1">{{ app()->getLocale() === 'ar' ? 'تعديل تفاصيل النشاط التجاري والتصنيفات المسموح بها.' : 'Update store type attributes and permitted categories.' }}</p>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route($lp.'admin.taxonomy.store_types.update', $storeType->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالعربية *' : 'Name (Arabic) *' }}</label>
                    <input type="text" name="name_ar" value="{{ old('name_ar', $storeType->name_ar) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الاسم بالإنجليزية *' : 'Name (English) *' }}</label>
                    <input type="text" name="name_en" value="{{ old('name_en', $storeType->name_en) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'المعرف الفريد (Slug)' : 'Slug' }}</label>
                    <input type="text" name="slug" value="{{ old('slug', $storeType->slug) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm font-mono focus:border-[#E89725] outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'أيقونة الأفاتار' : 'Icon' }}</label>
                    <input type="text" name="icon" value="{{ old('icon', $storeType->icon) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الوصف بالعربية' : 'Description (Arabic)' }}</label>
                    <textarea name="description_ar" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">{{ old('description_ar', $storeType->description_ar) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الوصف بالإنجليزية' : 'Description (English)' }}</label>
                    <textarea name="description_en" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">{{ old('description_en', $storeType->description_en) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">{{ app()->getLocale() === 'ar' ? 'الترتيب' : 'Sort Order' }}</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $storeType->sort_order) }}" min="0"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:border-[#E89725] outline-none">
                </div>

                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2.5 text-xs text-white font-medium cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $storeType->is_active) ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                        <span>{{ app()->getLocale() === 'ar' ? 'نوع المتجر مفعل ونشط للمستأجرين' : 'Active and available during onboarding' }}</span>
                    </label>
                </div>
            </div>

            <!-- Category Permitted Matrix -->
            <div class="pt-4 border-t border-[#1e3557] space-y-3">
                <div>
                    <h2 class="text-sm font-bold text-white">{{ app()->getLocale() === 'ar' ? 'مصفوفة التصنيفات المسموح بها لهذا النوع' : 'Permitted Categories Assignment' }}</h2>
                    <p class="text-xs text-[#8B9EB7]">{{ app()->getLocale() === 'ar' ? 'حدد التصنيفات التي يستطيع التاجر المسجل تحت هذا النشاط عرض وتقديم منتجاته فيها.' : 'Select categories available to merchants of this store type.' }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 p-4 rounded-xl bg-[#0E1B2E] border border-[#1e3557] max-h-96 overflow-y-auto">
                    @foreach($categories as $cat)
                        <div class="p-2.5 rounded-lg bg-[#132238]/60 border border-[#1e3557]/60 text-xs space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <label class="flex items-start gap-2.5 cursor-pointer font-bold text-white flex-1">
                                    <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}"
                                           {{ in_array($cat->id, old('category_ids', $selectedCategoryIds)) ? 'checked' : '' }}
                                           class="mt-0.5 rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                                    <span>{{ $cat->name }} <span class="text-[10px] text-[#5D7290] font-normal">({{ app()->getLocale() === 'ar' ? 'رئيسي' : 'Root' }})</span></span>
                                </label>
                                <label class="inline-flex items-center gap-1 text-[10px] text-[#E89725] cursor-pointer shrink-0" title="{{ app()->getLocale() === 'ar' ? 'شمل كافة الفروع التابعة تلقائياً' : 'Include all descendant subcategories automatically' }}">
                                    <input type="checkbox" name="include_descendants_ids[]" value="{{ $cat->id }}"
                                           {{ !empty($includeDescendantsMap[$cat->id]) ? 'checked' : '' }}
                                           class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                                    <span>{{ app()->getLocale() === 'ar' ? 'كامل الفرع' : 'Branch' }}</span>
                                </label>
                            </div>

                            @if($cat->children->isNotEmpty())
                                <div class="ps-4 pt-1 space-y-1.5 border-t border-[#1e3557]/40">
                                    @foreach($cat->children as $child)
                                        <div class="flex items-center justify-between gap-1 text-[11px]">
                                            <label class="flex items-center gap-2 cursor-pointer text-[#8B9EB7] hover:text-white flex-1">
                                                <input type="checkbox" name="category_ids[]" value="{{ $child->id }}"
                                                       {{ in_array($child->id, old('category_ids', $selectedCategoryIds)) ? 'checked' : '' }}
                                                       class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                                                <span>{{ $child->name }}</span>
                                            </label>
                                            @if($child->children->isNotEmpty())
                                                <label class="inline-flex items-center gap-1 text-[9px] text-[#E89725] cursor-pointer shrink-0">
                                                    <input type="checkbox" name="include_descendants_ids[]" value="{{ $child->id }}"
                                                           {{ !empty($includeDescendantsMap[$child->id]) ? 'checked' : '' }}
                                                           class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#0E1B2E] border-[#1e3557]">
                                                    <span>{{ app()->getLocale() === 'ar' ? 'فروع' : 'Branch' }}</span>
                                                </label>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-[#1e3557] flex items-center justify-end gap-3">
                <a href="{{ route($lp.'admin.taxonomy.store_types.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-[#8B9EB7] hover:text-white text-xs font-semibold transition">
                    {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
                </a>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm">
                    {{ app()->getLocale() === 'ar' ? 'تحديث نوع المتجر' : 'Update Store Type' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

