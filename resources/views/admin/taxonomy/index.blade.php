@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة التصنيفات والخصائص والفلاتر' : 'Taxonomy, Attributes & Filters')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'التصنيفات والخصائص' : 'Taxonomy & Attributes' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-[#E89725]/10 text-[#E89725] flex items-center justify-center border border-[#E89725]/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                </span>
                <span>{{ app()->getLocale() === 'ar' ? 'منظومة التصنيفات والخصائص وفلاتر البحث' : 'Marketplace Taxonomy & Classification' }}</span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-1">
                {{ app()->getLocale() === 'ar' ? 'إدارة مركزية متكاملة لربط: أنواع المتاجر ← التصنيفات الرئيسية ← الأقسام الفرعية ← الخصائص الفنية ← فلاتر الزبائن.' : 'Manage hierarchy: Store Types → Categories → Subcategories → Product Attributes → Customer Filters.' }}
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route($lp.'admin.taxonomy.store_types.create') }}"
               class="px-3.5 py-2 rounded-xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725] text-white text-xs font-semibold transition flex items-center gap-1.5">
                <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'نوع متجر جديد' : 'New Store Type' }}</span>
            </a>
            <a href="{{ route($lp.'admin.taxonomy.categories.create') }}"
               class="px-3.5 py-2 rounded-xl bg-[#132238] border border-[#1e3557] hover:border-[#E89725] text-white text-xs font-semibold transition flex items-center gap-1.5">
                <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'تصنيف جديد' : 'New Category' }}</span>
            </a>
            <a href="{{ route($lp.'admin.taxonomy.attributes.create') }}"
               class="px-3.5 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'خاصية جديدة' : 'New Attribute' }}</span>
            </a>
        </div>
    </div>

    <!-- Quick Overview Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'أنواع المتاجر' : 'Store Types' }}</span>
            <div class="text-2xl font-bold text-white">{{ $storeTypesCount }}</div>
            <a href="{{ route($lp.'admin.taxonomy.store_types.index') }}" class="text-[11px] text-[#E89725] hover:underline mt-1 inline-block">
                {{ app()->getLocale() === 'ar' ? 'عرض القائمة' : 'View all' }} &rarr;
            </a>
        </div>

        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'التصنيفات الرئيسية' : 'Root Categories' }}</span>
            <div class="text-2xl font-bold text-white">{{ $rootCategoriesCount }}</div>
            <a href="{{ route($lp.'admin.taxonomy.categories.index', ['parent_id' => 'root']) }}" class="text-[11px] text-[#E89725] hover:underline mt-1 inline-block">
                {{ app()->getLocale() === 'ar' ? 'تصفح الأقسام' : 'Browse roots' }} &rarr;
            </a>
        </div>

        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'الأقسام الفرعية' : 'Subcategories' }}</span>
            <div class="text-2xl font-bold text-white">{{ $subcategoriesCount }}</div>
            <a href="{{ route($lp.'admin.taxonomy.categories.index') }}" class="text-[11px] text-[#E89725] hover:underline mt-1 inline-block">
                {{ app()->getLocale() === 'ar' ? 'عرض الشجرة' : 'View tree' }} &rarr;
            </a>
        </div>

        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'الخصائص الفنية' : 'Product Attributes' }}</span>
            <div class="text-2xl font-bold text-white">{{ $attributesCount }}</div>
            <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}" class="text-[11px] text-[#E89725] hover:underline mt-1 inline-block">
                {{ app()->getLocale() === 'ar' ? 'إدارة الخصائص' : 'Manage attributes' }} &rarr;
            </a>
        </div>

        <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557]">
            <span class="text-xs text-[#8B9EB7] block mb-1">{{ app()->getLocale() === 'ar' ? 'فلاتر المتجر النشطة' : 'Active Facet Filters' }}</span>
            <div class="text-2xl font-bold text-[#10B981]">{{ $filterAttributesCount }}</div>
            <a href="{{ route($lp.'admin.taxonomy.attributes.index', ['is_filter' => '1']) }}" class="text-[11px] text-[#E89725] hover:underline mt-1 inline-block">
                {{ app()->getLocale() === 'ar' ? 'إدارة الفلاتر' : 'Configure filters' }} &rarr;
            </a>
        </div>
    </div>

    <!-- Navigation Hub Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- 1. Store Types Card -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-col justify-between space-y-4 hover:border-[#E89725]/50 transition">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-[#E89725]/10 text-[#E89725] flex items-center justify-center font-bold">
                    1
                </div>
                <h2 class="text-lg font-bold text-white">{{ app()->getLocale() === 'ar' ? 'أنواع المتاجر (Store Types)' : 'Store Types & Permissions' }}</h2>
                <p class="text-xs text-[#8B9EB7] leading-relaxed">
                    {{ app()->getLocale() === 'ar' ? 'تحدد الأنشطة التجارية للمتاجر، وتتحكم في مصفوفة التصنيفات المسموح لكل تاجر بعرض منتجاته ضمنها.' : 'Define merchant business classifications and control the permitted categories matrix for each store type.' }}
                </p>
            </div>
            <div class="pt-2 border-t border-[#1e3557] flex items-center justify-between">
                <span class="text-xs text-[#8B9EB7]">{{ $storeTypesCount }} {{ app()->getLocale() === 'ar' ? 'أنواع مسجلة' : 'types' }}</span>
                <a href="{{ route($lp.'admin.taxonomy.store_types.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] hover:border-[#E89725] text-white text-xs font-semibold transition">
                    {{ app()->getLocale() === 'ar' ? 'إدارة أنواع المتاجر' : 'Manage Store Types' }} &rarr;
                </a>
            </div>
        </div>

        <!-- 2. Categories Card -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-col justify-between space-y-4 hover:border-[#E89725]/50 transition">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-[#E89725]/10 text-[#E89725] flex items-center justify-center font-bold">
                    2
                </div>
                <h2 class="text-lg font-bold text-white">{{ app()->getLocale() === 'ar' ? 'شجرة التصنيفات (Categories Tree)' : 'Categories & Subcategories' }}</h2>
                <p class="text-xs text-[#8B9EB7] leading-relaxed">
                    {{ app()->getLocale() === 'ar' ? 'بناء الهيكل الشجري للمنصة (أقسام رئيسية وفرعية)، وتخصيص كل قسم لمختلف أنواع المتاجر بدون قيود أحادية.' : 'Build multi-level hierarchy (Root & Subcategories) and bind each category to multiple store types.' }}
                </p>
            </div>
            <div class="pt-2 border-t border-[#1e3557] flex items-center justify-between">
                <span class="text-xs text-[#8B9EB7]">{{ $rootCategoriesCount + $subcategoriesCount }} {{ app()->getLocale() === 'ar' ? 'تصنيفاً' : 'categories' }}</span>
                <a href="{{ route($lp.'admin.taxonomy.categories.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] hover:border-[#E89725] text-white text-xs font-semibold transition">
                    {{ app()->getLocale() === 'ar' ? 'إدارة التصنيفات' : 'Manage Categories' }} &rarr;
                </a>
            </div>
        </div>

        <!-- 3. Attributes & Filters Card -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-col justify-between space-y-4 hover:border-[#E89725]/50 transition">
            <div class="space-y-2">
                <div class="w-10 h-10 rounded-xl bg-[#E89725]/10 text-[#E89725] flex items-center justify-center font-bold">
                    3
                </div>
                <h2 class="text-lg font-bold text-white">{{ app()->getLocale() === 'ar' ? 'الخصائص الفنية وفلاتر البحث' : 'Product Attributes & Search Filters' }}</h2>
                <p class="text-xs text-[#8B9EB7] leading-relaxed">
                    {{ app()->getLocale() === 'ar' ? 'تحديد الخصائص والمواصفات الفنية لكل تصنيف (سعة، شاشة، مقاس، سرعة، إلخ) وتحويلها تلقائياً لفلاتر تسوق للزبائن.' : 'Configure specifications per category (measurements, ranges, select, booleans) and project them as storefront facets.' }}
                </p>
            </div>
            <div class="pt-2 border-t border-[#1e3557] flex items-center justify-between">
                <span class="text-xs text-[#8B9EB7]">{{ $attributesCount }} {{ app()->getLocale() === 'ar' ? 'خاصية معرفة' : 'attributes' }}</span>
                <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}"
                   class="px-4 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] hover:border-[#E89725] text-white text-xs font-semibold transition">
                    {{ app()->getLocale() === 'ar' ? 'إدارة الخصائص والفلاتر' : 'Manage Attributes' }} &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

