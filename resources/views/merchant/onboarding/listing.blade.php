@extends('merchant.layout.onboarding')

@section('title', __('Add First Product Listing'))

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
@endphp

<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="space-y-1">
        <div class="flex items-center gap-2 text-xs text-amber-500 font-bold uppercase tracking-wider">
            <span>{{ __('Stage 4 of 6') }}</span>
            <span>·</span>
            <span>{{ __('Catalog & First Offer') }}</span>
        </div>
        <h1 class="text-2xl font-extrabold text-white">{{ __('List Your First Product') }}</h1>
        <p class="text-xs text-slate-400">
            {{ __('Choose an existing product from the shared commercial catalog, or propose a new product if not found. You control your shop\'s price, stock, and warranty.') }}
        </p>
    </div>

    <!-- Mode Selector Tabs -->
    <div class="flex items-center gap-2 bg-slate-900 border border-slate-800 p-1.5 rounded-2xl">
        <button type="button"
                id="tab-catalog-btn"
                onclick="switchTab('catalog')"
                class="flex-1 py-2 rounded-xl text-xs font-bold transition-all bg-amber-500 text-slate-950 flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-base">search</span>
            <span>{{ __('Select From Shared Catalog') }}</span>
        </button>
        <button type="button"
                id="tab-propose-btn"
                onclick="switchTab('propose')"
                class="flex-1 py-2 rounded-xl text-xs font-bold transition-all text-slate-400 hover:text-white flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-base">add_box</span>
            <span>{{ __('Propose New Product') }}</span>
        </button>
    </div>

    <!-- Listing Form -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
        <form action="{{ route($lp.'merchant.onboarding.listing.save') }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="is_new_proposal" id="is_new_proposal" value="0">

            <!-- Section A: Shared Catalog Product Selection -->
            <div id="section-catalog" class="space-y-4">
                <div class="space-y-1.5">
                    <label for="product_variant_id" class="block text-xs font-bold text-slate-300">
                        {{ __('Choose Canonical Product & Variant') }} <span class="text-rose-500">*</span>
                    </label>
                    <select name="product_variant_id"
                            id="product_variant_id"
                            onchange="onProductSelect(this)"
                            class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition-colors">
                        <option value="">{{ __('Select an authentic catalog product...') }}</option>
                        @foreach($sampleProducts as $prod)
                            <optgroup label="{{ $prod->brand->name ?? '' }} — {{ $prod->name_ar }}">
                                @foreach($prod->variants as $variant)
                                    <option value="{{ $variant->id }}"
                                            data-name="{{ $prod->name_ar }}"
                                            data-brand="{{ $prod->brand->name ?? '' }}"
                                            data-model="{{ $prod->model }}"
                                            data-gtin="{{ $variant->gtin }}"
                                            data-desc="{{ $prod->description_ar }}">
                                        {{ $prod->name_ar }} · {{ $variant->option_signature ?? 'Standard' }} (Barcode: {{ $variant->gtin ?? 'N/A' }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <!-- Preview Selected Product Card -->
                <div id="selected-product-preview" class="hidden p-4 rounded-xl border border-amber-500/30 bg-amber-500/5 space-y-1">
                    <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider">{{ __('Selected Canonical Specifications') }}</span>
                    <h4 id="preview-title" class="text-sm font-bold text-white"></h4>
                    <p id="preview-model" class="text-xs text-slate-300"></p>
                    <p id="preview-gtin" class="text-xs text-slate-400 font-mono"></p>
                </div>
            </div>

            <!-- Section B: Propose New Product (Hidden by default) -->
            <div id="section-propose" class="hidden space-y-4 border-b border-slate-800 pb-5">
                <div class="bg-slate-800/60 p-3 rounded-xl text-xs text-slate-300">
                    <span class="font-bold text-amber-400">{{ __('Catalog Match Queue:') }}</span>
                    {{ __('Your proposed product will be created as provisional and reviewed by administrators for catalog deduplication.') }}
                </div>

                <div class="space-y-1.5">
                    <label for="proposed_name_ar" class="block text-xs font-bold text-slate-300">
                        {{ __('Product Name (Arabic)') }} <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="proposed_name_ar"
                           id="proposed_name_ar"
                           placeholder="{{ __('e.g., مكنسة كهربائية توشيبا 1800 وات تورنيدو') }}"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="proposed_category_id" class="block text-xs font-bold text-slate-300">
                            {{ __('Category') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="proposed_category_id" id="proposed_category_id" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                            <option value="">{{ __('Select category') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name_ar }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="proposed_brand_id" class="block text-xs font-bold text-slate-300">
                            {{ __('Brand') }}
                        </label>
                        <select name="proposed_brand_id" id="proposed_brand_id" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                            <option value="">{{ __('Select or unbranded') }}</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="proposed_model" class="block text-xs font-bold text-slate-300">
                        {{ __('Model / Part Number') }}
                    </label>
                    <input type="text"
                           name="proposed_model"
                           id="proposed_model"
                           placeholder="e.g., VC-1800T"
                           class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <!-- Section C: Merchant-Specific Offer Details -->
            <div class="space-y-4 pt-2">
                <h3 class="text-xs font-bold text-slate-200 uppercase tracking-wider border-b border-slate-800 pb-2">
                    {{ __('Your Store Offer & Pricing') }}
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="price" class="block text-xs font-bold text-slate-300">
                            {{ __('Your Selling Price (EGP / ج.م.)') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               step="0.01"
                               name="price"
                               id="price"
                               required
                               placeholder="18500.00"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white font-mono placeholder-slate-500 focus:outline-none focus:border-amber-500">
                    </div>

                    <div class="space-y-1.5">
                        <label for="compare_at_price" class="block text-xs font-bold text-slate-300">
                            {{ __('Original / Strikethrough Price (Optional)') }}
                        </label>
                        <input type="number"
                               step="0.01"
                               name="compare_at_price"
                               id="compare_at_price"
                               placeholder="19999.00"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white font-mono placeholder-slate-500 focus:outline-none focus:border-amber-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="stock_quantity" class="block text-xs font-bold text-slate-300">
                            {{ __('Available Physical Stock in Store') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               name="stock_quantity"
                               id="stock_quantity"
                               min="1"
                               value="5"
                               required
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-amber-500">
                    </div>

                    <div class="space-y-1.5">
                        <label for="condition" class="block text-xs font-bold text-slate-300">
                            {{ __('Product Condition') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="condition" id="condition" required class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                            @foreach($conditions as $c)
                                <option value="{{ $c->value }}" {{ $c->value === 'new' ? 'selected' : '' }}>
                                    {{ $c->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="warranty_type" class="block text-xs font-bold text-slate-300">
                            {{ __('Warranty Type') }}
                        </label>
                        <select name="warranty_type" id="warranty_type" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                            <option value="none">{{ __('No Warranty') }}</option>
                            <option value="seller" selected>{{ __('Store / Seller Warranty (ضمان المحل)') }}</option>
                            <option value="manufacturer">{{ __('Official Agent / Manufacturer Warranty (ضمان الوكيل)') }}</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="warranty_months" class="block text-xs font-bold text-slate-300">
                            {{ __('Warranty Duration (Months)') }}
                        </label>
                        <input type="number"
                               name="warranty_months"
                               id="warranty_months"
                               value="12"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-amber-500">
                    </div>
                </div>
            </div>

            <!-- Submit Action -->
            <div class="pt-4 flex items-center justify-between border-t border-slate-800">
                <a href="{{ route($lp.'merchant.onboarding') }}" class="text-xs text-slate-400 hover:text-white transition-colors">
                    {{ __('Back to Overview') }}
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition-all shadow-md flex items-center gap-2">
                    <span>{{ __('Submit Listing for Moderation') }}</span>
                    <span class="material-symbols-outlined text-base rtl:rotate-180">arrow_forward</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function switchTab(mode) {
        const isPropose = (mode === 'propose');
        document.getElementById('is_new_proposal').value = isPropose ? '1' : '0';

        const catBtn = document.getElementById('tab-catalog-btn');
        const propBtn = document.getElementById('tab-propose-btn');
        const catSec = document.getElementById('section-catalog');
        const propSec = document.getElementById('section-propose');

        if (isPropose) {
            catBtn.classList.remove('bg-amber-500', 'text-slate-950');
            catBtn.classList.add('text-slate-400');
            propBtn.classList.add('bg-amber-500', 'text-slate-950');
            propBtn.classList.remove('text-slate-400');
            catSec.classList.add('hidden');
            propSec.classList.remove('hidden');
            document.getElementById('product_variant_id').removeAttribute('required');
            document.getElementById('proposed_name_ar').setAttribute('required', 'required');
            document.getElementById('proposed_category_id').setAttribute('required', 'required');
        } else {
            propBtn.classList.remove('bg-amber-500', 'text-slate-950');
            propBtn.classList.add('text-slate-400');
            catBtn.classList.add('bg-amber-500', 'text-slate-950');
            catBtn.classList.remove('text-slate-400');
            catSec.classList.remove('hidden');
            propSec.classList.add('hidden');
            document.getElementById('product_variant_id').setAttribute('required', 'required');
            document.getElementById('proposed_name_ar').removeAttribute('required');
            document.getElementById('proposed_category_id').removeAttribute('required');
        }
    }

    function onProductSelect(select) {
        const option = select.options[select.selectedIndex];
        const preview = document.getElementById('selected-product-preview');

        if (!option.value) {
            preview.classList.add('hidden');
            return;
        }

        preview.classList.remove('hidden');
        document.getElementById('preview-title').textContent = (option.dataset.brand ? option.dataset.brand + ' ' : '') + option.dataset.name;
        document.getElementById('preview-model').textContent = option.dataset.model ? 'Model: ' + option.dataset.model : '';
        document.getElementById('preview-gtin').textContent = option.dataset.gtin ? 'GTIN / Barcode: ' + option.dataset.gtin : '';
    }
</script>
@endsection

