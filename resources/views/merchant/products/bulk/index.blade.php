@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk')

@section('content')
@php($isAr = app()->getLocale() === 'ar')
@php($lp = $isAr ? 'ar.' : '')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.products.index') }}" class="hover:text-white transition">
                    {{ $isAr ? 'المنتجات' : 'Products' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ $isAr ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">
                {{ $isAr ? 'إضافة منتجات بالجملة' : 'Add Products in Bulk' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                @if($activeStore)
                    {{ $isAr
                        ? 'خاص بمتجر: ' . ($activeStore->name_ar ?: $activeStore->name_en) . ' — يتم قبول تصنيفات هذا المتجر فقط.'
                        : 'For store: ' . ($activeStore->name_en ?: $activeStore->name_ar) . ' — only this store\'s allowed categories are accepted.' }}
                @else
                    {{ $isAr ? 'ارفع ملف Excel أو CSV لإضافة عدة منتجات دفعة واحدة ومطابقتها مع الكتالوج قبل الإضافة.' : 'Upload an Excel or CSV file to add multiple products at once and review suggested catalog matches before confirming.' }}
                @endif
            </p>
        </div>
        <a href="{{ route($lp.'merchant.products.create') }}" class="px-4 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-xs font-bold text-white transition">
            {{ $isAr ? 'إضافة منتج واحد' : 'Add One Product' }}
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Upload Card -->
        <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-6 space-y-4">
            <h2 class="text-base font-bold text-white">
                {{ $isAr ? '1. رفع ملف المنتجات' : '1. Upload Your Product File' }}
            </h2>
            <p class="text-xs text-[#8B9EB7]">
                {{ $isAr ? 'الملفات المدعومة: Excel (.xlsx) أو CSV (.csv) بحد أقصى 10 ميجابايت و1000 منتج.' : 'Supported files: Excel (.xlsx) or CSV (.csv), up to 10 MB and 1,000 rows.' }}
            </p>

            <form action="{{ route($lp.'merchant.products.bulk.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <input type="file" name="file" accept=".xlsx,.csv" required
                           class="w-full text-xs text-[#8B9EB7] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#E89725] file:text-[#0E1B2E] hover:file:bg-[#f0a73c] bg-[#0E1B2E] border border-[#1e3557] rounded-xl p-2">
                    @error('file')
                        <p class="text-xs text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E89725] hover:bg-[#f0a73c] text-[#0E1B2E] text-xs font-bold transition">
                    {{ $isAr ? 'رفع وفحص المنتجات' : 'Upload & Check Products' }}
                </button>
            </form>
        </div>

        <!-- Template Download Card -->
        <div class="bg-[#132238] border border-[#1e3557] rounded-2xl p-6 space-y-4">
            <h2 class="text-base font-bold text-white">
                {{ $isAr ? '2. تحميل نموذج الملف' : '2. Download Product Template' }}
            </h2>
            <p class="text-xs text-[#8B9EB7]">
                @if($activeStore)
                    {{ $isAr
                        ? 'هذا النموذج مخصص لتصنيفات متجر ' . ($activeStore->name_ar ?: $activeStore->name_en) . ' ويحتوي على أعمدة المواصفات المناسبة لها.'
                        : 'This template is tailored to ' . ($activeStore->name_en ?: $activeStore->name_ar) . ' and includes the specification columns for your store\'s category.' }}
                @else
                    {{ $isAr ? 'استخدم هذا النموذج لضمان وجود الأعمدة الصحيحة مع أمثلة جاهزة. اختيار التصنيف يضيف أعمدة المواصفات المناسبة.' : 'Use this template for ready-made columns and sample rows. Selecting a category includes its specification columns.' }}
                @endif
            </p>

            <form action="{{ route($lp.'merchant.products.bulk.template') }}" method="GET" class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select name="category_id" class="bg-[#0E1B2E] border border-[#1e3557] rounded-xl px-3 py-2 text-xs text-white" @if($categories->count() === 1) readonly @endif>
                        @if($categories->isEmpty())
                            <option value="">{{ $isAr ? 'لا توجد تصنيفات متاحة' : 'No categories available' }}</option>
                        @else
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(isset($defaultCategory) && $defaultCategory?->id === $category->id)>
                                    {{ $isAr ? $category->name_ar : $category->name_en }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <select name="locale" class="bg-[#0E1B2E] border border-[#1e3557] rounded-xl px-3 py-2 text-xs text-white">
                        <option value="ar" @selected($isAr)>العربية (RTL)</option>
                        <option value="en" @selected(! $isAr)>English (LTR)</option>
                    </select>
                    <select name="format" class="bg-[#0E1B2E] border border-[#1e3557] rounded-xl px-3 py-2 text-xs text-white">
                        <option value="xlsx">Excel (.xlsx)</option>
                        <option value="csv">CSV (.csv)</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#182a45] hover:bg-[#1e3557] border border-[#1e3557] text-xs font-bold text-[#E89725] transition">
                    {{ $isAr ? 'تحميل النموذج' : 'Download Template' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Recent Uploads -->
    <div class="bg-[#132238] border border-[#1e3557] rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-[#1e3557]">
            <h2 class="text-sm font-bold text-white">{{ $isAr ? 'الملفات السابقة' : 'Recent Uploads' }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#0E1B2E] text-[#8B9EB7]">
                    <tr>
                        <th class="px-5 py-3">{{ $isAr ? 'الملف' : 'File' }}</th>
                        <th class="px-5 py-3">{{ $isAr ? 'الحالة' : 'Status' }}</th>
                        <th class="px-5 py-3">{{ $isAr ? 'الإجمالي' : 'Total' }}</th>
                        <th class="px-5 py-3">{{ $isAr ? 'منتجات مطابقة' : 'Matches' }}</th>
                        <th class="px-5 py-3">{{ $isAr ? 'تحتاج مراجعة' : 'Needs Review' }}</th>
                        <th class="px-5 py-3">{{ $isAr ? 'أخطاء' : 'Errors' }}</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#1e3557] text-white">
                    @forelse($imports as $import)
                        <tr>
                            <td class="px-5 py-3 font-medium">{{ $import->original_filename }}</td>
                            <td class="px-5 py-3">{{ ucfirst(str_replace('_', ' ', $import->status)) }}</td>
                            <td class="px-5 py-3">{{ $import->total_rows }}</td>
                            <td class="px-5 py-3 text-emerald-400">{{ $import->matched_rows }}</td>
                            <td class="px-5 py-3 text-amber-400">{{ $import->review_rows }}</td>
                            <td class="px-5 py-3 text-red-400">{{ $import->error_rows + $import->failed_rows }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route($lp.'merchant.products.bulk.review', $import) }}" class="text-[#E89725] hover:underline font-bold">
                                        {{ $isAr ? 'مراجعة' : 'Review' }}
                                    </a>
                                    <form action="{{ route($lp.'merchant.products.bulk.destroy', $import) }}" method="POST"
                                          onsubmit="return confirm('{{ $isAr ? 'هل أنت متأكد من حذف هذا الملف وجميع المنتجات والعروض المضافة منه؟' : 'Delete this file and all listings/provisional products created from it?' }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-300 font-bold">
                                            {{ $isAr ? 'حذف' : 'Delete' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-[#8B9EB7]">
                                {{ $isAr ? 'لم تقم برفع أي ملفات بعد.' : 'You have not uploaded any product files yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
