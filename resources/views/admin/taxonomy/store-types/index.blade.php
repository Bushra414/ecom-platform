@extends('admin.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة أنواع المتاجر' : 'Manage Store Types')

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
                <span class="text-white font-medium">{{ app()->getLocale() === 'ar' ? 'أنواع المتاجر' : 'Store Types' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ app()->getLocale() === 'ar' ? 'أنواع المتاجر والأنشطة التجارية' : 'Store Types & Permitted Categories' }}
            </h1>
        </div>

        <a href="{{ route($lp.'admin.taxonomy.store_types.create') }}"
           class="px-4 py-2 rounded-xl bg-[#E89725] hover:bg-[#d6861d] text-[#0E1B2E] text-xs font-bold transition shadow-sm flex items-center gap-1.5 self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>{{ app()->getLocale() === 'ar' ? 'إضافة نوع متجر جديد' : 'New Store Type' }}</span>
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

    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs text-[#8B9EB7]">
                <thead class="bg-[#0E1B2E] text-[#5D7290] border-b border-[#1e3557] uppercase text-[10px] tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-start">#</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'نوع المتجر' : 'Store Type' }}</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'الكود (Slug)' : 'Slug' }}</th>
                        <th class="px-5 py-3 text-start">{{ app()->getLocale() === 'ar' ? 'التصنيفات المسموح بها' : 'Permitted Categories' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'المتاجر التابعة' : 'Stores' }}</th>
                        <th class="px-5 py-3 text-center">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th class="px-5 py-3 text-end">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557]">
                    @forelse($storeTypes as $type)
                        <tr class="hover:bg-[#1a2d47]/50 transition">
                            <td class="px-5 py-4 font-mono text-white/50">{{ $loop->iteration }}</td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-white text-sm">{{ $type->name }}</div>
                                <div class="text-[11px] text-[#5D7290]">{{ $type->description }}</div>
                            </td>
                            <td class="px-5 py-4 font-mono text-[#E89725]">{{ $type->slug }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1 max-w-md">
                                    @forelse($type->categories as $cat)
                                        <span class="px-2 py-0.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] text-[11px] text-[#8B9EB7]">
                                            {{ $cat->name }}
                                        </span>
                                    @empty
                                        <span class="text-rose-400 italic text-[11px]">{{ app()->getLocale() === 'ar' ? 'لا توجد تصنيفات معينة' : 'No categories assigned' }}</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-[#0E1B2E] text-white font-bold text-xs border border-[#1e3557]">
                                    {{ $type->stores_count }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($type->is_active)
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
                                    <a href="{{ route($lp.'admin.taxonomy.store_types.edit', $type->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-[#0E1B2E] border border-[#1e3557] hover:border-[#E89725] text-white font-semibold text-xs transition">
                                        {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                    </a>
                                    @if($type->stores_count === 0)
                                        <form method="POST" action="{{ route($lp.'admin.taxonomy.store_types.destroy', $type->id) }}" onsubmit="return confirm('{{ app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف هذا النوع؟' : 'Are you sure?' }}');" class="inline">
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
                            <td colspan="7" class="px-5 py-8 text-center text-[#5D7290]">
                                {{ app()->getLocale() === 'ar' ? 'لم يتم العثور على أي أنواع متاجر.' : 'No store types found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

