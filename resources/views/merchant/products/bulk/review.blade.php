@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'مراجعة المنتجات المرفوعة' : 'Review Uploaded Products')

@section('content')
@php($isAr = app()->getLocale() === 'ar')
@php($lp = $isAr ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ $import->original_filename }}</h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ $isAr ? 'الحالة:' : 'Status:' }}
                <span class="text-[#E89725] font-bold">{{ ucfirst(str_replace('_', ' ', $import->status)) }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if(($import->error_rows + $import->failed_rows) > 0)
                <a href="{{ route($lp.'merchant.products.bulk.error_report', $import) }}" class="px-4 py-2 rounded-xl bg-[#182a45] border border-[#1e3557] text-xs font-bold text-red-300">
                    {{ $isAr ? 'تحميل تقرير الأخطاء' : 'Download Error Report' }}
                </a>
            @endif
            @if($import->status === 'ready_for_review')
                <form action="{{ route($lp.'merchant.products.bulk.confirm', $import) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E89725] hover:bg-[#f0a73c] text-[#0E1B2E] text-xs font-bold transition">
                        {{ $isAr ? 'تأكيد وإضافة المنتجات الجاهزة' : 'Confirm & Add Ready Products' }}
                    </button>
                </form>
            @endif
            <form action="{{ route($lp.'merchant.products.bulk.destroy', $import) }}" method="POST"
                  onsubmit="return confirm('{{ $isAr ? 'هل أنت متأكد من حذف هذا الملف وجميع المنتجات والعروض المضافة منه؟' : 'Delete this file and all listings/provisional products created from it?' }}')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-500/15 hover:bg-red-500/25 border border-red-500/30 text-xs font-bold text-red-300 transition">
                    {{ $isAr ? 'حذف الملف ومنتجاته' : 'Delete File & Products' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Summary Counters -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
        @foreach([
            ['label' => $isAr ? 'الإجمالي' : 'Total', 'value' => $import->total_rows, 'color' => 'text-white'],
            ['label' => $isAr ? 'جاهز للإضافة' : 'Ready', 'value' => $import->ready_rows, 'color' => 'text-emerald-400'],
            ['label' => $isAr ? 'مطابق للكتالوج' : 'Matched', 'value' => $import->matched_rows, 'color' => 'text-sky-400'],
            ['label' => $isAr ? 'يحتاج مراجعة' : 'Needs Review', 'value' => $import->review_rows, 'color' => 'text-amber-400'],
            ['label' => $isAr ? 'منتجات جديدة' : 'New Products', 'value' => $import->new_product_rows, 'color' => 'text-purple-300'],
            ['label' => $isAr ? 'أخطاء' : 'Errors', 'value' => $import->error_rows + $import->failed_rows, 'color' => 'text-red-400'],
        ] as $card)
            <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-4">
                <div class="text-[11px] text-[#8B9EB7]">{{ $card['label'] }}</div>
                <div class="text-xl font-bold mt-1 {{ $card['color'] }}">{{ $card['value'] }}</div>
            </div>
        @endforeach
    </div>

    <!-- Filters -->
    <div class="flex flex-wrap gap-2">
        @foreach([
            'all' => $isAr ? 'الكل' : 'All Products',
            'matched' => $isAr ? 'منتجات ذات صلة' : 'Relevant Products Found',
            'review' => $isAr ? 'يحتاج مراجعة' : 'Requires Review',
            'new' => $isAr ? 'منتجات جديدة' : 'New Products',
            'errors' => $isAr ? 'أخطاء' : 'Errors',
        ] as $key => $label)
            <a href="{{ route($lp.'merchant.products.bulk.review', ['import' => $import, 'filter' => $key]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $filter === $key ? 'bg-[#E89725] text-[#0E1B2E] border-[#E89725]' : 'bg-[#132238] text-[#8B9EB7] border-[#1e3557] hover:text-white' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if(in_array($import->status, ['uploaded', 'validating', 'processing'], true))
        <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-4 text-xs text-amber-200 flex items-center justify-between gap-3">
            <span>
                {{ $isAr ? 'جاري فحص الملف وتجهيز الاقتراحات...' : 'Your file is still being processed. Refresh in a moment to see results.' }}
            </span>
            <a href="{{ url()->full() }}" class="px-3 py-1 rounded-lg bg-[#182a45] text-white font-bold hover:text-[#E89725]">
                {{ $isAr ? 'تحديث' : 'Refresh' }}
            </a>
        </div>
    @elseif($import->status === 'failed')
        <div class="bg-red-500/10 border border-red-500/30 rounded-2xl p-4 text-xs text-red-300">
            <div class="font-bold mb-1">{{ $isAr ? 'تعذرت قراءة الملف' : 'Could not process this file' }}</div>
            <div>{{ $import->error_summary ?: ($isAr ? 'يرجى التأكد من صيغة الملف والمحاولة مرة أخرى.' : 'Please check the file format and try again.') }}</div>
        </div>
    @endif

    <!-- Rows -->
    <div class="space-y-4">
        @forelse($rows as $row)
            @php($raw = $row->raw_payload ?? [])
            @php($candidates = $row->match_candidates ?? [])
            <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-5 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-xs text-[#8B9EB7]">{{ $isAr ? 'صف' : 'Row' }} #{{ $row->row_number }}</div>
                        <div class="text-sm font-bold text-white">{{ $raw['name_en'] ?? $raw['name_ar'] ?? '-' }}</div>
                        <div class="text-xs text-[#8B9EB7]">
                            {{ $raw['brand'] ?? '' }} {{ $raw['model'] ?? '' }}
                            @if(!empty($raw['gtin'])) · {{ $raw['gtin'] }} @endif
                            · {{ $raw['price'] ?? '-' }} EGP · {{ $isAr ? 'المخزون:' : 'Stock:' }} {{ $raw['stock_quantity'] ?? '-' }}
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                        @if(!empty($row->validation_errors))
                            <span class="px-2.5 py-1 rounded-full bg-red-500/20 text-red-300">{{ $isAr ? 'خطأ' : 'Error' }}</span>
                        @elseif($row->match_status === 'strong')
                            <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300">{{ $isAr ? 'تطابق قوي' : 'Strong Match' }}</span>
                        @elseif($row->match_status === 'possible')
                            <span class="px-2.5 py-1 rounded-full bg-amber-500/20 text-amber-300">{{ $isAr ? 'تطابق محتمل' : 'Possible Match' }}</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-slate-500/20 text-slate-300">{{ $isAr ? 'منتج جديد' : 'No Reliable Match' }}</span>
                        @endif

                        @if($row->decision === 'use_existing')
                            <span class="px-2.5 py-1 rounded-full bg-[#E89725]/20 text-[#E89725] border border-[#E89725]/40">
                                {{ $isAr ? '✓ سيُربط بالمنتج المختار' : '✓ Using Existing Product' }}
                            </span>
                        @elseif($row->decision === 'create_new')
                            <span class="px-2.5 py-1 rounded-full bg-purple-500/20 text-purple-200 border border-purple-400/40">
                                {{ $isAr ? '✓ سيُضاف كمنتج جديد' : '✓ Submitting as New' }}
                            </span>
                        @elseif($row->decision === 'skip')
                            <span class="px-2.5 py-1 rounded-full bg-slate-600/30 text-slate-300 border border-slate-500/40">
                                {{ $isAr ? '✓ تم التخطي' : '✓ Skipped' }}
                            </span>
                        @endif
                    </div>
                </div>

                @if(!empty($row->validation_errors))
                    <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-3 text-xs text-red-300">
                        {{ implode(' · ', $row->validation_errors) }}
                    </div>
                @endif

                @if(!empty($candidates))
                    <div class="space-y-2">
                        <div class="text-xs font-bold text-[#E89725]">{{ $isAr ? 'المنتجات ذات الصلة في الكتالوج' : 'Relevant Products in Catalog' }}</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach($candidates as $candidate)
                                @php($isSelected = (int) $row->selected_variant_id === (int) ($candidate['variant_id'] ?? 0) && $row->decision === 'use_existing')
                                <div class="rounded-xl p-3 space-y-2 border transition {{ $isSelected ? 'bg-[#E89725]/10 border-[#E89725] ring-1 ring-[#E89725]/40' : 'bg-[#0E1B2E] border-[#1e3557]' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-xs font-bold text-white">{{ $candidate['name_en'] ?: $candidate['name_ar'] }}</div>
                                        @if($isSelected)
                                            <span class="text-[10px] font-bold text-[#E89725] whitespace-nowrap">{{ $isAr ? 'مختار ✓' : 'Selected ✓' }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#8B9EB7]">
                                        {{ $candidate['brand'] ?? '' }} {{ $candidate['model'] ?? '' }} · {{ $candidate['category'] ?? '' }}
                                        @if(!empty($candidate['gtin'])) · {{ $candidate['gtin'] }} @endif
                                    </div>
                                    @if(!empty($candidate['reasons']))
                                        <div class="text-[11px] text-emerald-300">{{ implode(' ', $candidate['reasons']) }}</div>
                                    @endif
                                    @if(!empty($candidate['conflicts']))
                                        <div class="text-[11px] text-amber-300">{{ implode(' ', $candidate['conflicts']) }}</div>
                                    @endif
                                    @if($import->status === 'ready_for_review')
                                        <form action="{{ route($lp.'merchant.products.bulk.rows.update', ['import' => $import, 'rowId' => $row->id]) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="use_existing">
                                            <input type="hidden" name="selected_variant_id" value="{{ $candidate['variant_id'] }}">
                                            <button type="submit" @disabled($isSelected) class="px-3 py-1 rounded-lg text-[11px] font-bold transition {{ $isSelected ? 'bg-[#E89725] text-[#0E1B2E] cursor-default' : 'bg-[#182a45] hover:bg-[#E89725] hover:text-[#0E1B2E] text-white' }}">
                                                {{ $isSelected
                                                    ? ($isAr ? '✓ تم اختيار هذا المنتج' : '✓ Selected')
                                                    : ($isAr ? 'استخدام هذا المنتج' : 'Use This Product') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($import->status === 'ready_for_review')
                    <div class="flex flex-wrap gap-2 pt-1">
                        <form action="{{ route($lp.'merchant.products.bulk.rows.update', ['import' => $import, 'rowId' => $row->id]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="create_new">
                            <button type="submit" @disabled($row->decision === 'create_new') class="px-3 py-1.5 rounded-lg text-[11px] font-bold border transition {{ $row->decision === 'create_new' ? 'bg-purple-500/25 border-purple-400 text-purple-200 cursor-default' : 'bg-[#182a45] border-[#1e3557] text-white hover:border-[#E89725]' }}">
                                {{ $row->decision === 'create_new'
                                    ? ($isAr ? '✓ سيتم الإضافة كمنتج جديد' : '✓ Submitting as New Product')
                                    : ($isAr ? 'إضافة كمنتج جديد للمراجعة' : 'Submit as New Product') }}
                            </button>
                        </form>
                        <form action="{{ route($lp.'merchant.products.bulk.rows.update', ['import' => $import, 'rowId' => $row->id]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="skip">
                            <button type="submit" @disabled($row->decision === 'skip') class="px-3 py-1.5 rounded-lg text-[11px] font-bold border transition {{ $row->decision === 'skip' ? 'bg-slate-600/40 border-slate-400 text-white cursor-default' : 'bg-[#182a45] border-[#1e3557] text-[#8B9EB7] hover:text-white' }}">
                                {{ $row->decision === 'skip'
                                    ? ($isAr ? '✓ تم التخطي' : '✓ Skipped')
                                    : ($isAr ? 'تخطي' : 'Skip') }}
                            </button>
                        </form>
                    </div>
                @elseif($row->result_message)
                    <div class="text-xs text-[#8B9EB7]">{{ $row->result_status }}: {{ $row->result_message }}</div>
                @endif
            </div>
        @empty
            <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-8 text-center text-xs text-[#8B9EB7]">
                {{ $isAr ? 'لا توجد صفوف في هذا التصنيف حالياً.' : 'No rows found for this filter.' }}
            </div>
        @endforelse
    </div>

    {{ $rows->links() }}
</div>
@endsection
