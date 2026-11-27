@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة الخصائص الفنية وفلاتر البحث' : 'Product Attributes & Filters')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'admin.dashboard') }}" class="hover:text-white transition">{{ __('admin.nav.dashboard') }}</a>
                <span>/</span>
                <a href="{{ route($lp.'admin.taxonomy.index') }}" class="hover:text-white transition">{{ app()->getLocale() === 'ar' ? 'التصنيفات والخصائص' : 'Taxonomy' }}</a>
                <span>/</span>
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'الخصائص الفنية' : 'Attributes' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'الخصائص الفنية وفلاتر البحث' : 'Product Attributes & Search Filters' }}
            </h1>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a href="{{ route($lp.'admin.taxonomy.attributes.audit') }}"
               class="px-4 py-2 rounded-xl bg-[#132238] hover:bg-[#1e3557] border border-[#1e3557] text-white text-xs font-bold transition flex items-center gap-1.5">
                <span>{{ app()->getLocale() === 'ar' ? 'تدقيق اكتمال المواصفات' : 'Specification Audit' }}</span>
            </a>
            <a href="{{ route($lp.'admin.taxonomy.attributes.create') }}"
               class="px-4 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ app()->getLocale() === 'ar' ? 'إضافة خاصية جديدة' : 'New Attribute' }}</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-[#10B981]/10 border border-[#10B981]/30 text-[#10B981] text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Filters Bar -->
    <form method="GET" action="{{ route($lp.'admin.taxonomy.attributes.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 bg-[#132238] p-4 rounded-xl border border-[#1e3557]">
        <div>
            <label class="block text-[11px] text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'التصنيف' : 'Category' }}</label>
            <select name="category_id" onchange="this.form.submit()" class="w-full px-3 py-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-white text-xs outline-none">
                <option value="">{{ app()->getLocale() === 'ar' ? '-- جميع التصنيفات --' : '-- All Categories --' }}</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" {{ (string) $categoryId === (string) $c->id ? 'selected' : '' }}>
                        {{ $c->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'نوع الحقل' : 'Data Type' }}</label>
            <select name="type" onchange="this.form.submit()" class="w-full px-3 py-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-white text-xs outline-none">
                <option value="">{{ app()->getLocale() === 'ar' ? '-- جميع الأنواع --' : '-- All Types --' }}</option>
                @foreach($types as $t)
                    <option value="{{ $t->value }}" {{ $type === $t->value ? 'selected' : '' }}>
                        {{ $t->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] text-[#8B9EB7] mb-1">{{ app()->getLocale() === 'ar' ? 'ظهور كفلتر بالمتجر' : 'Storefront Filter' }}</label>
            <select name="is_filter" onchange="this.form.submit()" class="w-full px-3 py-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-white text-xs outline-none">
                <option value="">{{ app()->getLocale() === 'ar' ? '-- الكل --' : '-- All --' }}</option>
                <option value="1" {{ $isFilter === '1' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'فلاتر بحث نشطة فقط' : 'Active Filters Only' }}</option>
                <option value="0" {{ $isFilter === '0' ? 'selected' : '' }}>{{ app()->getLocale() === 'ar' ? 'غير مفعل كفلتر' : 'Not a Filter' }}</option>
            </select>
        </div>

        <div class="flex items-end">
            <a href="{{ route($lp.'admin.taxonomy.attributes.index') }}"
               class="w-full py-1.5 px-3 text-center rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-[#8B9EB7] hover:text-white text-xs font-semibold transition">
                {{ app()->getLocale() === 'ar' ? 'إعادة تعيين' : 'Reset' }}
            </a>
        </div>
    </form>

    @if ($selectedCategory && $effectiveAttributes)
        <div class="bg-[#132238] border border-[#E89725]/40 rounded-xl p-4 space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-white flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                    <span>{{ app()->getLocale() === 'ar' ? 'المواصفات الفعالة الكاملة (بما فيها الموروثة) لتصنيف:' : 'Effective Inherited Specifications for:' }}</span>
                    <span class="text-[#E89725]">{{ $selectedCategory->name }}</span>
                </h3>
                <span class="text-[11px] text-[#8B9EB7]">{{ $effectiveAttributes->count() }} {{ app()->getLocale() === 'ar' ? 'مواصفة فعالة' : 'effective specs' }}</span>
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-[#1e3557]">
                @foreach ($effectiveAttributes as $effAttr)
                    <div class="px-2.5 py-1 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-xs flex items-center gap-2">
                        <span class="font-bold text-white">{{ $effAttr->name }}</span>
                        <span class="font-mono text-[10px] text-[#8B9EB7]">{{ $effAttr->code }}</span>
                        @if ($effAttr->category_id === $selectedCategory->id)
                            <span class="px-1.5 py-0.5 rounded bg-[#10B981]/20 text-[#10B981] text-[9px] font-bold">{{ app()->getLocale() === 'ar' ? 'مباشر' : 'Direct' }}</span>
                        @else
                            <span class="px-1.5 py-0.5 rounded bg-[#3B82F6]/20 text-[#3B82F6] text-[9px] font-bold">{{ app()->getLocale() === 'ar' ? 'موروث من: ' . ($effAttr->category?->name ?? 'الأب') : 'Inherited' }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-[#8B9EB7]">
                <thead class="bg-[#0E1B2E] text-[#5D7290] border-b border-[#1e3557] uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-start">#</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'الخاصية والكود' : 'Attribute' }}</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'التصنيف' : 'Category' }}</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'نوع البيانات والوحدة' : 'Type & Unit' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'فلتر بالمتجر؟' : 'Filter?' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'نوع الفلتر' : 'Filter Widget' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'إلزامي؟' : 'Required' }}</th>
                        <th class="px-5 py-3 text-end">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($attributes as $attr)
                        <tr class="hover:bg-[#1a2d47]/50 transition">
                            <td class="px-5 py-4 font-mono text-white/50">{{ $loop->iteration }}</td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-white text-sm">{{ $attr->name }}</div>
                                <div class="text-[11px] font-mono text-[#E89725]">{{ $attr->code }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-lg bg-[#0E1B2E] text-white border border-[#1e3557] text-xs font-semibold">
                                    {{ $attr->category?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-[#0E1B2E] text-white border border-[#1e3557] text-[11px] font-mono">
                                        {{ $attr->type->value }}
                                    </span>
                                    @if($attr->unit)
                                        <span class="px-1.5 py-0.5 rounded bg-[#E89725]/10 text-[#E89725] font-bold text-[10px]">
                                            {{ $attr->unit }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($attr->is_filter)
                                    <span class="w-5 h-5 rounded-full bg-[#10B981]/20 text-[#10B981] inline-flex items-center justify-center text-xs">✓</span>
                                @else
                                    <span class="text-zinc-600">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($attr->is_filter)
                                    <span class="px-2 py-0.5 rounded-md bg-[#0E1B2E] text-[#8B9EB7] border border-[#1e3557] text-[11px]">
                                        {{ $attr->filter_type ?: 'checkbox' }}
                                    </span>
                                @else
                                    <span class="text-zinc-600">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($attr->is_required)
                                    <span class="px-2 py-0.5 rounded bg-rose-500/10 text-rose-400 font-semibold text-[10px]">
                                        {{ app()->getLocale() === 'ar' ? 'إلزامي' : 'Required' }}
                                    </span>
                                @else
                                    <span class="text-[#5D7290] text-[11px]">{{ app()->getLocale() === 'ar' ? 'اختياري' : 'Optional' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route($lp.'admin.taxonomy.attributes.edit', $attr->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] hover:border-[#E89725] text-white font-semibold text-xs transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                    <form method="POST" action="{{ route($lp.'admin.taxonomy.attributes.destroy', $attr->id) }}" onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف هذه الخاصية؟' : 'Are you sure?' }}');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/20 hover:bg-rose-500/20 text-rose-400 font-semibold text-xs transition">
                                            {{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم العثور على أي خصائص مطابقة.' : 'No attributes found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attributes->hasPages())
            <div class="p-4 border-t border-[#1e3557]">
                {{ $attributes->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

