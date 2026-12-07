@extends('store.layout.app')

@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $pageTitle = $isAr ? 'جميع الأقسام' : 'All Categories';
@endphp

@section('title', $pageTitle . ' — Shaabyati Egypt')

@section('content')
<div class="max-w-[1440px] mx-auto px-3 sm:px-6 py-space-md">
    <!-- Breadcrumb -->
    @include('store.components.breadcrumb', [
        'items' => [
            ['label' => $pageTitle, 'url' => ''],
        ],
    ])

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#091426] tracking-tight">
                {{ $pageTitle }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                {{ $isAr ? 'تصفح جميع أقسام السوق المصري والفئات الفرعية المتاحة' : 'Browse all Egyptian marketplace departments and subcategories' }}
            </p>
        </div>
        <span class="text-xs font-semibold text-slate-500">
            {{ $categories->count() }} {{ $isAr ? 'قسم رئيسي' : 'Departments' }}
        </span>
    </div>

    @if ($categories->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5">
            @foreach ($categories as $cat)
                @php
                    $catName = $isAr ? $cat['name_ar'] : $cat['name_en'];
                    $catUrl = route($lp.'categories.show', ['category' => $cat['slug']]);
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-col gap-3.5 hover:border-[#FEA619]/70 hover:shadow-md transition-all">
                    <a href="{{ $catUrl }}" class="group flex items-center gap-3.5">
                        <div class="w-16 h-16 rounded-xl overflow-hidden bg-[#F4F6FA] shrink-0 border border-slate-100">
                            <img src="{{ $cat['image'] }}"
                                 alt="{{ $catName }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-bold text-[#091426] group-hover:text-[#D77A0A] transition-colors line-clamp-2">
                                {{ $catName }}
                            </h2>
                            <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-slate-500 mt-1">
                                <span>{{ $isAr ? 'تصفح القسم' : 'View Department' }}</span>
                                <span class="material-symbols-outlined text-xs rtl-flip">arrow_forward</span>
                            </span>
                        </div>
                    </a>

                    @if (! empty($cat['children']))
                        <div class="flex flex-wrap gap-1.5 pt-2.5 border-t border-slate-100">
                            @foreach ($cat['children'] as $child)
                                @php $childName = $isAr ? $child['name_ar'] : $child['name_en']; @endphp
                                <a href="{{ route($lp.'categories.subcategory', ['category' => $cat['slug'], 'subcategory' => $child['slug']]) }}"
                                   class="text-[11px] font-medium text-slate-600 hover:text-[#091426] bg-[#F4F6FA] hover:bg-[#FEA619]/20 px-2.5 py-1 rounded-full transition-colors">
                                    {{ $childName }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            {{ $isAr ? 'لا توجد أقسام متاحة حالياً.' : 'No categories are available right now.' }}
        </div>
    @endif
</div>
@endsection
