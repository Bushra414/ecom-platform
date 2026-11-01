@extends('merchant.layout.onboarding')

@section('title', __('Register Merchant Business'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-2xl mx-auto space-y-6">
    <!-- Header -->
    <div class="space-y-1">
        <div class="flex items-center gap-2 text-xs text-amber-500 font-bold uppercase tracking-wider">
            <span>{{ __('Stage 2 of 6') }}</span>
            <span>·</span>
            <span>{{ __('Business Entity') }}</span>
        </div>
        <h1 class="text-2xl font-extrabold text-white">{{ __('Register Your Merchant Business') }}</h1>
        <p class="text-xs text-slate-400">
            {{ __('Provide your business commercial details. You will become the owner of this merchant account and can manage multiple physical stores.') }}
        </p>
    </div>

    <!-- Form Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
        <form action="{{ route($lp.'merchant.onboarding.business.save') }}" method="POST" class="space-y-5">
            @csrf

            <!-- Display Name -->
            <div class="space-y-1.5">
                <label for="display_name" class="block text-xs font-bold text-slate-300">
                    {{ __('Business Display Name (Commercial Name)') }} <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="display_name"
                       id="display_name"
                       value="{{ old('display_name', $merchant->display_name ?? '') }}"
                       required
                       placeholder="{{ __('e.g., Al-Basha Electronics & Appliances') }}"
                       class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
            </div>

            <!-- Legal Name -->
            <div class="space-y-1.5">
                <label for="legal_name" class="block text-xs font-bold text-slate-300">
                    {{ __('Legal Business Name (from Commercial Register, if available)') }}
                </label>
                <input type="text"
                       name="legal_name"
                       id="legal_name"
                       value="{{ old('legal_name', $merchant->legal_name ?? '') }}"
                       placeholder="{{ __('e.g., Al-Basha Trading & Import LLC') }}"
                       class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
            </div>

            <!-- Business Model -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-300">
                    {{ __('Business Model') }} <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="relative flex items-center gap-3 p-3 rounded-xl border border-slate-700 bg-slate-800/60 cursor-pointer hover:border-slate-600 transition-colors">
                        <input type="radio" name="business_type" value="retail" {{ old('business_type', $merchant->business_type?->value ?? 'retail') === 'retail' ? 'checked' : '' }} class="accent-amber-500">
                        <span class="text-xs font-semibold text-slate-200">{{ __('Retail (قطاعي)') }}</span>
                    </label>
                    <label class="relative flex items-center gap-3 p-3 rounded-xl border border-slate-700 bg-slate-800/60 cursor-pointer hover:border-slate-600 transition-colors">
                        <input type="radio" name="business_type" value="wholesale" {{ old('business_type', $merchant->business_type?->value ?? '') === 'wholesale' ? 'checked' : '' }} class="accent-amber-500">
                        <span class="text-xs font-semibold text-slate-200">{{ __('Wholesale (جملة)') }}</span>
                    </label>
                    <label class="relative flex items-center gap-3 p-3 rounded-xl border border-slate-700 bg-slate-800/60 cursor-pointer hover:border-slate-600 transition-colors">
                        <input type="radio" name="business_type" value="both" {{ old('business_type', $merchant->business_type?->value ?? '') === 'both' ? 'checked' : '' }} class="accent-amber-500">
                        <span class="text-xs font-semibold text-slate-200">{{ __('Both (جملة وقطاعي)') }}</span>
                    </label>
                </div>
            </div>

            <!-- Primary Business Category -->
            <div class="space-y-1.5">
                <label for="primary_category_id" class="block text-xs font-bold text-slate-300">
                    {{ __('Primary Business Category') }} <span class="text-rose-500">*</span>
                </label>
                <select name="primary_category_id"
                        id="primary_category_id"
                        required
                        class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
                    <option value="">{{ __('Select main business specialization') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('primary_category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name_ar }} ({{ $category->name_en }})
                        </option>
                        @foreach($category->children as $child)
                            <option value="{{ $child->id }}" {{ old('primary_category_id') == $child->id ? 'selected' : '' }}>
                                &nbsp;&nbsp;— {{ $child->name_ar }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
            </div>

            <!-- Business Description -->
            <div class="space-y-1.5">
                <label for="description" class="block text-xs font-bold text-slate-300">
                    {{ __('Business Description (Optional)') }}
                </label>
                <textarea name="description"
                          id="description"
                          rows="3"
                          placeholder="{{ __('Briefly introduce your business, experience, and key offerings...') }}"
                          class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">{{ old('description', $merchant->description ?? '') }}</textarea>
            </div>

            <!-- Submit Action -->
            <div class="pt-4 flex items-center justify-between border-t border-slate-800">
                <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors">
                    {{ __('Back to Overview') }}
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition-all shadow-md flex items-center gap-2">
                    <span>{{ __('Save & Proceed to Store Setup') }}</span>
                    <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

