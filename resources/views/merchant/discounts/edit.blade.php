@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعديل الخصم' : 'Edit Discount')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $isAr = app()->getLocale() === 'ar';
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
                <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                    {{ $isAr ? 'الرئيسية' : 'Dashboard' }}
                </a>
                <span>/</span>
                <a href="{{ route($lp.'merchant.discounts.index') }}" class="hover:text-white transition">
                    {{ $isAr ? 'العروض والتخفيضات' : 'Discounts & Offers' }}
                </a>
                <span>/</span>
                <span class="text-white font-medium">{{ $isAr ? 'تعديل الخصم' : 'Edit Discount' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                <span class="material-symbols-outlined text-[#FEA619] text-2xl">edit_note</span>
                <span>{{ $isAr ? 'تعديل بيانات الخصم الترويجي' : 'Edit Store Discount' }}</span>
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ $isAr
                    ? "تحديث نسبة الخصم وفترة السريان وقائمة المنتجات المشمولة لمتجر {$activeStore->name}."
                    : "Update discount percentage, schedule, and targeted listings for {$activeStore->name}." }}
            </p>
        </div>

        <a href="{{ route($lp.'merchant.discounts.index') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#182a45] hover:bg-[#1e3557] text-[#8B9EB7] hover:text-white border border-[#1e3557] transition flex items-center gap-1.5">
            <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
            <span>{{ $isAr ? 'العودة للعروض' : 'Back to Discounts' }}</span>
        </a>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs flex items-start gap-2.5">
            <span class="material-symbols-outlined text-base shrink-0 mt-0.5">error</span>
            <div class="space-y-1">
                @foreach($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route($lp.'merchant.discounts.update', $discount) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 1. Discount Parameters -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-[#1e3557]">
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">1</span>
                    <span>{{ $isAr ? 'تفاصيل ونسبة الخصم' : 'Discount Parameters' }}</span>
                </h2>

                <!-- Active Toggle Switch in Form -->
                <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-300">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $discount->is_active) ? 'checked' : '' }}
                           class="rounded text-[#FEA619] focus:ring-[#FEA619] bg-[#182a45] border-[#1e3557]">
                    <span>{{ $isAr ? 'الخصم مفعل ونشط' : 'Discount is Active' }}</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Title / Label -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ $isAr ? 'عنوان العرض (اختياري)' : 'Promotion Title (Optional)' }}
                    </label>
                    <input type="text"
                           name="title"
                           value="{{ old('title', $discount->title) }}"
                           placeholder="{{ $isAr ? 'مثال: عروض الجمعة، تخفيضات الصيف، عرض خاص...' : 'e.g., Summer Flash Sale, Special Deal...' }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm focus:outline-none focus:border-[#FEA619]">
                </div>

                <!-- Percentage -->
                <div>
                    <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                        {{ $isAr ? 'نسبة الخصم المئوية (%) *' : 'Discount Percentage (%) *' }}
                    </label>
                    <div class="relative">
                        <input type="number"
                               name="discount_percentage"
                               id="discount-percentage-input"
                               step="0.5"
                               min="0.5"
                               max="100"
                               required
                               value="{{ old('discount_percentage', $discount->discount_percentage) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-sm font-mono font-bold focus:outline-none focus:border-[#FEA619]">
                        <span class="absolute inset-y-0 end-3 flex items-center text-[#FEA619] font-bold text-sm pointer-events-none">%</span>
                    </div>
                </div>

                <!-- Schedule Starts & Ends -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                            {{ $isAr ? 'تاريخ البدء (اختياري)' : 'Start Date (Optional)' }}
                        </label>
                        <input type="date"
                               name="starts_at"
                               value="{{ old('starts_at', $discount->starts_at?->format('Y-m-d')) }}"
                               class="w-full px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-xs focus:outline-none focus:border-[#FEA619]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#8B9EB7] mb-1.5">
                            {{ $isAr ? 'تاريخ الانتهاء (اختياري)' : 'End Date (Optional)' }}
                        </label>
                        <input type="date"
                               name="ends_at"
                               value="{{ old('ends_at', $discount->ends_at?->format('Y-m-d')) }}"
                               class="w-full px-3 py-2 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-white text-xs focus:outline-none focus:border-[#FEA619]">
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Target Product Listings -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-[#1e3557]">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-[#E89725]/10 text-[#E89725] text-xs font-bold flex items-center justify-center border border-[#E89725]/20">2</span>
                        <span>{{ $isAr ? 'المنتجات المشمولة بالعرض' : 'Target Products to Discount' }}</span>
                    </h2>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ $isAr ? 'حدد المنتجات التي ترغب في تطبيق هذا الخصم عليها.' : 'Select which store listings will receive this discount.' }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="btn-select-all" class="text-xs text-[#FEA619] hover:underline font-semibold cursor-pointer">
                        {{ $isAr ? 'تحديد الكل' : 'Select All' }}
                    </button>
                    <span class="text-slate-600">|</span>
                    <button type="button" id="btn-deselect-all" class="text-xs text-slate-400 hover:text-white font-semibold cursor-pointer">
                        {{ $isAr ? 'إلغاء التحديد' : 'Deselect All' }}
                    </button>
                </div>
            </div>

            @if($listings->isEmpty())
                <div class="p-6 rounded-xl bg-[#0E1B2E] border border-[#1e3557] text-center text-xs text-[#8B9EB7]">
                    {{ $isAr ? 'لا توجد منتجات مسجلة في هذا المتجر حالياً.' : 'No listings found in this store.' }}
                </div>
            @else
                <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                    @foreach($listings as $item)
                        @php
                            $prod = $item->variant?->product;
                            $pPrice = (float) $item->price;
                            $isSelected = in_array($item->id, (array) old('listing_ids', $selectedListingIds));
                        @endphp
                        <label class="listing-item-card flex items-center justify-between p-3.5 rounded-xl border border-[#1e3557] bg-[#0E1B2E] hover:border-[#FEA619]/40 cursor-pointer transition has-[:checked]:border-[#FEA619] has-[:checked]:bg-[#FEA619]/5">
                            <div class="flex items-center gap-3 min-w-0">
                                <input type="checkbox"
                                       name="listing_ids[]"
                                       value="{{ $item->id }}"
                                       data-original-price="{{ $pPrice }}"
                                       class="listing-checkbox rounded text-[#FEA619] focus:ring-[#FEA619] bg-[#182a45] border-[#1e3557]"
                                       {{ $isSelected ? 'checked' : '' }}>
                                <div class="w-10 h-10 rounded-lg bg-[#182a45] border border-[#1e3557] flex items-center justify-center text-[#FEA619] shrink-0 overflow-hidden">
                                    <span class="material-symbols-outlined text-xl">inventory_2</span>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold text-white truncate">
                                        {{ $isAr ? $prod?->name_ar : ($prod?->name_en ?? $prod?->name_ar) }}
                                    </h4>
                                    <span class="text-[10px] text-[#8B9EB7]">
                                        {{ $prod?->brand?->name ?? 'Standard' }} · SKU: {{ $item->sku ?: ($item->id) }}
                                    </span>
                                </div>
                            </div>

                            <div class="text-end shrink-0 ps-3">
                                <div class="text-xs font-mono font-bold text-slate-300">
                                    {{ number_format($pPrice, 2) }} {{ $isAr ? 'ج.م' : 'EGP' }}
                                </div>
                                <div class="text-[10px] font-mono text-[#FEA619] font-bold preview-effective-price">
                                    {{ $isAr ? 'بعد الخصم:' : 'Discounted:' }} <span class="calc-price">{{ number_format($pPrice * (1 - ($discount->discount_percentage / 100)), 2) }}</span> {{ $isAr ? 'ج.م' : 'EGP' }}
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Submit & Actions -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route($lp.'merchant.discounts.index') }}" class="px-5 py-2.5 rounded-xl font-semibold text-xs text-[#8B9EB7] hover:text-white transition">
                {{ $isAr ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit" class="px-7 py-2.5 rounded-xl font-bold text-xs bg-[#FEA619] hover:bg-[#fea619]/90 text-[#091426] transition shadow-md cursor-pointer flex items-center gap-2">
                <span class="material-symbols-outlined text-base">save</span>
                <span>{{ $isAr ? 'حفظ التعديلات' : 'Save Changes' }}</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const percentageInput = document.getElementById('discount-percentage-input');
    const selectAllBtn = document.getElementById('btn-select-all');
    const deselectAllBtn = document.getElementById('btn-deselect-all');
    const checkboxes = document.querySelectorAll('.listing-checkbox');

    function updatePreviewPrices() {
        const pct = Math.min(100, Math.max(0, parseFloat(percentageInput.value) || 0));
        const factor = (100 - pct) / 100;

        checkboxes.forEach(cb => {
            const card = cb.closest('.listing-item-card');
            const orig = parseFloat(cb.getAttribute('data-original-price')) || 0;
            const calcSpan = card.querySelector('.calc-price');
            if (calcSpan) {
                calcSpan.textContent = (orig * factor).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        });
    }

    if (percentageInput) {
        percentageInput.addEventListener('input', updatePreviewPrices);
        updatePreviewPrices();
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', () => {
            checkboxes.forEach(cb => cb.checked = true);
        });
    }

    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', () => {
            checkboxes.forEach(cb => cb.checked = false);
        });
    }
});
</script>
@endpush
@endsection
