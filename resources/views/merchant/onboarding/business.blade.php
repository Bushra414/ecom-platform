@extends('merchant.layout.onboarding')

@section('title', __('merchant.onboarding.business.meta_title'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $currentType = old('business_type', $merchant->business_type?->value ?? 'retail');
@endphp

<!-- Main 2-Column Grid: 68% Main Stage Wizard + 32% Live Preview Sidebar -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Column 1: Main Stage Wizard Form (8 cols / 67%) -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Interactive Multi-Step Stepper Navigation -->
        @include('merchant.onboarding.partials.stepper', ['currentStep' => 1, 'merchant' => $merchant])

        <!-- Stage Header -->
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                {{ __('merchant.onboarding.business.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl">
                {{ __('merchant.onboarding.business.desc') }}
            </p>
        </div>

        <!-- Form Card -->
        <div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-6 sm:p-7 shadow-sm">
            <form action="{{ route($lp.'merchant.onboarding.business.save') }}" method="POST" id="business-form" class="space-y-6">
                @csrf

                @php
                    $hasDifferentLegal = old('has_different_legal_name', $errors->has('legal_name') || (!empty($merchant->legal_name) && $merchant->legal_name !== $merchant->display_name));
                    $isPending = $merchant?->verification_status?->value === 'pending';
                    $isApproved = $merchant?->verification_status?->isApproved() ?? false;
                @endphp

                <!-- Status Context Banner: Pending Warning / Locked Approved -->
                @if($isApproved)
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-start gap-3">
                        <span class="material-symbols-outlined text-emerald-400 text-lg flex-shrink-0 mt-0.5">verified_user</span>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-emerald-300">{{ __('merchant.onboarding.business.locked_notice_title') }}</h4>
                            <p class="text-[11px] text-emerald-200/80 leading-relaxed">{{ __('merchant.onboarding.business.locked_notice_desc') }}</p>
                        </div>
                    </div>
                @elseif($isPending)
                    <div class="p-4 rounded-xl bg-[#FEA619]/10 border border-[#FEA619]/30 flex items-start gap-3">
                        <span class="material-symbols-outlined text-[#FEA619] text-lg flex-shrink-0 mt-0.5">notification_important</span>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-[#FEA619]">{{ __('merchant.onboarding.business.pending_warning_title') }}</h4>
                            <p class="text-[11px] text-slate-300 leading-relaxed">{{ __('merchant.onboarding.business.pending_warning_desc') }}</p>
                        </div>
                    </div>
                @endif

                <!-- Store / Business Name & Expandable Legal Name -->
                <div class="space-y-2">
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="display_name" class="block text-xs font-bold text-slate-200">
                                {{ __('merchant.onboarding.business.display_name_label') }} <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[11px] text-slate-400">{{ __('merchant.onboarding.business.display_name_hint') }}</span>
                        </div>
                        <input type="text"
                               name="display_name"
                               id="display_name"
                               value="{{ old('display_name', $merchant->display_name ?? '') }}"
                               required
                               placeholder="{{ __('merchant.onboarding.business.display_name_placeholder') }}"
                               oninput="updateLivePreview()"
                               class="w-full bg-[#0B1B30] border {{ $errors->has('display_name') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E] focus:border-[#FEA619]' }} rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none transition-colors">
                        @error('display_name')
                            <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">error</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Discreet Toggle: Legal Name Different from Display Name -->
                    <div class="pt-0.5">
                        <label class="inline-flex items-center gap-2 cursor-pointer group select-none">
                            <input type="checkbox"
                                   id="has_different_legal_name"
                                   name="has_different_legal_name"
                                   value="1"
                                   {{ $hasDifferentLegal ? 'checked' : '' }}
                                   onchange="toggleLegalNameField(this.checked)"
                                   class="rounded border-[#1A304E] bg-[#0B1B30] text-[#FEA619] focus:ring-0 focus:ring-offset-0 w-4 h-4 accent-[#FEA619] cursor-pointer">
                            <span class="text-xs text-slate-300 group-hover:text-white transition-colors">
                                {{ __('merchant.onboarding.business.legal_name_different_checkbox') }}
                            </span>
                        </label>
                    </div>

                    <!-- Expandable Legal Name Container -->
                    <div id="legal_name_container" class="{{ $hasDifferentLegal ? '' : 'hidden' }} space-y-1.5 pt-1.5 transition-all">
                        <div class="flex items-center justify-between">
                            <label for="legal_name" class="block text-xs font-bold text-slate-200">
                                {{ __('merchant.onboarding.business.legal_name_label') }}
                            </label>
                            <span class="text-[11px] text-slate-500">{{ __('merchant.onboarding.business.legal_name_hint') }}</span>
                        </div>
                        <input type="text"
                               name="legal_name"
                               id="legal_name"
                               value="{{ old('legal_name', $merchant->legal_name ?? '') }}"
                               placeholder="{{ __('merchant.onboarding.business.legal_name_placeholder') }}"
                               oninput="updateLivePreview()"
                               class="w-full bg-[#0B1B30] border {{ $errors->has('legal_name') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E] focus:border-[#FEA619]' }} rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none transition-colors">
                        @error('legal_name')
                            <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">error</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>
                </div>

                <!-- Compact Horizontal Trade Models -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-200">
                            {{ __('merchant.onboarding.business.business_type_label') }} <span class="text-rose-500">*</span>
                        </label>
                        @error('business_type')
                            <span class="text-xs text-rose-400">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <!-- Retail -->
                        <label class="relative flex items-center gap-3 p-3 rounded-xl border border-[#1A304E] bg-[#0B1B30] hover:border-[#FEA619]/50 cursor-pointer transition-all has-[:checked]:border-[#FEA619] has-[:checked]:bg-[#10243E]">
                            <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619] flex-shrink-0">
                                <span class="material-symbols-outlined text-lg">shopping_basket</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-white block">{{ __('merchant.onboarding.business.type_retail') }}</span>
                                    <input type="radio" name="business_type" value="retail" {{ $currentType === 'retail' ? 'checked' : '' }} onchange="updateLivePreview()" class="accent-[#FEA619] w-3.5 h-3.5 flex-shrink-0">
                                </div>
                                <span class="text-[10px] text-slate-400 block truncate">{{ __('merchant.onboarding.business.type_retail_desc') }}</span>
                            </div>
                        </label>

                        <!-- Wholesale -->
                        <label class="relative flex items-center gap-3 p-3 rounded-xl border border-[#1A304E] bg-[#0B1B30] hover:border-[#FEA619]/50 cursor-pointer transition-all has-[:checked]:border-[#FEA619] has-[:checked]:bg-[#10243E]">
                            <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619] flex-shrink-0">
                                <span class="material-symbols-outlined text-lg">inventory_2</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-white block">{{ __('merchant.onboarding.business.type_wholesale') }}</span>
                                    <input type="radio" name="business_type" value="wholesale" {{ $currentType === 'wholesale' ? 'checked' : '' }} onchange="updateLivePreview()" class="accent-[#FEA619] w-3.5 h-3.5 flex-shrink-0">
                                </div>
                                <span class="text-[10px] text-slate-400 block truncate">{{ __('merchant.onboarding.business.type_wholesale_desc') }}</span>
                            </div>
                        </label>

                        <!-- Both -->
                        <label class="relative flex items-center gap-3 p-3 rounded-xl border border-[#1A304E] bg-[#0B1B30] hover:border-[#FEA619]/50 cursor-pointer transition-all has-[:checked]:border-[#FEA619] has-[:checked]:bg-[#10243E]">
                            <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619] flex-shrink-0">
                                <span class="material-symbols-outlined text-lg">storefront</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-white block">{{ __('merchant.onboarding.business.type_both') }}</span>
                                    <input type="radio" name="business_type" value="both" {{ $currentType === 'both' ? 'checked' : '' }} onchange="updateLivePreview()" class="accent-[#FEA619] w-3.5 h-3.5 flex-shrink-0">
                                </div>
                                <span class="text-[10px] text-slate-400 block truncate">{{ __('merchant.onboarding.business.type_both_desc') }}</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Primary Business Category -->
                @php
                    $primaryCatId = old('primary_category_id', $merchant?->categories?->where('pivot.is_primary', true)->first()?->id ?? $merchant?->categories?->first()?->id);
                @endphp
                <div class="space-y-1.5">
                    <label for="primary_category_id" class="block text-xs font-bold text-slate-200">
                        {{ __('merchant.onboarding.business.category_label') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="primary_category_id"
                            id="primary_category_id"
                            required
                            onchange="updateLivePreview()"
                            class="w-full bg-[#0B1B30] border {{ $errors->has('primary_category_id') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E] focus:border-[#FEA619]' }} rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none transition-colors">
                        <option value="">{{ __('merchant.onboarding.business.category_placeholder') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string)$primaryCatId === (string)$category->id ? 'selected' : '' }}>
                                {{ app()->getLocale() === 'en' && !empty($category->name_en) ? $category->name_en : $category->name_ar }}
                            </option>
                            @foreach($category->children as $child)
                                <option value="{{ $child->id }}" {{ (string)$primaryCatId === (string)$child->id ? 'selected' : '' }}>
                                    &nbsp;&nbsp;— {{ app()->getLocale() === 'en' && !empty($child->name_en) ? $child->name_en : $child->name_ar }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                    @error('primary_category_id')
                        <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">error</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Submit Action Buttons -->
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-[#1A304E]">
                    <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
                        <span>{{ __('merchant.onboarding.common.back_to_hub') }}</span>
                    </a>
                    @if($isApproved)
                        <button type="button" disabled
                                class="px-6 py-2.5 rounded-xl bg-slate-700 text-slate-400 font-bold text-sm cursor-not-allowed flex items-center gap-2">
                            <span class="material-symbols-outlined text-base">lock</span>
                            <span>{{ __('merchant.onboarding.business.locked_notice_title') }}</span>
                        </button>
                    @else
                        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                            <button type="submit" name="action" value="save_and_hub"
                                    class="px-4 py-2.5 rounded-xl bg-[#0B1B30] hover:bg-[#10243E] border border-[#1A304E] text-slate-300 hover:text-white font-semibold text-xs sm:text-sm transition-colors flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-base">save</span>
                                <span>{{ __('merchant.onboarding.common.save_and_hub') }}</span>
                            </button>
                            <button type="submit" name="action" value="save_and_continue"
                                    class="px-6 py-2.5 rounded-xl bg-[#FEA619] hover:bg-[#e59514] text-[#051424] font-bold text-sm transition-all shadow-md flex items-center gap-2">
                                <span>{{ __('merchant.onboarding.common.save_and_continue') }}</span>
                                <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                            </button>
                        </div>
                    @endif
                </div>
            </form>
        </div>

    </div>

    <!-- Column 2: Sticky Live Storefront Readiness Preview Sidebar (4 cols / 33%) -->
    <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-20">

        <!-- Live Storefront Card Preview -->
        <div class="bg-[#081628] rounded-2xl border border-[#1A304E] overflow-hidden shadow-sm flex flex-col">
            <!-- Header -->
            <div class="p-3.5 bg-[#0B1B30] border-b border-[#1A304E] flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span class="text-xs font-bold text-white">{{ __('merchant.onboarding.business.preview_title') }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-latin uppercase">{{ __('Live Update') }}</span>
            </div>

            <!-- Simulated Card Body -->
            <div class="p-4 bg-[#051424] space-y-3.5">
                <!-- Cover Image & Badge -->
                <div class="relative w-full h-36 rounded-xl overflow-hidden bg-[#0B1B30] border border-[#1A304E] flex items-center justify-center">
                    <div class="w-full h-full bg-[#081628] flex flex-col items-center justify-center p-4 text-center">
                        <span class="material-symbols-outlined text-3xl text-slate-500 mb-1">storefront</span>
                        <span class="text-xs text-slate-400 font-medium">{{ __('merchant.onboarding.common.abdel_aziz_street') }}</span>
                    </div>

                    <div class="absolute inset-0 bg-gradient-to-t from-[#051424] via-transparent to-transparent opacity-80"></div>

                    <!-- Verified Merchant Seal -->
                    <div class="absolute top-2.5 right-2.5 rtl:right-2.5 ltr:left-2.5 flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#051424]/90 backdrop-blur-sm border border-[#1A304E] text-emerald-400 text-[10px] font-bold">
                        <span class="material-symbols-outlined text-xs">verified</span>
                        <span>{{ __('merchant.onboarding.business.preview_badge_verified') }}</span>
                    </div>

                    <!-- Store Logo & Live Names on Cover Bottom -->
                    <div class="absolute bottom-2.5 right-2.5 rtl:right-2.5 ltr:left-2.5 flex items-center gap-2">
                        <div class="w-9 h-9 rounded-lg bg-[#0B1B30] border border-[#1A304E] p-1 flex items-center justify-center shadow">
                            <span id="preview-logo-initial" class="font-bold text-xs text-[#FEA619]">
                                {{ mb_substr(old('display_name', $merchant->display_name ?? 'م'), 0, 1) }}
                            </span>
                        </div>
                        <div class="text-right rtl:text-right ltr:text-left">
                            <h5 id="preview-name-ar" class="text-xs font-bold text-white leading-tight drop-shadow truncate max-w-[170px]">
                                {{ old('display_name', $merchant->display_name ?? __('merchant.onboarding.business.preview_default_name')) }}
                            </h5>
                            <span id="preview-name-en" class="text-[10px] text-[#FEA619] font-medium leading-tight block truncate max-w-[170px]">
                                {{ old('legal_name', $merchant->legal_name ?? 'Shaabyati Merchant') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Location & Logistics -->
                <div class="space-y-1 text-xs text-slate-300">
                    <div class="flex items-center gap-1.5 text-slate-300">
                        <span class="material-symbols-outlined text-sm text-[#FEA619] flex-shrink-0">location_on</span>
                        <span>{{ __('merchant.onboarding.business.preview_default_address') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-400 text-[11px]">
                        <span class="material-symbols-outlined text-sm text-slate-500 flex-shrink-0">local_shipping</span>
                        <span>{{ __('merchant.onboarding.hub.preview_logistics') }}</span>
                    </div>
                </div>

                <!-- Badges -->
                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-[#1A304E]">
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-slate-300 text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.common.abdel_aziz_street') }}
                    </span>
                    <span id="preview-business-type" class="px-2 py-0.5 rounded-md bg-[#10243E] text-slate-300 text-[10px] font-medium border border-[#1A304E]">
                        {{ match($currentType) {
                            'wholesale' => __('merchant.onboarding.business.type_wholesale'),
                            'both' => __('merchant.onboarding.business.type_both'),
                            default => __('merchant.onboarding.business.type_retail'),
                        } }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-[#FEA619] text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.business.preview_badge_warranty') }}
                    </span>
                </div>
            </div>

            <!-- Guidance Note -->
            <div class="p-4 bg-[#081628] border-t border-[#1A304E] space-y-2">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-200">
                    <span class="material-symbols-outlined text-sm text-[#FEA619]">shield</span>
                    <span>{{ __('merchant.onboarding.business.protection_title') }}</span>
                </div>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    {{ __('merchant.onboarding.business.protection_desc') }}
                </p>
            </div>
        </div>

    </div>

</div>

@push('scripts')
<script>
    function toggleLegalNameField(isChecked) {
        const container = document.getElementById('legal_name_container');
        const legalInput = document.getElementById('legal_name');
        if (isChecked) {
            container.classList.remove('hidden');
            if (legalInput) {
                legalInput.focus();
            }
        } else {
            container.classList.add('hidden');
            if (legalInput) {
                legalInput.value = '';
            }
        }
        updateLivePreview();
    }

    function updateLivePreview() {
        const displayInput = document.getElementById('display_name');
        const legalInput = document.getElementById('legal_name');
        const typeRadios = document.querySelectorAll('input[name="business_type"]');

        const previewNameAr = document.getElementById('preview-name-ar');
        const previewNameEn = document.getElementById('preview-name-en');
        const previewLogo = document.getElementById('preview-logo-initial');
        const previewType = document.getElementById('preview-business-type');

        const displayVal = displayInput ? displayInput.value.trim() : '';
        const legalVal = legalInput ? legalInput.value.trim() : '';

        if (displayVal) {
            previewNameAr.textContent = displayVal;
            previewLogo.textContent = displayVal.charAt(0);
        } else {
            previewNameAr.textContent = '{{ __("merchant.onboarding.business.preview_default_name") }}';
            previewLogo.textContent = '{{ app()->getLocale() === "ar" ? "م" : "M" }}';
        }

        if (legalVal) {
            previewNameEn.textContent = legalVal;
        } else if (displayVal) {
            previewNameEn.textContent = displayVal;
        } else {
            previewNameEn.textContent = 'Shaabyati Certified Merchant';
        }

        let selectedType = 'retail';
        typeRadios.forEach(radio => {
            if (radio.checked) {
                selectedType = radio.value;
            }
        });

        if (previewType) {
            if (selectedType === 'wholesale') {
                previewType.textContent = '{{ __("merchant.onboarding.business.type_wholesale") }}';
            } else if (selectedType === 'both') {
                previewType.textContent = '{{ __("merchant.onboarding.business.type_both") }}';
            } else {
                previewType.textContent = '{{ __("merchant.onboarding.business.type_retail") }}';
            }
        }
    }
</script>
@endpush
@endsection
