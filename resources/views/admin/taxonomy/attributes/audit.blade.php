@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تدقيق اكتمال مواصفات الكتالوج' : 'Catalog Specification Audit')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isArabic = app()->getLocale() === 'ar';
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
                <span>/</span>
                <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}" class="hover:text-white transition">{{ $isArabic ? 'الخصائص الفنية' : 'Attributes' }}</a>
                <span>/</span>
                <span class="text-white font-medium">{{ $isArabic ? 'تدقيق الاكتمال' : 'Specification Audit' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ $isArabic ? 'تدقيق اكتمال مواصفات المنتجات' : 'Catalog Specification Completeness Audit' }}
            </h1>
        </div>

        <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}"
           class="px-4 py-2 rounded-xl bg-[#132238] border border-[#1e3557] text-xs font-bold text-white hover:border-[#E89725] transition self-start sm:self-auto">
            {{ $isArabic ? 'العودة لقوالب المواصفات' : 'Back to Specification Templates' }}
        </a>
    </div>

    <form method="GET" action="{{ route($lp.'admin.taxonomy.attributes.audit') }}" class="bg-[#132238] p-4 rounded-xl border border-[#1e3557] flex flex-wrap items-end gap-3">
        <div class="min-w-[240px] flex-1">
            <label class="block text-[11px] text-[#8B9EB7] mb-1">{{ $isArabic ? 'تصفية حسب التصنيف' : 'Filter by Category' }}</label>
            <select name="category_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-white text-xs outline-none">
                <option value="">{{ $isArabic ? '-- جميع التصنيفات --' : '-- All Categories --' }}</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) $categoryId === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-[#8B9EB7]">
                <thead class="bg-[#0E1B2E] text-[#5D7290] border-b border-[#1e3557] uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-start">{{ $isArabic ? 'المنتج' : 'Product' }}</th>
                        <th class="px-5 py-3 text-start">{{ $isArabic ? 'التصنيف' : 'Category' }}</th>
                        <th class="px-5 py-3 text-start">{{ $isArabic ? 'نسبة الاكتمال' : 'Completeness' }}</th>
                        <th class="px-5 py-3 text-start">{{ $isArabic ? 'مواصفات إلزامية مفقودة' : 'Missing Required' }}</th>
                        <th class="px-5 py-3 text-start">{{ $isArabic ? 'موصى بها مفقودة' : 'Missing Recommended' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]/60">
                    @forelse($auditRows as $row)
                        @php
                            $prod = $row['product'];
                            $comp = $row['completeness'];
                            $score = $comp['score'];
                            $scoreClass = $score >= 80 ? 'text-emerald-400 bg-emerald-500/10 border-emerald-500/30' : ($score >= 50 ? 'text-amber-400 bg-amber-500/10 border-amber-500/30' : 'text-rose-400 bg-rose-500/10 border-rose-500/30');
                        @endphp
                        <tr class="hover:bg-[#0E1B2E]/40 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-white">{{ $prod->name }}</div>
                                <div class="text-[11px] font-mono text-[#5D7290]">{{ $prod->public_id }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-white">{{ $prod->primaryCategory?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $scoreClass }}">
                                    {{ $score }}% ({{ $comp['filled_count'] }}/{{ $comp['total_expected'] }})
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($comp['missing_required']->isEmpty())
                                    <span class="text-emerald-400 font-semibold">{{ $isArabic ? 'مكتمل' : 'Complete' }}</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($comp['missing_required'] as $attr)
                                            <span class="px-2 py-0.5 rounded bg-rose-500/10 border border-rose-500/20 text-rose-300 text-[10px]">
                                                {{ $attr->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if($comp['missing_recommended']->isEmpty())
                                    <span class="text-[#5D7290]">—</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($comp['missing_recommended'] as $attr)
                                            <span class="px-2 py-0.5 rounded bg-amber-500/10 border border-amber-500/20 text-amber-300 text-[10px]">
                                                {{ $attr->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-[#5D7290]">
                                {{ $isArabic ? 'لا توجد منتجات مطابقة للفحص.' : 'No products found to audit.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
