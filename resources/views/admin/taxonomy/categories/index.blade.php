@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'شجرة التصنيفات والأقسام' : 'Categories & Subcategories')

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
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'التصنيفات' : 'Categories' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'شجرة التصنيفات والأقسام الفرعية' : 'Product Categories & Subcategories' }}
            </h1>
        </div>

        <a href="{{ route($lp.'admin.taxonomy.categories.create') }}"
           class="px-4 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm flex items-center gap-1.5 self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>{{ app()->getLocale() === 'ar' ? 'إضافة تصنيف جديد' : 'New Category' }}</span>
        </a>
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

    <!-- Category Filter Bar -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route($lp.'admin.taxonomy.categories.index') }}"
           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ empty($parentId) ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-[#132238] border border-[#1e3557] text-[#8B9EB7] hover:text-white' }}">
            {{ app()->getLocale() === 'ar' ? 'جميع التصنيفات' : 'All Categories' }}
        </a>
        <a href="{{ route($lp.'admin.taxonomy.categories.index', ['parent_id' => 'root']) }}"
           class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $parentId === 'root' ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-[#132238] border border-[#1e3557] text-[#8B9EB7] hover:text-white' }}">
            {{ app()->getLocale() === 'ar' ? 'الأقسام الرئيسية فقط' : 'Root Only' }}
        </a>
        @foreach($rootCategories as $rc)
            <a href="{{ route($lp.'admin.taxonomy.categories.index', ['parent_id' => $rc->id]) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ (string) $parentId === (string) $rc->id ? 'bg-[#E89725] text-[#0E1B2E]' : 'bg-[#132238] border border-[#1e3557] text-[#8B9EB7] hover:text-white' }}">
                {{ $rc->name }}
            </a>
        @endforeach
    </div>

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-[#8B9EB7]">
                <thead class="bg-[#0E1B2E] text-[#5D7290] border-b border-[#1e3557] uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-start">#</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'التصنيف' : 'Category' }}</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'القسم الرئيسي' : 'Parent Category' }}</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'أنواع المتاجر المرتبطة' : 'Permitted Store Types' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'الخصائص' : 'Attributes' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'المنتجات' : 'Products' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th class="px-5 py-3 text-end">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($categories as $cat)
                        <tr class="hover:bg-[#1a2d47]/50 transition">
                            <td class="px-5 py-4 font-mono text-white/50">{{ $loop->iteration }}</td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-white text-sm flex items-center gap-2">
                                    @if($cat->parent_id)
                                        <span class="text-[#E89725] font-mono">↳</span>
                                    @endif
                                    <span>{{ $cat->name }}</span>
                                </div>
                                <div class="text-[11px] font-mono text-[#5D7290]">{{ $cat->slug }}</div>
                            </td>
                            <td class="px-5 py-4">
                                @if($cat->parent)
                                    <span class="px-2.5 py-1 rounded-lg bg-[#0E1B2E] text-white border border-[#1e3557] text-xs font-semibold">
                                        {{ $cat->parent->name }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-[#E89725]/10 text-[#E89725] border border-[#E89725]/20 text-[11px] font-bold">
                                        {{ app()->getLocale() === 'ar' ? 'قسم رئيسي (Root)' : 'Root Category' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1 max-w-xs">
                                    @forelse($cat->storeTypes as $st)
                                        <span class="px-2 py-0.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-[10px] text-[#8B9EB7]">
                                            {{ $st->name }}
                                        </span>
                                    @empty
                                        <span class="text-[#5D7290] italic text-[10px]">{{ app()->getLocale() === 'ar' ? 'عام / غير مقيد' : 'Open / None' }}</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <a href="{{ route($lp.'admin.taxonomy.attributes.index', ['category_id' => $cat->id]) }}"
                                   class="px-2 py-0.5 rounded-md bg-[#0E1B2E] text-[#E89725] hover:underline font-bold text-xs border border-[#1e3557]">
                                    {{ $cat->custom_attributes_count }}
                                </a>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2 py-0.5 rounded-md bg-[#0E1B2E] text-white font-bold text-xs border border-[#1e3557]">
                                    {{ $cat->products_count }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($cat->is_active)
                                    <span class="px-2 py-0.5 rounded-md bg-[#10B981]/10 text-[#10B981] border border-[#10B981]/20 font-semibold text-[11px]">
                                        {{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-zinc-500/10 text-zinc-400 border border-zinc-500/20 font-semibold text-[11px]">
                                        {{ app()->getLocale() === 'ar' ? 'معطل' : 'Disabled' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route($lp.'admin.taxonomy.categories.edit', $cat->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] hover:border-[#E89725] text-white font-semibold text-xs transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                    @if($cat->products_count === 0)
                                        <form method="POST" action="{{ route($lp.'admin.taxonomy.categories.destroy', $cat->id) }}" onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف هذا التصنيف؟' : 'Are you sure?' }}');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/20 hover:bg-rose-500/20 text-rose-400 font-semibold text-xs transition">
                                                {{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم العثور على أي تصنيفات.' : 'No categories found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="p-4 border-t border-[#1e3557]">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

