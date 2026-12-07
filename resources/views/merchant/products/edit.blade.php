@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'تعديل تفاصيل المنتج وعرض السعر' : 'Edit Product Details & Offer')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $locale = app()->getLocale();
@endphp

<div class="space-y-6 max-w-5xl mx-auto" x-data="{
    // The Color API & Colors management
    colors: {{ json_encode($colors ?: []) }},
    newColorName: '',
    newColorHex: '#1E293B',
    newColorStock: 1,
    colorSource: 'default',
    colorStatusLabel: '',
    colorError: '',
    colorPizzaSuggestions: [],
    isSearchingPizza: false,
    pizzaSearchTimeout: null,
    colorPresets: [
        { name_ar: 'وردي ناعم', name_en: 'Soft Pink', hex: '#F472B6' },
        { name_ar: 'وردي ذهبي', name_en: 'Rose Gold', hex: '#B76E79' },
        { name_ar: 'وردي فاقع', name_en: 'Vibrant Pink', hex: '#EC4899' },
        { name_ar: 'سماوي ثلجي', name_en: 'Ice Blue', hex: '#A0C4E2' },
        { name_ar: 'أسود فانتوم', name_en: 'Phantom Black', hex: '#1E293B' },
        { name_ar: 'أبيض لؤلؤي', name_en: 'Pearl White', hex: '#F8FAFC' },
        { name_ar: 'فضي تيتانيوم', name_en: 'Titanium Silver', hex: '#CBD5E1' },
        { name_ar: 'رمادي داكن', name_en: 'Space Gray', hex: '#475569' },
        { name_ar: 'أزرق كحلي', name_en: 'Navy Blue', hex: '#0F172A' },
        { name_ar: 'ذهبي كلاسيكي', name_en: 'Classic Gold', hex: '#E89725' },
        { name_ar: 'بنفسجي لافندر', name_en: 'Lavender Purple', hex: '#A855F7' },
        { name_ar: 'أخضر زمردي', name_en: 'Emerald Green', hex: '#10B981' }
    ],

    // Catalog Matching Search modal/drawer
    searchModalOpen: false,
    searchQuery: '',
    searchResults: [],
    isSearching: false,
    hasSearched: false,
    searchTimeout: null,

    // Dynamic Category Specifications state
    selectedCategoryId: '{{ old('primary_category_id', $product?->primary_category_id ?? '') }}',
    categoryAttributes: {{ json_encode($categoryAttributes->map(fn($a) => [
        'id' => $a->id,
        'code' => $a->code,
        'name' => $a->name,
        'type' => $a->type->value,
        'unit' => $a->unit,
        'is_required' => $a->is_required,
        'options' => $a->options_json,
    ])) }},
    loadingAttributes: false,

    // Brand Management (Hybrid Dropdown + Custom Text)
    brandMode: '{{ old('brand_name') ? 'custom' : 'select' }}',
    selectedBrandId: '{{ old('brand_id', $product->brand_id ?? '') }}',
    customBrandName: '{{ addslashes(old('brand_name', '')) }}',
    brandsList: {{ json_encode($brands->map(fn($b) => ['id' => $b->id, 'name' => $b->name])) }},
    brandSuggestions: [],
    filterBrandSuggestions() {
        const q = (this.customBrandName || '').trim().toLowerCase();
        if (!q) {
            this.brandSuggestions = [];
            return;
        }
        this.brandSuggestions = this.brandsList.filter(b => b.name.toLowerCase().includes(q));
    },
    selectBrandSuggestion(b) {
        this.selectedBrandId = b.id;
        this.customBrandName = '';
        this.brandMode = 'select';
        this.brandSuggestions = [];
    },
    switchToCustom() {
        this.brandMode = 'custom';
        this.selectedBrandId = '';
        this.brandSuggestions = [];
    },
    switchToSelect() {
        this.brandMode = 'select';
        this.customBrandName = '';
        this.brandSuggestions = [];
    },

    searchColorPizza(name) {
        clearTimeout(this.pizzaSearchTimeout);
        if (!name || name.trim().length < 2 || !window.ProductColorEngine) {
            this.colorPizzaSuggestions = [];
            this.isSearchingPizza = false;
            return;
        }
        this.isSearchingPizza = true;
        this.pizzaSearchTimeout = setTimeout(async () => {
            try {
                const res = await window.ProductColorEngine.searchByName(name);
                this.colorPizzaSuggestions = res.suggestions || [];
                if (res.bestMatch && res.bestMatch.hex) {
                    this.newColorHex = res.bestMatch.hex;
                    this.colorStatusLabel = '✓ ' + res.bestMatch.name;
                    this.colorSource = 'color_search';
                }
            } catch (err) {
                console.warn('Color search error', err);
            } finally {
                this.isSearchingPizza = false;
            }
        }, 220);
    },

    selectPizzaSuggestion(sug) {
        this.newColorName = sug.name;
        this.newColorHex = sug.hex;
        this.colorSource = 'color_search';
        this.colorStatusLabel = '✓ ' + sug.name;
        this.colorPizzaSuggestions = [];
    },

    onColorNameInput(val) {
        this.colorError = '';
        if (!val || !val.trim()) {
            this.colorStatusLabel = '';
            this.colorSource = 'default';
            this.colorPizzaSuggestions = [];
            return;
        }
        if (window.ProductColorEngine) {
            const res = window.ProductColorEngine.resolve(val);
            this.newColorHex = res.hex;
            this.colorSource = res.source;
            if (res.isMatch) {
                this.colorStatusLabel = '{{ $locale === 'ar' ? '✓ متطابق' : '✓ Matched' }}';
            } else {
                this.colorStatusLabel = '{{ $locale === 'ar' ? 'لون مولّد' : 'Generated' }}';
            }
            this.searchColorPizza(val);
        }
    },

    onHexInput(val) {
        this.colorError = '';
        this.newColorHex = val;
    },

    addColor() {
        this.colorError = '';
        const hex = (this.newColorHex || '').trim().toUpperCase();
        const name = (this.newColorName || '').trim();
        const stock = Math.max(0, parseInt(this.newColorStock) || 0);
        if (!name) {
            this.colorError = '{{ $locale === 'ar' ? 'يرجى كتابة اسم اللون' : 'Please enter a color name' }}';
            return;
        }
        if (!/^#[0-9A-F]{6}$|^#[0-9A-F]{3}$/i.test(hex)) {
            this.colorError = '{{ $locale === 'ar' ? 'كود اللون غير صالح (يجب أن يبدأ بـ # متبوعاً بـ 6 خانات)' : 'Invalid HEX code (must start with # followed by 6 hex chars)' }}';
            return;
        }
        const duplicate = this.colors.some(c => c.hex.toUpperCase() === hex || c.name.toLowerCase() === name.toLowerCase());
        if (duplicate) {
            this.colorError = '{{ $locale === 'ar' ? 'هذا اللون مضاف بالفعل' : 'This color is already added' }}';
            return;
        }
        this.colors.push({ name: name, hex: hex, stock: stock });
        this.newColorName = '';
        this.newColorStock = 1;
        this.colorStatusLabel = '';
        this.colorSource = 'default';
    },

    removeColor(index) {
        this.colors.splice(index, 1);
    },

    selectPresetColor(preset) {
        this.newColorName = '{{ $locale }}' === 'ar' ? preset.name_ar : preset.name_en;
        this.newColorHex = preset.hex;
        this.colorSource = 'dictionary';
        this.colorStatusLabel = '{{ $locale === 'ar' ? '✓ لون معتمد' : '✓ Standard' }}';
        this.colorError = '';
    },

    onSearchInput(val) {
        this.searchQuery = val;
        clearTimeout(this.searchTimeout);
        if (!val || val.trim().length < 2) {
            this.searchResults = [];
            this.hasSearched = false;
            this.isSearching = false;
            return;
        }
        this.isSearching = true;
        this.searchTimeout = setTimeout(() => {
            this.executeCatalogSearch(val.trim());
        }, 300);
    },

    async executeCatalogSearch(q) {
        try {
            const res = await fetch('{{ url($lp . 'merchant/products/catalog-search') }}?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            this.searchResults = data.products || [];
            this.hasSearched = true;
        } catch (e) {
            console.error('Catalog search error', e);
        } finally {
            this.isSearching = false;
        }
    },

    async onCategoryChanged(catId) {
        this.selectedCategoryId = catId;
        if (!catId) {
            this.categoryAttributes = [];
            return;
        }
        this.loadingAttributes = true;
        try {
            const res = await fetch('{{ url($lp . 'merchant/products/category-attributes') }}/' + catId);
            const data = await res.json();
            this.categoryAttributes = data.attributes || [];
        } catch (e) {
            console.error('Failed to load attributes', e);
        } finally {
            this.loadingAttributes = false;
        }
    }
}">
    <!-- Header & Breadcrumbs -->
    <div>
        <div class="flex items-center gap-2 text-xs text-[#8B9EB7] mb-1">
            <a href="{{ route($lp.'merchant.dashboard') }}" class="hover:text-white transition">
                {{ $locale === 'ar' ? 'الرئيسية' : 'Dashboard' }}
            </a>
            <span>/</span>
            <a href="{{ route($lp.'merchant.products.index') }}" class="hover:text-white transition">
                {{ $locale === 'ar' ? 'المنتجات والعروض' : 'Products & Offers' }}
            </a>
            <span>/</span>
            <span class="text-white font-medium">{{ $locale === 'ar' ? 'تعديل المنتج والعرض' : 'Edit Product' }}</span>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                    {{ $locale === 'ar' ? 'محرر تفاصيل المنتج وعرض السعر' : 'Product Details & Offer Editor' }}
                </h1>
                <p class="text-xs text-[#8B9EB7] mt-0.5">
                    {{ $locale === 'ar' ? 'تعديل بيانات المنتج، الألوان، المواصفات الفنية، وعرض السعر والمخزون.' : 'Update product details, colors, category specifications, and store offer.' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <!-- Duplicate Offer Button -->
                <a href="{{ route($lp.'merchant.products.duplicate', $listing) }}"
                   class="px-3.5 py-2 rounded-xl border border-[#1e3557] bg-[#132238] hover:border-[#E89725] text-xs font-semibold text-[#E89725] transition flex items-center gap-2 shadow-sm"
                   title="{{ $locale === 'ar' ? 'تكرار هذا العرض بمواصفات جديدة' : 'Duplicate this offer with new specifications' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                    </svg>
                    <span>{{ $locale === 'ar' ? 'تكرار العرض' : 'Duplicate Offer' }}</span>
                </a>

                <!-- Search & Match Catalog Button -->
                <button type="button"
                        @click="searchModalOpen = true"
                        class="px-4 py-2 rounded-xl border border-[#1e3557] bg-[#132238] hover:border-[#E89725] text-xs font-semibold text-white transition flex items-center gap-2 shadow-sm">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <span>{{ $locale === 'ar' ? 'البحث بالكتالوج / مطابقة صنف' : 'Search & Match Catalog' }}</span>
                </button>
            </div>
        </div>
    </div>

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs space-y-1">
            <div class="font-bold">{{ $locale === 'ar' ? 'يرجى مراجعة وتصحيح الأخطاء التالية:' : 'Please correct the following errors:' }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif



    <!-- Product Summary Bar -->
    <div class="p-4 rounded-2xl bg-[#132238] border border-[#1e3557] flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-center text-[#E89725] shrink-0 font-extrabold text-base shadow-inner">
                {{ strtoupper(substr($product->brand?->name ?? 'PR', 0, 2)) }}
            </div>
            <div>
                <div class="text-[11px] text-[#E89725] font-semibold">{{ $product->brand?->name ?? 'ماركة عامة' }} @if($product->model) · {{ $product->model }} @endif</div>
                <h2 class="text-sm font-bold text-white">{{ $product->name_ar }}</h2>
                <div class="text-[11px] text-[#8B9EB7] mt-0.5 flex items-center gap-2">
                    <span>{{ $product->primaryCategory?->name ?? 'القسم' }}</span>
                    @if($variant?->gtin)
                        <span>•</span>
                        <span class="font-mono">GTIN: {{ $variant->gtin }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div class="px-3 py-1.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs">
                <span class="text-[#8B9EB7]">{{ $locale === 'ar' ? 'سعر البيع:' : 'Price:' }}</span>
                <span class="font-bold text-[#E89725] ms-1">{{ number_format($listing->price, 2) }} ج.م</span>
            </div>
            <div class="px-3 py-1.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-xs">
                <span class="text-[#8B9EB7]">{{ $locale === 'ar' ? 'المخزون:' : 'Stock:' }}</span>
                <span class="font-bold text-white ms-1">{{ $listing->stock_quantity }}</span>
            </div>
        </div>
    </div>

    @if(!empty($colorVariantState) && $colorVariantState === 'partial')
        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs flex items-start gap-3">
            <span class="material-symbols-outlined text-amber-400 shrink-0 mt-0.5">warning</span>
            <div>
                <strong class="font-bold block">{{ $locale === 'ar' ? 'تحديث المخزون لكل لون مطلوب' : 'Color Inventory Setup Required' }}</strong>
                <p class="mt-0.5 text-amber-200/80">
                    {{ $locale === 'ar' ? 'هذا المنتج يحتوي على عدة ألوان مسجلة ولكن لم يتم ضبط مخزون منفصل لكل لون بعد. يرجى تحديد كمية المخزون المتاحة لكل لون أدناه لتفعيل إدارة المخزون المستقلة.' : 'This product has multiple colors without independent stock allocations. Please specify the stock for each color below to activate per-color inventory.' }}
                </p>
            </div>
        </div>
    @endif

    <!-- Main Edit Form -->
    <form action="{{ route($lp . 'merchant.products.update', $listing) }}"
          method="POST"
          enctype="multipart/form-data"
          class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Hidden Serialized Colors Input -->
        <input type="hidden" name="colors" :value="JSON.stringify(colors)">

        <!-- 1. Product Canonical Details -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 shadow-sm">
            <div class="border-b border-[#1e3557] pb-3">
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>{{ $locale === 'ar' ? '1. بيانات الصنف الأساسية (Product Details)' : '1. Core Product Details' }}</span>
                </h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'اسم المنتج بالعربية *' : 'Product Name (Arabic) *' }}</label>
                    <input type="text"
                           name="name_ar"
                           value="{{ old('name_ar', $product->name_ar) }}"
                           required
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'اسم المنتج بالإنجليزية' : 'Product Name (English)' }}</label>
                    <input type="text"
                           name="name_en"
                           value="{{ old('name_en', $product->name_en) }}"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                </div>

                <!-- Brand (Hybrid Dropdown + Custom Text) -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-semibold text-[#8B9EB7]">{{ $locale === 'ar' ? 'العلامة التجارية (Brand)' : 'Brand' }}</label>
                        <button type="button"
                                @click="brandMode === 'select' ? switchToCustom() : switchToSelect()"
                                class="text-[11px] font-medium text-[#E89725] hover:underline flex items-center gap-1">
                            <span x-show="brandMode === 'select'">{{ $locale === 'ar' ? '+ كتابة ماركة جديدة' : '+ Enter custom brand' }}</span>
                            <span x-show="brandMode === 'custom'" x-cloak>{{ $locale === 'ar' ? '← اختيار من القائمة' : '← Select from list' }}</span>
                        </button>
                    </div>

                    <!-- Dropdown Select Mode -->
                    <div x-show="brandMode === 'select'">
                        <select name="brand_id"
                                x-model="selectedBrandId"
                                @change="if ($event.target.value === '__custom__') { switchToCustom(); }"
                                class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                            <option value="">{{ $locale === 'ar' ? '-- بدون علامة تجارية محددة --' : '-- No Specific Brand --' }}</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" {{ (string)old('brand_id', $product->brand_id) === (string)$brand->id ? 'selected' : '' }}>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                            <option value="__custom__" class="text-[#E89725] font-semibold">
                                {{ $locale === 'ar' ? '+ ماركة أخرى (كتابة يدوية)...' : '+ Other / Enter New Brand...' }}
                            </option>
                        </select>
                    </div>

                    <!-- Custom Text Input Mode with Live Matching -->
                    <div x-show="brandMode === 'custom'" x-cloak class="relative space-y-1">
                        <div class="relative">
                            <input type="text"
                                   name="brand_name"
                                   x-model="customBrandName"
                                   @input="filterBrandSuggestions()"
                                   placeholder="{{ $locale === 'ar' ? 'اكتب اسم الماركة (مثال: Realme, Oppo, Baseus)' : 'Type brand name (e.g. Realme, Oppo, Baseus)' }}"
                                   class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725] text-xs">
                            <button type="button"
                                    x-show="customBrandName"
                                    @click="customBrandName = ''; brandSuggestions = []"
                                    class="absolute ltr:right-3 rtl:left-3 top-2.5 text-[#8B9EB7] hover:text-white text-xs">
                                ✕
                            </button>
                        </div>

                        <!-- Live Existing Brand Suggestions to avoid typos/duplicates -->
                        <div x-show="brandSuggestions.length > 0" x-cloak
                             class="absolute z-20 w-full mt-1 bg-[#0E1B2E] border border-[#1e3557] rounded-xl shadow-xl overflow-hidden max-h-36 overflow-y-auto">
                            <div class="p-2 text-[10px] text-[#8B9EB7] bg-[#132238] border-b border-[#1e3557]">
                                {{ $locale === 'ar' ? 'ماركات مسجلة مشابهة (انقر للاختيار):' : 'Matching existing brands (click to choose):' }}
                            </div>
                            <template x-for="sug in brandSuggestions" :key="sug.id">
                                <button type="button"
                                        @click="selectBrandSuggestion(sug)"
                                        class="w-full text-start px-3 py-1.5 text-xs text-white hover:bg-[#182a45] hover:text-[#E89725] flex items-center justify-between transition">
                                    <span x-text="sug.name"></span>
                                    <span class="text-[10px] text-[#8B9EB7]">{{ $locale === 'ar' ? 'ماركة معتمدة' : 'Verified Brand' }}</span>
                                </button>
                            </template>
                        </div>

                        <p class="text-[10px] text-[#8B9EB7]">
                            {{ $locale === 'ar' ? 'سيتم إنشاء الماركة ومراجعتها واعتمادها من الإدارة مع المنتج.' : 'New brand will be submitted and verified during listing review.' }}
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'الموديل / رقم الطراز (Model)' : 'Model Number' }}</label>
                    <input type="text"
                           name="model"
                           value="{{ old('model', $product->model) }}"
                           placeholder="e.g. SM-A556E"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                </div>

                <!-- Category Switcher (Hierarchical & Validated) -->
                <div class="md:col-span-2">
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'تصنيف وقسم المنتج (Category)' : 'Category' }}</label>
                    <select name="primary_category_id"
                            @change="onCategoryChanged($event.target.value)"
                            class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                        <option value="">{{ $locale === 'ar' ? '-- اختر القسم المناسب للمنتج --' : '-- Select Product Category --' }}</option>
                        @if(isset($selectorCategories))
                            @foreach($selectorCategories as $catItem)
                                <option value="{{ $catItem['id'] }}"
                                        {{ (string)old('primary_category_id', $product->primary_category_id) === (string)$catItem['id'] ? 'selected' : '' }}
                                        {{ !$catItem['is_assignable'] ? 'disabled class=text-slate-500 font-bold bg-[#070e1a]' : 'class=text-white' }}>
                                    {!! str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $catItem['depth'] ?? 0) !!}
                                    @if(($catItem['depth'] ?? 0) > 0) ↳ @endif
                                    {{ $locale === 'ar' ? $catItem['name_ar'] : ($catItem['name_en'] ?: $catItem['name_ar']) }}
                                    @if(!$catItem['is_assignable'])
                                        ({{ $locale === 'ar' ? 'قسم رئيسي للتنظيم' : 'Parent Category' }})
                                    @endif
                                </option>
                            @endforeach
                        @else
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string)old('primary_category_id', $product->primary_category_id) === (string)$cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'وصف المنتج بالعربية' : 'Description (Arabic)' }}</label>
                    <textarea name="description_ar"
                              rows="2"
                              class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">{{ old('description_ar', $product->description_ar) }}</textarea>
                </div>
            </div>
        </div>

        <!-- 2. Functional Product Color Management (Swatches Bar, HEX Picker, Name, Presets) -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 shadow-sm">
            <div class="border-b border-[#1e3557] pb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="7" r="1.5" fill="currentColor"></circle>
                            <circle cx="16" cy="10" r="1.5" fill="currentColor"></circle>
                            <circle cx="8" cy="10" r="1.5" fill="currentColor"></circle>
                            <circle cx="10" cy="15" r="1.5" fill="currentColor"></circle>
                        </svg>
                        <span>{{ $locale === 'ar' ? '2. ألوان الصنف وعينات الـ HEX' : '2. Product Colors & Swatches' }}</span>
                    </h3>
                    <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                        {{ $locale === 'ar' ? 'عيّن ألوان المنتج بالاسم أو كود HEX الدقيق، وتظهر كعينات تفاعلية في المتجر.' : 'Assign available color options with verified names and HEX values.' }}
                    </p>
                </div>

                <span class="text-xs text-[#8B9EB7] font-mono" x-text="colors.length + ' {{ $locale === 'ar' ? 'ألوان' : 'colors' }}'"></span>
            </div>

            <!-- 1. Active Assigned Swatches Strip -->
            <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] min-h-[52px] flex items-center gap-2 flex-wrap">
                <template x-for="(col, idx) in colors" :key="col.hex + idx">
                    <div class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-[#132238] border border-[#1e3557] text-xs text-white">
                        <span class="w-3.5 h-3.5 rounded-full border border-white/20 shrink-0" :style="{ backgroundColor: col.hex }"></span>
                        <span class="font-medium" x-text="col.name"></span>
                        <span class="text-[10px] text-[#8B9EB7] font-mono" x-text="col.hex"></span>
                        <div class="flex items-center gap-1 ms-1 px-1.5 py-0.5 rounded bg-[#0a1424] border border-[#1e3557]">
                            <span class="text-[10px] text-[#8B9EB7]">{{ $locale === 'ar' ? 'المخزون:' : 'Stock:' }}</span>
                            <input type="number" min="0" x-model.number="col.stock" class="w-12 text-center text-xs font-bold text-[#E89725] bg-transparent focus:outline-none">
                        </div>
                        <button type="button" @click="removeColor(idx)" class="text-[#8B9EB7] hover:text-rose-400 ms-0.5 transition" title="{{ $locale === 'ar' ? 'حذف' : 'Remove' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>
                </template>

                <div x-show="colors.length === 0" class="text-xs text-[#8B9EB7] py-0.5 px-1">
                    {{ $locale === 'ar' ? 'لا توجد ألوان مضافة بعد. اكتب اسماً أدناه أو اختر من النماذج الجاهزة.' : 'No colors added yet. Type a color name below or pick from presets.' }}
                </div>
            </div>

            <!-- 2. Unified Input Bar (12-Column Grid, all h-10) -->
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <!-- Color Name Input (5 cols) -->
                    <div class="sm:col-span-5">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-medium text-[#8B9EB7]">{{ $locale === 'ar' ? 'اسم اللون' : 'Color Name' }}</label>
                            <span x-show="colorStatusLabel" x-cloak
                                  :class="colorSource === 'generated' ? 'text-amber-400/90' : 'text-emerald-400/90'"
                                  class="text-[10px] font-mono"
                                  x-text="colorStatusLabel">
                            </span>
                        </div>
                        <div class="relative">
                            <input type="text"
                                   x-model="newColorName"
                                   @input="onColorNameInput($event.target.value)"
                                   @keydown.enter.prevent="addColor()"
                                   placeholder="{{ $locale === 'ar' ? 'وردي، كحلي، Rose Gold، Ice Blue...' : 'e.g. Navy Blue, Rose Gold, Ice Blue, Pink...' }}"
                                   class="w-full h-10 px-3 ps-9 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder:text-[#8B9EB7]/50 focus:border-[#E89725] focus:outline-none transition">
                            <!-- Dynamic Preview Dot inside input -->
                            <div class="absolute inset-y-0 start-2.5 flex items-center pointer-events-none">
                                <span class="w-4 h-4 rounded-full border border-white/20 transition-colors duration-150 shrink-0"
                                      :style="{ backgroundColor: newColorHex }"></span>
                            </div>
                        </div>
                    </div>

                    <!-- HEX Input with embedded picker well (3 cols) -->
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-medium text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'كود الـ HEX' : 'HEX Code' }}</label>
                        <div class="relative flex items-center">
                            <div class="absolute inset-y-0 start-1.5 flex items-center">
                                <label class="w-7 h-7 rounded-lg overflow-hidden border border-[#1e3557] cursor-pointer flex items-center justify-center bg-[#132238] hover:border-[#E89725] transition">
                                    <input type="color"
                                           x-model="newColorHex"
                                           @input="onHexInput($event.target.value)"
                                           @change="onHexInput($event.target.value)"
                                           class="opacity-0 w-0 h-0 cursor-pointer">
                                    <span class="w-full h-full" :style="{ backgroundColor: newColorHex }"></span>
                                </label>
                            </div>
                            <input type="text"
                                   x-model="newColorHex"
                                   @input="onHexInput($event.target.value)"
                                   placeholder="#1E293B"
                                   maxlength="7"
                                   class="w-full h-10 px-3 ps-10 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs font-mono uppercase focus:border-[#E89725] focus:outline-none transition">
                        </div>
                    </div>

                    <!-- Initial Stock Input (2 cols) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'الكمية' : 'Stock' }}</label>
                        <input type="number"
                               min="0"
                               x-model.number="newColorStock"
                               class="w-full h-10 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs text-center font-bold focus:border-[#E89725] focus:outline-none transition">
                    </div>

                    <!-- Add Button (2 cols) -->
                    <div class="sm:col-span-2">
                        <button type="button"
                                @click="addColor()"
                                class="w-full h-10 px-3 rounded-xl font-semibold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] text-xs transition flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                            </svg>
                            <span>{{ $locale === 'ar' ? 'إضافة' : 'Add' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Error feedback if any -->
                <div x-show="colorError" x-cloak class="text-rose-400 text-xs flex items-center gap-1.5 pt-0.5">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span x-text="colorError"></span>
                </div>

                <!-- 3. Color Suggestions Drawer -->
                <div x-show="colorPizzaSuggestions.length > 0"
                     x-cloak
                     class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] space-y-1.5">
                    <div class="text-[11px] text-[#8B9EB7] font-medium">
                        {{ $locale === 'ar' ? 'اقتراحات الأسماء المقاربة:' : 'Name Suggestions:' }}
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="sug in colorPizzaSuggestions" :key="sug.name + sug.hex">
                            <button type="button"
                                    @click="selectPizzaSuggestion(sug)"
                                    class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-[#1e3557] bg-[#132238] hover:border-[#E89725] transition text-xs text-white">
                                <span class="w-2.5 h-2.5 rounded-full border border-white/20 shrink-0" :style="{ backgroundColor: sug.hex }"></span>
                                <span class="font-medium" x-text="sug.name"></span>
                                <span class="text-[10px] text-[#8B9EB7] font-mono" x-text="sug.hex"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- 4. Quiet Retail Presets Row -->
                <div class="pt-2 border-t border-[#1e3557]/60 flex items-center gap-2 flex-wrap">
                    <span class="text-xs text-[#8B9EB7] shrink-0">{{ $locale === 'ar' ? 'ألوان شائعة:' : 'Retail Presets:' }}</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="preset in colorPresets" :key="preset.hex">
                            <button type="button"
                                    @click="selectPresetColor(preset)"
                                    class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-[#1e3557] bg-[#0a1424] hover:border-[#E89725] transition text-xs text-white">
                                <span class="w-2.5 h-2.5 rounded-full border border-white/20 shrink-0" :style="{ backgroundColor: preset.hex }"></span>
                                <span x-text="'{{ $locale }}' === 'ar' ? preset.name_ar : preset.name_en"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <div x-show="colorError" x-cloak class="text-rose-400 text-xs font-semibold flex items-center gap-1.5">
                <svg class="w-4 h-4 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span x-text="colorError"></span>
            </div>
        </div>

        <!-- 3. Dynamic Category Specifications (Always Present & Loaded with Saved Values) -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 shadow-sm">
            <div class="border-b border-[#1e3557] pb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <line x1="4" y1="21" x2="4" y2="14"></line>
                            <line x1="4" y1="10" x2="4" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12" y2="3"></line>
                            <line x1="20" y1="21" x2="20" y2="16"></line>
                            <line x1="20" y1="12" x2="20" y2="3"></line>
                            <line x1="1" y1="14" x2="7" y2="14"></line>
                            <line x1="9" y1="8" x2="15" y2="8"></line>
                            <line x1="17" y1="16" x2="23" y2="16"></line>
                        </svg>
                        <span>{{ $locale === 'ar' ? '3. مواصفات القسم الفنية (Category Specifications)' : '3. Technical Specifications' }}</span>
                    </h3>
                    <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                        {{ $locale === 'ar' ? 'الخصائص المعتمدة لقسم المنتج لتفعيل فلاتر البحث والمقارنة للمستهلكين.' : 'Standard specifications mapped to marketplace filters.' }}
                    </p>
                </div>
                <span x-show="loadingAttributes" x-cloak class="text-xs text-[#E89725]">{{ $locale === 'ar' ? 'جاري تحديث الحقول...' : 'Updating fields...' }}</span>
            </div>

            <!-- Server Rendered Attributes with Existing Values Pre-Filled -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                @forelse($categoryAttributes as $attr)
                    @php
                        $savedRaw = $savedAttributes[$attr->id] ?? null;
                    @endphp
                    <div>
                        <label class="block text-[#8B9EB7] mb-1 font-semibold flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1 flex-wrap">
                                <span>{{ $attr->name }}</span>
                                @if($attr->unit)
                                    <span class="text-[#E89725] font-mono">({{ $attr->unit }})</span>
                                @endif
                                @if($attr->is_required || $attr->requirement_level === 'required')
                                    <span class="text-rose-400 font-bold">*</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                @if($attr->requirement_level === 'recommended')
                                    <span class="text-[9px] text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded border border-emerald-500/20 font-bold">
                                        {{ $locale === 'ar' ? 'موصى به' : 'Recommended' }}
                                    </span>
                                @endif
                                @if($attr->spec_group_en || $attr->spec_group_ar)
                                    <span class="text-[9px] text-sky-300 bg-sky-500/10 px-1.5 py-0.5 rounded border border-sky-500/20">
                                        {{ $attr->spec_group }}
                                    </span>
                                @endif
                                @if($product && $attr->category_id !== $product->primary_category_id)
                                    <span class="text-[9px] text-amber-400/90 bg-amber-400/10 px-1.5 py-0.5 rounded border border-amber-400/20">
                                        {{ $locale === 'ar' ? 'موروث' : 'Inherited' }}
                                    </span>
                                @endif
                            </div>
                        </label>

                        @if($attr->type->value === 'boolean')
                            <select name="attributes[{{ $attr->id }}]" class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                <option value="">{{ $locale === 'ar' ? '-- اختر --' : '-- Select --' }}</option>
                                <option value="1" {{ (string)old("attributes.{$attr->id}", $savedRaw) === '1' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'نعم (Yes)' : 'Yes' }}</option>
                                <option value="0" {{ (string)old("attributes.{$attr->id}", $savedRaw) === '0' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'لا (No)' : 'No' }}</option>
                            </select>

                        @elseif($attr->type->value === 'select' && !empty($attr->options_json))
                            <select name="attributes[{{ $attr->id }}]" class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                <option value="">{{ $locale === 'ar' ? '-- اختر خياراً --' : '-- Select Option --' }}</option>
                                @foreach($attr->options_json as $opt)
                                    @php
                                        $optVal = is_array($opt) ? ($opt['value'] ?? '') : $opt;
                                        $optLabel = is_array($opt) ? ($locale === 'ar' ? ($opt['label_ar'] ?? $optVal) : ($opt['label_en'] ?? $optVal)) : $opt;
                                    @endphp
                                    <option value="{{ $optVal }}" {{ (string)old("attributes.{$attr->id}", $savedRaw) === (string)$optVal ? 'selected' : '' }}>
                                        {{ $optLabel }}
                                    </option>
                                @endforeach
                            </select>

                        @elseif($attr->type->value === 'multi_select' && !empty($attr->options_json))
                            @php
                                $selectedArr = is_array($savedRaw) ? $savedRaw : (is_array(old("attributes.{$attr->id}")) ? old("attributes.{$attr->id}") : []);
                            @endphp
                            <div class="space-y-1.5 p-2 rounded-xl bg-[#0a1424] border border-[#1e3557] max-h-36 overflow-y-auto">
                                @foreach($attr->options_json as $opt)
                                    @php
                                        $optVal = is_array($opt) ? ($opt['value'] ?? '') : $opt;
                                        $optLabel = is_array($opt) ? ($locale === 'ar' ? ($opt['label_ar'] ?? $optVal) : ($opt['label_en'] ?? $optVal)) : $opt;
                                        $isChecked = in_array($optVal, (array)$selectedArr, true);
                                    @endphp
                                    <label class="flex items-center gap-2 text-white cursor-pointer hover:text-[#E89725]">
                                        <input type="checkbox" name="attributes[{{ $attr->id }}][]" value="{{ $optVal }}" {{ $isChecked ? 'checked' : '' }}
                                               class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                                        <span>{{ $optLabel }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @elseif($attr->type->value === 'range')
                            @php
                                $rangeVal = is_array($savedRaw) ? $savedRaw : ['min' => '', 'max' => ''];
                            @endphp
                            <div class="grid grid-cols-2 gap-2">
                                <input type="number" step="any" name="attributes[{{ $attr->id }}][min]" value="{{ old("attributes.{$attr->id}.min", $rangeVal['min'] ?? '') }}" placeholder="{{ $locale === 'ar' ? 'الحد الأدنى' : 'Min' }}"
                                       class="w-full px-2.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                <input type="number" step="any" name="attributes[{{ $attr->id }}][max]" value="{{ old("attributes.{$attr->id}.max", $rangeVal['max'] ?? '') }}" placeholder="{{ $locale === 'ar' ? 'الحد الأقصى' : 'Max' }}"
                                       class="w-full px-2.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                            </div>

                        @elseif($attr->type->value === 'measurement')
                            <div class="relative flex items-center">
                                <input type="number"
                                       step="any"
                                       name="attributes[{{ $attr->id }}]"
                                       value="{{ old("attributes.{$attr->id}", $savedRaw) }}"
                                       class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725] ltr:pr-14 rtl:pl-14">
                                @if($attr->unit)
                                    <span class="absolute ltr:right-2.5 rtl:left-2.5 text-[11px] font-bold text-[#E89725] px-1.5 py-0.5 rounded bg-[#132238] border border-[#1e3557]">
                                        {{ $attr->unit }}
                                    </span>
                                @endif
                            </div>

                        @elseif($attr->type->value === 'number')
                            <input type="number"
                                   step="any"
                                   name="attributes[{{ $attr->id }}]"
                                   value="{{ old("attributes.{$attr->id}", $savedRaw) }}"
                                   class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">

                        @elseif($attr->type->value === 'date')
                            <input type="date"
                                   name="attributes[{{ $attr->id }}]"
                                   value="{{ old("attributes.{$attr->id}", $savedRaw) }}"
                                   class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">

                        @else
                            <input type="text"
                                   name="attributes[{{ $attr->id }}]"
                                   value="{{ old("attributes.{$attr->id}", $savedRaw) }}"
                                   class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                        @endif
                    </div>
                @empty
                    <div class="col-span-full p-4 text-center rounded-xl bg-[#0a1424] border border-[#1e3557]/60 text-xs text-[#8B9EB7]">
                        {{ $locale === 'ar' ? 'لا توجد مواصفات فنية إضافية مخصصة لهذا القسم حالياً.' : 'No specific technical specifications configured for this category yet.' }}
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 4. Commercial Offer & Branch Stock (M-07) -->
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 shadow-sm">
            <div class="border-b border-[#1e3557] pb-3">
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>{{ $locale === 'ar' ? '4. بيانات عرض البيع والمخزون في المحل (Store Offer & Stock)' : '4. Commercial Offer & Branch Stock' }}</span>
                </h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'فرع المحل المعروض به *' : 'Store Branch *' }}</label>
                    <select name="store_id" required class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ (string)old('store_id', $listing->store_id) === (string)$st->id ? 'selected' : '' }}>
                                {{ $st->name_ar }} ({{ $st->market?->name_ar ?? 'شارع تجاري' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'حالة السلعة *' : 'Item Condition *' }}</label>
                    <select name="condition" required class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                        <option value="new" {{ old('condition', $listing->condition->value ?? $listing->condition) === 'new' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'جديد بالكرتونة والضمان (New)' : 'Brand New' }}</option>
                        <option value="open_box" {{ old('condition', $listing->condition->value ?? $listing->condition) === 'open_box' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مفتوح للتجربة كسر زيرو (Open Box)' : 'Open Box' }}</option>
                        <option value="refurbished" {{ old('condition', $listing->condition->value ?? $listing->condition) === 'refurbished' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مجدد مضمون (Refurbished)' : 'Refurbished' }}</option>
                        <option value="used" {{ old('condition', $listing->condition->value ?? $listing->condition) === 'used' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مستعمل بحالة جيدة (Used)' : 'Used' }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'سعر البيع للزبون (EGP) *' : 'Selling Price (EGP) *' }}</label>
                    <input type="number"
                           step="0.5"
                           name="price"
                           value="{{ old('price', $listing->price) }}"
                           required
                           oninput="window.syncMerchantEditProfit && window.syncMerchantEditProfit(this.closest('form'), 'price')"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-sm font-bold text-[#E89725] outline-none focus:border-[#E89725]">
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'سعر التكلفة (خاص بك - EGP)' : 'Cost Price (Private - EGP)' }}</label>
                    <input type="number"
                           step="0.5"
                           min="0"
                           name="cost_price"
                           value="{{ old('cost_price', $listing->cost_price !== null ? number_format((float) $listing->cost_price, 2, '.', '') : '') }}"
                           oninput="window.syncMerchantEditProfit && window.syncMerchantEditProfit(this.closest('form'), 'cost')"
                           placeholder="{{ $locale === 'ar' ? 'اختياري لحساب الربح' : 'Optional for profit calc' }}"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-sm font-semibold outline-none focus:border-[#E89725]">
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'الربح المتوقع للوحدة (EGP)' : 'Estimated Unit Profit (EGP)' }}</label>
                    @php
                        $initProfit = $listing->cost_price !== null
                            ? number_format((float) $listing->price - (float) $listing->cost_price, 2, '.', '')
                            : '';
                    @endphp
                    <input type="number"
                           step="0.5"
                           data-profit-input
                           value="{{ $initProfit }}"
                           oninput="window.syncMerchantEditProfit && window.syncMerchantEditProfit(this.closest('form'), 'profit')"
                           placeholder="{{ $locale === 'ar' ? 'يُحسب تلقائياً' : 'Auto-calculated' }}"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-emerald-500/30 text-emerald-400 text-sm font-bold outline-none focus:border-emerald-400">
                </div>
                <script>
                    window.syncMerchantEditProfit = function (form, source) {
                        if (!form) { return; }
                        const priceEl = form.querySelector('input[name="price"]');
                        const costEl = form.querySelector('input[name="cost_price"]');
                        const profitEl = form.querySelector('input[data-profit-input]');
                        if (!priceEl || !costEl || !profitEl) { return; }
                        const price = parseFloat(priceEl.value);
                        const cost = parseFloat(costEl.value);
                        const profit = parseFloat(profitEl.value);
                        if (source === 'profit' && !isNaN(price) && !isNaN(profit)) {
                            costEl.value = Math.max(0, price - profit).toFixed(2);
                        } else if (!isNaN(price) && !isNaN(cost)) {
                            profitEl.value = (price - cost).toFixed(2);
                        }
                    };
                </script>

                <div>
                    <div x-show="colors.length > 0">
                        <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'إجمالي المخزون (محسوب من الألوان)' : 'Total Stock (from colors)' }}</label>
                        <div class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-[#E89725] font-bold text-sm flex items-center justify-between">
                            <span x-text="colors.reduce((sum, c) => sum + (parseInt(c.stock) || 0), 0) + ' {{ $locale === 'ar' ? 'قطعة' : 'units' }}'"></span>
                            <span class="text-[10px] text-[#8B9EB7] font-normal">{{ $locale === 'ar' ? 'موزع حسب الألوان' : 'Color breakdown' }}</span>
                        </div>
                        <input type="hidden" name="stock_quantity" :value="colors.reduce((sum, c) => sum + (parseInt(c.stock) || 0), 0)">
                    </div>
                    <div x-show="colors.length === 0">
                        <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'الكمية المتوفرة بالمخزون في الفرع *' : 'Available Branch Stock *' }}</label>
                        <input type="number"
                               name="stock_quantity"
                               value="{{ old('stock_quantity', $listing->stock_quantity) }}"
                               min="0"
                               class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-bold outline-none focus:border-[#E89725]">
                    </div>
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'كود الصنف الداخلي للمحل (SKU)' : 'Internal Store SKU' }}</label>
                    <input type="text"
                           name="seller_sku"
                           value="{{ old('seller_sku', $listing->seller_sku) }}"
                           placeholder="e.g. SHOP-AZ-041"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono outline-none focus:border-[#E89725]">
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'الباركود الدولي (GTIN / Barcode)' : 'Barcode / GTIN' }}</label>
                    <input type="text"
                           name="gtin"
                           value="{{ old('gtin', $variant?->gtin) }}"
                           placeholder="8806095384123"
                           class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono outline-none focus:border-[#E89725]">
                </div>

                <div>
                    <label class="block text-[#8B9EB7] mb-1 font-semibold">{{ $locale === 'ar' ? 'حالة العرض في المتجر' : 'Offer Status' }}</label>
                    <select name="status" class="w-full py-2.5 px-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                        <option value="active" {{ old('status', $listing->status->value ?? $listing->status) === 'active' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'نشط ومعروض للبيع (Active)' : 'Active' }}</option>
                        <option value="draft" {{ old('status', $listing->status->value ?? $listing->status) === 'draft' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مسودة غير منشورة (Draft)' : 'Draft' }}</option>
                        <option value="paused" {{ old('status', $listing->status->value ?? $listing->status) === 'paused' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'متوقف مؤقتاً (Paused)' : 'Paused' }}</option>
                    </select>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="flex items-center justify-between pt-4 border-t border-[#1e3557]">
                <a href="{{ route($lp.'merchant.products.index') }}"
                   class="px-5 py-2.5 rounded-xl border border-[#1e3557] text-gray-400 hover:text-white transition text-xs font-semibold">
                    {{ $locale === 'ar' ? 'إلغاء والعودة' : 'Cancel' }}
                </a>

                <button type="submit"
                        class="px-8 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#f5a438] text-[#0E1B2E] transition shadow-md flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    <span>{{ $locale === 'ar' ? 'حفظ التعديلات وعرض السعر' : 'Save Changes & Update Offer' }}</span>
                </button>
            </div>
        </div>
    </form>

    <!-- SEARCH & MATCH CATALOG MODAL (Product Identification Tool) -->
    <div x-show="searchModalOpen"
         x-cloak
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div @click.away="searchModalOpen = false" class="w-full max-w-2xl rounded-2xl bg-[#132238] border border-[#1e3557] p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-[#1e3557]">
                <div>
                    <h3 class="font-bold text-white text-base flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span>{{ $locale === 'ar' ? 'البحث بالكتالوج المركزي (GTIN، الماركة، الموديل)' : 'Search Central Catalog' }}</span>
                    </h3>
                    <p class="text-xs text-[#8B9EB7] mt-0.5">
                        {{ $locale === 'ar' ? 'ابحث عن منتج آخر لإضافته إلى متجرك فوراً أو مطابقة تفاصيله.' : 'Find another catalog product to claim or match.' }}
                    </p>
                </div>
                <button type="button" @click="searchModalOpen = false" class="text-[#8B9EB7] hover:text-white text-lg font-bold">&times;</button>
            </div>

            <!-- Search Bar inside Modal -->
            <div class="relative">
                <svg class="w-4 h-4 absolute ltr:left-3 rtl:right-3 top-2.5 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text"
                       :value="searchQuery"
                       @input="onSearchInput($event.target.value)"
                       placeholder="{{ $locale === 'ar' ? 'أدخل الباركود الدولي، الماركة (Samsung)، الموديل...' : 'Enter GTIN, brand, model...' }}"
                       class="w-full ltr:pl-9 rtl:pr-9 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs outline-none focus:border-[#E89725]">
            </div>

            <!-- Modal Results Area -->
            <div class="max-h-80 overflow-y-auto space-y-2.5 pr-1">
                <div x-show="isSearching" x-cloak class="py-8 text-center text-xs text-[#8B9EB7] flex items-center justify-center gap-2">
                    <div class="w-4 h-4 border-2 border-[#E89725] border-t-transparent rounded-full animate-spin"></div>
                    <span>{{ $locale === 'ar' ? 'جاري البحث...' : 'Searching...' }}</span>
                </div>

                <div x-show="!hasSearched && !isSearching" x-cloak class="py-8 text-center text-xs text-[#8B9EB7]">
                    {{ $locale === 'ar' ? 'اكتب حرفين على الأقل للبحث في الكتالوج.' : 'Type at least 2 characters to search.' }}
                </div>

                <div x-show="hasSearched && !isSearching && searchResults.length === 0" x-cloak class="py-8 text-center text-xs text-[#8B9EB7]">
                    {{ $locale === 'ar' ? 'لا توجد نتائج مطابقة لبحثك في الكتالوج.' : 'No matching catalog products found.' }}
                </div>

                <template x-for="prod in searchResults" :key="prod.id">
                    <div class="p-3 rounded-xl bg-[#0a1424] border border-[#1e3557] flex items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-bold text-white" x-text="prod.name"></div>
                            <div class="text-[11px] text-[#8B9EB7] font-mono flex items-center gap-2 mt-0.5">
                                <span class="text-[#E89725]" x-text="prod.brand || ''"></span>
                                <span x-show="prod.model" x-text="'· ' + prod.model"></span>
                                <span x-show="prod.gtin" x-text="'· GTIN: ' + prod.gtin"></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route($lp.'merchant.products.claim') }}">
                                @csrf
                                <input type="hidden" name="product_variant_id" :value="prod.first_variant_id">
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm">
                                    {{ $locale === 'ar' ? 'ربط وبيع الصنف' : 'Claim & Sell' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
