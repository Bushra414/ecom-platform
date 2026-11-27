@extends('merchant.layout.onboarding')

@section('title', __('merchant.onboarding.store.meta_title'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $initialLat = old('latitude', $store->location->latitude ?? '30.049444');
    $initialLng = old('longitude', $store->location->longitude ?? '31.248611');
@endphp

<!-- Main 2-Column Grid: 68% Main Stage Wizard + 32% Live Preview Sidebar -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Column 1: Main Stage Wizard Form (8 cols / 67%) -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Interactive Multi-Step Stepper Navigation -->
        @include('merchant.onboarding.partials.stepper', ['currentStep' => 2, 'merchant' => $merchant])

        <!-- Stage Header -->
        <div class="space-y-1">
            <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                {{ __('merchant.onboarding.store.heading') }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl">
                {{ __('merchant.onboarding.store.desc') }}
            </p>
        </div>

        <!-- Form Card -->
        <div class="bg-[#081628] border border-[#1A304E] rounded-2xl p-6 sm:p-7 shadow-sm">
            <form action="{{ route($lp.'merchant.onboarding.store.save') }}" method="POST" enctype="multipart/form-data" id="store-form" class="space-y-6">
                @csrf

                @php
                    $isPending = $merchant?->verification_status?->value === 'pending';
                    $isApproved = $merchant?->verification_status?->isApproved() ?? false;
                @endphp

                <!-- Status Context Banner: Pending Warning / Locked Approved -->
                @if($isApproved)
                    <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-start gap-3">
                        <span class="material-symbols-outlined text-emerald-400 text-lg flex-shrink-0 mt-0.5">verified_user</span>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-emerald-300">{{ __('merchant.onboarding.store.locked_notice_title') }}</h4>
                            <p class="text-[11px] text-emerald-200/80 leading-relaxed">{{ __('merchant.onboarding.store.locked_notice_desc') }}</p>
                        </div>
                    </div>
                @elseif($isPending)
                    <div class="p-4 rounded-xl bg-[#FEA619]/10 border border-[#FEA619]/30 flex items-start gap-3">
                        <span class="material-symbols-outlined text-[#FEA619] text-lg flex-shrink-0 mt-0.5">notification_important</span>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-bold text-[#FEA619]">{{ __('merchant.onboarding.store.pending_warning_title') }}</h4>
                            <p class="text-[11px] text-slate-300 leading-relaxed">{{ __('merchant.onboarding.store.pending_warning_desc') }}</p>
                        </div>
                    </div>
                @endif

                <!-- Market Selector -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="market_id" class="block text-xs font-bold text-slate-200">
                            {{ __('merchant.onboarding.store.market_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <button type="button" onclick="document.getElementById('market-request-modal').classList.remove('hidden')" class="text-xs text-[#FEA619] hover:underline flex items-center gap-1 font-semibold">
                            <span class="material-symbols-outlined text-sm">add_location_alt</span>
                            <span>{{ __('merchant.onboarding.store.market_request_link') }}</span>
                        </button>
                    </div>
                    <select name="market_id"
                            id="market_id"
                            required
                            class="w-full bg-[#0B1B30] border border-[#1A304E] focus:border-[#FEA619] rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none transition-colors">
                        <option value="">{{ __('merchant.onboarding.store.market_placeholder') }}</option>
                        @foreach($markets as $market)
                            <option value="{{ $market->id }}" {{ old('market_id', $store->market_id ?? '') == $market->id ? 'selected' : '' }}>
                                {{ app()->getLocale() === 'en' && !empty($market->name_en) ? $market->name_en : $market->name_ar }} ({{ __('merchant.onboarding.store.market_active_badge') }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400">
                        {{ __('merchant.onboarding.store.market_pilot_notice') }}
                    </p>
                </div>

                <!-- Storefront Name (Single Streamlined Branch Name) -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="name_ar" class="block text-xs font-bold text-slate-200">
                            {{ __('merchant.onboarding.store.name_single_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-slate-400">{{ __('Public name displayed to shoppers') }}</span>
                    </div>
                    <input type="text"
                           name="name_ar"
                           id="name_ar"
                           value="{{ old('name_ar', $store->name_ar ?? $merchant->display_name ?? '') }}"
                           required
                           placeholder="{{ __('merchant.onboarding.store.name_single_placeholder') }}"
                           oninput="updateStorePreview()"
                           class="w-full bg-[#0B1B30] border {{ $errors->has('name_ar') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E] focus:border-[#FEA619]' }} rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none transition-colors">
                    @error('name_ar')
                        <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">error</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Google Maps Interactive Pin Picker (Primary Spatial Input) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="block text-xs font-bold text-slate-200">{{ __('merchant.onboarding.store.map_title') }}</span>
                            <span class="text-[11px] text-slate-400">{{ __('merchant.onboarding.store.map_subtitle') }}</span>
                        </div>
                        <button type="button" onclick="detectUserLocation()" class="text-xs text-[#FEA619] hover:text-amber-300 flex items-center gap-1 font-semibold px-2.5 py-1 rounded-md bg-[#10243E] border border-[#1A304E]">
                            <span class="material-symbols-outlined text-sm">my_location</span>
                            <span>{{ __('merchant.onboarding.store.map_my_location') }}</span>
                        </button>
                    </div>

                    <!-- Map Container with Fallback Support -->
                    <div class="relative w-full h-72 rounded-xl overflow-hidden border border-[#1A304E] bg-[#051424]">
                        <div id="store-map-picker" class="w-full h-full z-10"></div>

                        <!-- Vector fallback if Google Maps API key is unconfigured or blocked -->
                        <div id="map-vector-fallback" class="hidden absolute inset-0 bg-[#081628] flex flex-col items-center justify-center p-6 text-center">
                            <span class="material-symbols-outlined text-3xl text-[#FEA619] mb-2">map</span>
                            <h4 class="text-xs font-bold text-white mb-1">{{ __('merchant.onboarding.store.map_fallback_title') }}</h4>
                            <p class="text-[11px] text-slate-400 max-w-sm mb-3">
                                {{ __('merchant.onboarding.store.map_fallback_desc') }}
                            </p>
                        </div>
                    </div>

                    <!-- Hidden Coordinates & Plus Code (Generated in Background without Technical Clutter) -->
                    <input type="hidden" name="latitude" id="latitude" value="{{ $initialLat }}">
                    <input type="hidden" name="longitude" id="longitude" value="{{ $initialLng }}">
                    <input type="hidden" name="plus_code" id="plus_code" value="{{ old('plus_code', $store->location->plus_code ?? '') }}">
                    <span id="display-plus-code" class="hidden">{{ old('plus_code', $store->location->plus_code ?? '8G4P2QC9+XX') }}</span>
                </div>

                <!-- Detailed Address (Auto-populated from Map Pin) -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="address_text" class="block text-xs font-bold text-slate-200">
                            {{ __('merchant.onboarding.store.address_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-slate-400">{{ __('merchant.onboarding.store.address_hint') ?? 'Auto-fills when placing pin on map' }}</span>
                    </div>
                    <textarea name="address_text"
                              id="address_text"
                              rows="2"
                              required
                              placeholder="{{ __('merchant.onboarding.store.address_placeholder') }}"
                              class="w-full bg-[#0B1B30] border {{ $errors->has('address_text') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E] focus:border-[#FEA619]' }} rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none transition-colors">{{ old('address_text', $store->location->address_text ?? '') }}</textarea>
                    @error('address_text')
                        <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">error</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Store Contact Phone -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="contact_phone" class="block text-xs font-bold text-slate-200">
                            {{ __('merchant.onboarding.store.contact_phone_unified_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-slate-400">{{ __('merchant.onboarding.store.contact_phone_unified_hint') }}</span>
                    </div>
                    <input type="text"
                           name="contact_phone"
                           id="contact_phone"
                           value="{{ old('contact_phone', $store->contact_phone ?? $user->phone ?? '') }}"
                           required
                           placeholder="+20 10xxxxxxxx / +20 223910000"
                           class="w-full bg-[#0B1B30] border {{ $errors->has('contact_phone') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E] focus:border-[#FEA619]' }} rounded-xl px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none font-latin">
                    @error('contact_phone')
                        <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">error</span>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <!-- Store Photos: Single Mandatory Storefront Photo -->
                <div class="space-y-2 pt-2 border-t border-[#1A304E]">
                    <div class="flex items-center justify-between">
                        <span class="block text-xs font-bold text-slate-200">{{ __('merchant.onboarding.store.photos_single_heading') }}</span>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-[#10243E] text-[#FEA619] border border-[#1A304E] font-medium">{{ __('merchant.onboarding.store.photo_storefront_required_badge') }}</span>
                    </div>

                    <div class="p-4 rounded-xl border {{ $errors->has('storefront_file') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-[#1A304E]' }} bg-[#0B1B30] space-y-2.5">
                        <div class="flex items-center gap-2.5 text-xs font-bold text-white">
                            <div class="w-8 h-8 rounded-lg bg-[#081628] flex items-center justify-center text-[#FEA619] flex-shrink-0">
                                <span class="material-symbols-outlined text-lg">storefront</span>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white">{{ __('merchant.onboarding.store.photo_storefront_title') }} <span class="text-rose-500">*</span></span>
                                <span class="text-[11px] text-slate-400">{{ __('merchant.onboarding.store.photo_storefront_desc') }}</span>
                            </div>
                        </div>

                        @if(!empty($store?->storefront_photo_key))
                            <div class="flex items-center gap-2 p-2 rounded-lg bg-[#081628] border border-[#1A304E] text-[11px] text-emerald-400">
                                <span class="material-symbols-outlined text-base">task_alt</span>
                                <span class="font-medium">{{ __('merchant.onboarding.store.photo_on_record_badge') }} ({{ basename($store->storefront_photo_key) }})</span>
                            </div>
                        @endif

                        <input type="file"
                               name="storefront_file"
                               id="storefront_file"
                               accept="image/*"
                               onchange="previewStorefrontImage(this)"
                               class="w-full text-xs text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-[#10243E] file:text-slate-200 hover:file:bg-[#FEA619] hover:file:text-[#051424]">
                        @error('storefront_file')
                            <p class="text-xs text-rose-400 mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">error</span>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Deferred Photos Notice -->
                    <p class="text-[11px] text-slate-400 flex items-center gap-1.5 pt-0.5">
                        <span class="material-symbols-outlined text-xs text-slate-500">info</span>
                        <span>{{ __('merchant.onboarding.store.photos_deferred_notice') }}</span>
                    </p>
                </div>

                <!-- Submit Action Buttons -->
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-[#1A304E]">
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm rtl:rotate-180">arrow_back</span>
                            <span>{{ __('merchant.onboarding.common.back_to_hub') }}</span>
                        </a>
                        <span class="text-slate-600">|</span>
                        <a href="{{ route($lp.'merchant.onboarding.business') }}" class="text-xs text-slate-400 hover:text-white transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm rtl:rotate-180">chevron_left</span>
                            <span>{{ __('merchant.onboarding.common.previous_step') }}</span>
                        </a>
                    </div>
                    @if($isApproved)
                        <button type="button" disabled
                                class="px-6 py-2.5 rounded-xl bg-slate-700 text-slate-400 font-bold text-sm cursor-not-allowed flex items-center gap-2">
                            <span class="material-symbols-outlined text-base">lock</span>
                            <span>{{ __('merchant.onboarding.store.locked_notice_title') }}</span>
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
                    <span class="text-xs font-bold text-white">{{ __('merchant.onboarding.store.preview_title') }}</span>
                </div>
                <span class="text-[10px] text-slate-400 font-latin uppercase">{{ __('Live Preview') }}</span>
            </div>

            <!-- Simulated Card Body -->
            <div class="p-4 bg-[#051424] space-y-3.5">
                <!-- Cover Image & Badge -->
                <div class="relative w-full h-36 rounded-xl overflow-hidden bg-[#0B1B30] border border-[#1A304E] flex items-center justify-center">
                    <div id="preview-storefront-container" class="w-full h-full bg-[#081628] flex flex-col items-center justify-center p-4 text-center">
                        @if($store && $store->storefront_photo_url)
                            <img src="{{ $store->storefront_photo_url }}" id="preview-storefront-img" class="w-full h-full object-cover">
                        @else
                            <img src="" id="preview-storefront-img" class="w-full h-full object-cover hidden">
                            <div id="preview-placeholder-box" class="flex flex-col items-center justify-center">
                                <span class="material-symbols-outlined text-3xl text-slate-500 mb-1">storefront</span>
                                <span class="text-xs text-slate-400 font-medium">{{ __('merchant.onboarding.store.preview_placeholder_title') }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="absolute inset-0 bg-gradient-to-t from-[#051424] via-transparent to-transparent opacity-80 pointer-events-none"></div>

                    <!-- Verified Merchant Seal -->
                    <div class="absolute top-2.5 right-2.5 rtl:right-2.5 ltr:left-2.5 flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#051424]/90 backdrop-blur-sm border border-[#1A304E] text-emerald-400 text-[10px] font-bold">
                        <span class="material-symbols-outlined text-xs">verified</span>
                        <span>{{ __('merchant.onboarding.hub.preview_verified_seal') }}</span>
                    </div>

                    <!-- Store Logo & Live Names on Cover Bottom -->
                    <div class="absolute bottom-2.5 right-2.5 rtl:right-2.5 ltr:left-2.5 flex items-center gap-2">
                        <div class="w-9 h-9 rounded-lg bg-[#0B1B30] border border-[#1A304E] p-1 flex items-center justify-center shadow">
                            <span class="font-bold text-xs text-[#FEA619]">
                                {{ mb_substr(old('name_ar', $store->name_ar ?? $merchant->display_name ?? 'م'), 0, 1) }}
                            </span>
                        </div>
                        <div class="text-right rtl:text-right ltr:text-left">
                            <h5 id="preview-store-name-ar" class="text-xs font-bold text-white leading-tight drop-shadow truncate max-w-[170px]">
                                {{ old('name_ar', $store->name_ar ?? $merchant->display_name ?? __('merchant.onboarding.business.preview_default_name')) }}
                            </h5>
                            <span id="preview-store-name-en" class="text-[10px] text-[#FEA619] font-medium leading-tight block truncate max-w-[170px]">
                                {{ old('name_en', $store->name_en ?? 'Abdel Aziz Main Branch') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Location & Logistics -->
                <div class="space-y-1 text-xs text-slate-300">
                    <div class="flex items-center gap-1.5 text-slate-300">
                        <span class="material-symbols-outlined text-sm text-[#FEA619] flex-shrink-0">location_on</span>
                        <span id="preview-address" class="truncate">{{ old('address_text', $store->location->address_text ?? __('merchant.onboarding.business.preview_default_address')) }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-400 text-[11px]">
                        <span class="material-symbols-outlined text-sm text-[#FEA619] flex-shrink-0">explore</span>
                        <span class="font-mono text-[10px] text-[#FEA619] font-bold tracking-wide" dir="ltr" id="preview-plus-code">{{ old('plus_code', $store->location->plus_code ?? '8G4P2QC9+XX') }}</span>
                    </div>
                </div>

                <!-- Badges -->
                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-[#1A304E]">
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-slate-300 text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.common.abdel_aziz_street') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-slate-300 text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.store.preview_badge_pinned') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-[#10243E] text-[#FEA619] text-[10px] font-medium border border-[#1A304E]">
                        {{ __('merchant.onboarding.store.preview_badge_verified') }}
                    </span>
                </div>
            </div>

            <!-- Guidance Note -->
            <div class="p-4 bg-[#081628] border-t border-[#1A304E] space-y-2">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-200">
                    <span class="material-symbols-outlined text-sm text-[#FEA619]">near_me</span>
                    <span>{{ __('merchant.onboarding.store.accuracy_title') }}</span>
                </div>
                <p class="text-[11px] text-slate-400 leading-relaxed">
                    {{ __('merchant.onboarding.store.accuracy_desc') }}
                </p>
            </div>
        </div>

    </div>

</div>

<!-- Modal: Request New Market Addition -->
<div id="market-request-modal" class="hidden fixed inset-0 z-50 bg-[#051424]/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#081628] border border-[#1A304E] rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-[#1A304E] pb-3">
            <h3 class="font-bold text-base text-white">{{ __('merchant.onboarding.store.modal_title') }}</h3>
            <button type="button" onclick="document.getElementById('market-request-modal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <p class="text-xs text-slate-300 leading-relaxed">
            {{ __('merchant.onboarding.store.modal_desc') }}
        </p>

        <form id="market-request-form" onsubmit="submitMarketRequest(event)" class="space-y-3.5">
            <div>
                <label class="block text-xs font-bold text-slate-200 mb-1">{{ __('merchant.onboarding.store.modal_market_name') }}</label>
                <input type="text" id="req_market_name" required placeholder="{{ __('merchant.onboarding.store.modal_market_placeholder') }}" class="w-full bg-[#0B1B30] border border-[#1A304E] rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-[#FEA619]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-200 mb-1">{{ __('merchant.onboarding.store.modal_city') }}</label>
                <input type="text" id="req_city_name" placeholder="{{ __('merchant.onboarding.store.modal_city_placeholder') }}" class="w-full bg-[#0B1B30] border border-[#1A304E] rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-[#FEA619]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-200 mb-1">{{ __('merchant.onboarding.store.modal_notes') }}</label>
                <textarea id="req_notes" rows="2" class="w-full bg-[#0B1B30] border border-[#1A304E] rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-[#FEA619]"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-[#1A304E]">
                <button type="button" onclick="document.getElementById('market-request-modal').classList.add('hidden')" class="px-3.5 py-1.5 rounded-lg border border-[#1A304E] text-xs text-slate-300 hover:bg-[#10243E]">
                    {{ __('merchant.onboarding.store.modal_cancel') }}
                </button>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#FEA619] hover:bg-[#e59514] text-[#051424] font-bold text-xs">
                    {{ __('merchant.onboarding.store.modal_submit') }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/google-maps-manager.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Google Maps Pin Picker using ShaabyatiMaps manager
        if (window.ShaabyatiMaps && window.ShaabyatiMaps.initPinPicker) {
            window.ShaabyatiMaps.initPinPicker({
                containerId: 'store-map-picker',
                apiKey: '{{ config("services.google.maps_api_key") }}',
                mapId: '{{ config("services.google.maps_map_id") }}',
                latInputId: 'latitude',
                lngInputId: 'longitude',
                plusCodeInputId: 'plus_code',
                plusCodeDisplayId: 'display-plus-code',
                addressInputId: 'address_text',
                initialLat: '{{ $initialLat }}',
                initialLng: '{{ $initialLng }}',
                zoom: 17,
                locale: '{{ app()->getLocale() }}',
                pinLabel: '{{ __("merchant.onboarding.store.map_pin_label") }}',
                fallbackContainerId: 'map-vector-fallback',
                onLocationChanged: function(data) {
                    if (data.formattedAddress) {
                        const previewAddress = document.getElementById('preview-address');
                        if (previewAddress) previewAddress.textContent = data.formattedAddress;
                    }
                    if (data.plusCode) {
                        const previewPlus = document.getElementById('preview-plus-code');
                        if (previewPlus) previewPlus.textContent = data.plusCode;
                        const displayPlus = document.getElementById('display-plus-code');
                        if (displayPlus) displayPlus.textContent = data.plusCode;
                    }
                }
            });
        }
    });

    function copyPlusCode() {
        const displayEl = document.getElementById('display-plus-code');
        const hiddenEl = document.getElementById('plus_code');
        const code = displayEl ? displayEl.textContent.trim() : (hiddenEl ? hiddenEl.value.trim() : '');
        if (code && navigator.clipboard) {
            navigator.clipboard.writeText(code).then(() => {
                const originalText = displayEl.textContent;
                displayEl.textContent = '{{ __("merchant.onboarding.store.plus_code_copied") }}';
                setTimeout(() => {
                    displayEl.textContent = originalText;
                }, 1800);
            });
        }
    }

    function updateStorePreview() {
        const nameArInput = document.getElementById('name_ar');
        const nameEnInput = document.getElementById('name_en');
        const addressInput = document.getElementById('address_text');

        const previewNameAr = document.getElementById('preview-store-name-ar');
        const previewNameEn = document.getElementById('preview-store-name-en');
        const previewAddress = document.getElementById('preview-address');

        if (nameArInput && nameArInput.value.trim()) {
            previewNameAr.textContent = nameArInput.value.trim();
            if (previewNameEn && (!nameEnInput || !nameEnInput.value.trim())) {
                previewNameEn.textContent = nameArInput.value.trim();
            }
        }
        if (nameEnInput && nameEnInput.value.trim() && previewNameEn) {
            previewNameEn.textContent = nameEnInput.value.trim();
        }
        if (addressInput && addressInput.value.trim() && previewAddress) {
            previewAddress.textContent = addressInput.value.trim();
        }
    }

    function previewStorefrontImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('preview-storefront-img');
                const placeholder = document.getElementById('preview-placeholder-box');
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                }
                if (placeholder) {
                    placeholder.classList.add('hidden');
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function detectUserLocation() {
        if (!navigator.geolocation) {
            alert('{{ __("merchant.onboarding.store.geo_not_supported") }}');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude.toFixed(7);
                const lng = pos.coords.longitude.toFixed(7);
                document.getElementById('latitude').value = lat;
                document.getElementById('longitude').value = lng;

                if (window.ShaabyatiMaps && window.ShaabyatiMaps.activePinPicker) {
                    window.ShaabyatiMaps.activePinPicker.setPosition(parseFloat(lat), parseFloat(lng));
                }
            },
            (err) => alert('{{ __("merchant.onboarding.store.geo_failed") }}' + err.message)
        );
    }

    async function submitMarketRequest(e) {
        e.preventDefault();
        const name = document.getElementById('req_market_name').value;
        const city = document.getElementById('req_city_name').value;
        const notes = document.getElementById('req_notes').value;

        try {
            const res = await fetch('/api/v1/merchant/market-requests', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    requested_market_name: name,
                    city_name: city,
                    notes: notes
                })
            });
            if (res.ok) {
                alert('{{ __("merchant.onboarding.store.modal_success") }}');
                document.getElementById('market-request-modal').classList.add('hidden');
            } else {
                alert('{{ __("merchant.onboarding.store.modal_error") }}');
            }
        } catch(err) {
            alert(err.message);
        }
    }
</script>
@endpush
@endsection
