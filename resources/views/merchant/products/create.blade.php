@extends('merchant.layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إضافة منتج أو عرض' : 'Add Product or Offer')

@section('content')
@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $locale = app()->getLocale();
@endphp

<div class="space-y-6 max-w-5xl mx-auto" x-data="{
    activeTab: '{{ !empty($duplicateListing) ? 'create' : ($search ? 'claim' : (old('name_ar') ? 'create' : 'claim')) }}',
    searchQuery: '{{ addslashes($search ?? '') }}',
    searchResults: [],
    isSearching: false,
    hasSearched: {{ !empty($search) ? 'true' : 'false' }},
    claimModalOpen: false,
    selectedVariantId: null,
    selectedProductName: '',
    selectedCategoryName: '',
    claimNotice: '',

    // Colors management
    colors: {{ old('colors') ? json_encode(is_string(old('colors')) ? json_decode(old('colors'), true) : old('colors')) : (!empty($duplicateColors) ? json_encode($duplicateColors) : '[]') }},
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

    // Categories & Dynamic specifications
    selectedCategoryId: '{{ old('primary_category_id', $duplicateSubcategoryId ?? ($defaultCategoryId ?? '')) }}',
    selectedSubcategoryId: '{{ old('primary_category_id', $duplicateSubcategoryId ?? ($defaultCategoryId ?? '')) }}',
    subcategories: {{ json_encode($initialSubcategories ?? []) }},
    selectedCategoryAttrs: {{ json_encode($initialCategoryAttrs ?? []) }},
    savedAttributes: {{ json_encode(old('attributes', $savedAttributes ?? [])) }},
    loadingSubcategories: false,
    loadingAttributes: false,

    onCategorySelected(catId) {
        this.selectedCategoryId = catId;
        this.selectedSubcategoryId = catId;
        if (catId) {
            this.fetchCategoryAttributes(catId);
        } else {
            this.selectedCategoryAttrs = [];
        }
    },

    // Brand Management
    selectedBrandId: '{{ old('brand_id', $duplicateProduct?->brand_id ?? '') }}',

    init() {
        const catId = this.selectedSubcategoryId || this.selectedCategoryId;
        if (catId && (!this.selectedCategoryAttrs || this.selectedCategoryAttrs.length === 0)) {
            this.fetchCategoryAttributes(catId);
        }
    },

    searchTimeout: null,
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
            this.executeSearch(val.trim());
        }, 300);
    },

    async executeSearch(q) {
        try {
            const res = await fetch('{{ url($lp . 'merchant/products/catalog-search') }}?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            this.searchResults = data.products || [];
            this.hasSearched = true;
        } catch (e) {
            console.error('Search error', e);
        } finally {
            this.isSearching = false;
        }
    },

    async quickClaim(variantId) {
        if (!variantId) return;
        this.claimNotice = '';
        try {
            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('product_variant_id', variantId);
            formData.append('price', '100.00');
            formData.append('stock_quantity', '1');
            formData.append('condition', 'new');

            const res = await fetch('{{ route($lp . 'merchant.products.claim') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                window.location.href = '{{ route($lp . 'merchant.products.index') }}';
            } else {
                this.claimNotice = data.message || 'Error claiming product';
            }
        } catch (e) {
            console.error('Quick claim error', e);
            this.claimNotice = 'Failed to connect. Please try again.';
        }
    },

    openClaimModal(variantId, productName, categoryName) {
        this.selectedVariantId = variantId;
        this.selectedProductName = productName;
        this.selectedCategoryName = categoryName;
        this.claimModalOpen = true;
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
            this.colorError = '{{ $locale === 'ar' ? 'يرجى إدخال اسم اللون' : 'Please enter color name' }}';
            return;
        }
        if (!/^#[0-9A-F]{6}$|^#[0-9A-F]{3}$/i.test(hex)) {
            this.colorError = '{{ $locale === 'ar' ? 'كود اللون غير صالح (مثال: #EC4899)' : 'Invalid HEX code (e.g. #EC4899)' }}';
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

    async onCategoryChange(catId) {
        this.selectedCategoryId = catId;
        this.selectedSubcategoryId = '';
        this.selectedCategoryAttrs = [];
        this.subcategories = [];
        if (!catId) return;

        this.loadingSubcategories = true;
        try {
            const res = await fetch('{{ url($lp . 'merchant/products/subcategories') }}/' + catId);
            const data = await res.json();
            this.subcategories = data.subcategories || [];
            if (this.subcategories.length === 0) {
                this.fetchCategoryAttributes(catId);
            }
        } catch (e) {
            console.error('Failed to load subcategories', e);
        } finally {
            this.loadingSubcategories = false;
        }
    },

    async onSubcategoryChange(subcatId) {
        this.selectedSubcategoryId = subcatId;
        if (subcatId) {
            this.fetchCategoryAttributes(subcatId);
        } else if (this.selectedCategoryId) {
            this.fetchCategoryAttributes(this.selectedCategoryId);
        } else {
            this.selectedCategoryAttrs = [];
        }
    },

    async fetchCategoryAttributes(id) {
        if (!id) { this.selectedCategoryAttrs = []; return; }
        this.loadingAttributes = true;
        try {
            const res = await fetch('{{ url($lp . 'merchant/products/category-attributes') }}/' + id);
            const data = await res.json();
            this.selectedCategoryAttrs = data.attributes || [];
        } catch (e) {
            console.error('Failed to load attributes', e);
        } finally {
            this.loadingAttributes = false;
        }
    }
}">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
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
                <span class="text-white font-medium">{{ $locale === 'ar' ? 'إضافة منتج' : 'Add Product' }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white flex items-center gap-2.5">
                {{ $locale === 'ar' ? 'إضافة منتجات للمتجر' : 'Add Products to Store' }}
            </h1>
            <p class="text-xs text-[#8B9EB7] mt-0.5">
                {{ $locale === 'ar' ? 'بيع منتج من الكتالوج العام فوراً أو تقديم صنف جديد بمواصفاته وألوانه.' : 'Claim and sell canonical products instantly, or propose new items with specifications and colors.' }}
            </p>
        </div>

        @if($activeStore)
            <div class="px-3.5 py-1.5 rounded-xl bg-[#132238] border border-[#1e3557] flex items-center gap-2 text-xs">
                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                <span class="text-[#8B9EB7]">{{ $locale === 'ar' ? 'المتجر الحالي:' : 'Active Store:' }}</span>
                <span class="font-bold text-white">{{ $activeStore->name }}</span>
            </div>
        @endif
    </div>

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div x-show="claimNotice" x-cloak class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs flex items-center gap-2">
        <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <span x-text="claimNotice"></span>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs space-y-1">
            <div class="font-bold">{{ $locale === 'ar' ? 'يرجى مراجعة وتصحيح البيانات المدخلة:' : 'Please correct the following errors:' }}</div>
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Clean Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-[#1e3557] pb-px">
        <button type="button"
                @click="activeTab = 'claim'"
                :class="activeTab === 'claim' ? 'border-[#E89725] text-[#E89725] font-bold' : 'border-transparent text-[#8B9EB7] hover:text-white'"
                class="px-5 py-3 border-b-2 text-xs font-semibold transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <span>{{ $locale === 'ar' ? '1. البيع من الكتالوج العام (فوري)' : '1. Claim From Catalog (Instant)' }}</span>
        </button>

        <button type="button"
                @click="activeTab = 'create'"
                :class="activeTab === 'create' ? 'border-[#E89725] text-[#E89725] font-bold' : 'border-transparent text-[#8B9EB7] hover:text-white'"
                class="px-5 py-3 border-b-2 text-xs font-semibold transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            <span>{{ $locale === 'ar' ? '2. تقديم منتج جديد غير متوفر' : '2. Propose New Product' }}</span>
        </button>
    </div>

    <!-- TAB 1: CLAIM FROM CANONICAL CATALOG -->
    <div x-show="activeTab === 'claim'" x-cloak class="space-y-6">
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-5">
            <div>
                <h2 class="text-sm font-bold text-white flex items-center gap-2">
                    <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2v16H3zM7 4h1v16H7zM10 4h2v16h-2zM14 4h3v16h-3zM19 4h2v16h-2z"/>
                    </svg>
                    <span>{{ $locale === 'ar' ? 'البحث بالباركود الدولي (GTIN)، الماركة، أو الموديل' : 'Search by GTIN Barcode, Brand, or Model' }}</span>
                </h2>
                <p class="text-xs text-[#8B9EB7] mt-0.5">
                    {{ $locale === 'ar' ? 'ابحث في كتالوج المنصة الموحد لربط متجرك فوراً بدون إدخال المواصفات يدوياً.' : 'Search canonical products to sell immediately without manual specification entry.' }}
                </p>
            </div>

            <!-- Debounced Live Search Bar -->
            <div class="relative">
                <svg class="w-4 h-4 absolute ltr:left-4 rtl:right-4 top-3.5 text-[#8B9EB7]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text"
                       :value="searchQuery"
                       @input="onSearchInput($event.target.value)"
                       placeholder="{{ $locale === 'ar' ? 'أدخل اسم المنتج، الماركة (Samsung, LG)، الموديل (SM-A556E)، أو الباركود الدولي (GTIN)...' : 'Search product name, brand (Samsung, LG), model (SM-A556E), or GTIN barcode...' }}"
                       class="w-full ltr:pl-11 rtl:pr-11 ltr:pr-24 rtl:pl-24 py-3 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs placeholder-[#5D7290] focus:border-[#E89725] outline-none">
                
                <div class="absolute ltr:right-3 rtl:left-3 top-2.5 flex items-center gap-2">
                    <span x-show="isSearching" x-cloak class="text-xs text-[#E89725] flex items-center gap-1">
                        <svg class="animate-spin h-4 w-4 text-[#E89725]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                    <button type="button"
                            x-show="searchQuery.length > 0"
                            x-cloak
                            @click="searchQuery = ''; searchResults = []; hasSearched = false;"
                            class="text-xs text-[#8B9EB7] hover:text-white px-2 py-1 rounded bg-[#1e3557]/40">
                        {{ $locale === 'ar' ? 'مسح' : 'Clear' }}
                    </button>
                </div>
            </div>

            <!-- State 1: Before Searching (Clean Initial Prompt State) -->
            <div x-show="!hasSearched && !isSearching" x-cloak class="p-8 text-center rounded-2xl bg-[#0a1424] border border-[#1e3557]/60 space-y-3">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-[#E89725]/10 border border-[#E89725]/20 flex items-center justify-center text-[#E89725]">
                    <svg class="w-6 h-6 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        <path d="M11 8v6M8 11h6"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-white mb-1">
                        {{ $locale === 'ar' ? 'ابدأ بكتابة كود الباركود، اسم الماركة، أو رقم الموديل' : 'Enter a search term to find products' }}
                    </h3>
                    <p class="text-[11px] text-[#8B9EB7] max-w-md mx-auto">
                        {{ $locale === 'ar' ? 'اكتب حرفين على الأقل للبحث السريع في كتالوج المنصة وعرض المنتجات المطابقة.' : 'Type at least 2 characters to search the canonical platform catalog.' }}
                    </p>
                </div>
            </div>

            <!-- State 2: While Searching (Loading State) -->
            <div x-show="isSearching" x-cloak class="p-8 text-center rounded-2xl bg-[#0a1424] border border-[#1e3557]/60 space-y-2">
                <div class="w-8 h-8 mx-auto border-2 border-[#E89725] border-t-transparent rounded-full animate-spin"></div>
                <div class="text-xs text-[#8B9EB7]">{{ $locale === 'ar' ? 'جاري البحث في الكتالوج المركزي...' : 'Searching canonical catalog...' }}</div>
            </div>

            <!-- State 3: Search Results Found -->
            <div x-show="hasSearched && !isSearching && searchResults.length > 0" x-cloak class="space-y-3">
                <div class="flex items-center justify-between text-xs text-[#8B9EB7]">
                    <span class="font-bold uppercase tracking-wider">
                        {{ $locale === 'ar' ? 'نتائج البحث المطابقة:' : 'Matching Catalog Results:' }}
                    </span>
                    <span class="text-white font-mono" x-text="searchResults.length + ' {{ $locale === 'ar' ? 'منتج متاح' : 'products found' }}'"></span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <template x-for="prod in searchResults" :key="prod.id">
                        <div class="p-4 rounded-xl bg-[#0a1424] border border-[#1e3557] hover:border-[#E89725]/50 transition flex flex-col justify-between gap-3 group">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-semibold text-[#8B9EB7] bg-[#132238] px-2 py-0.5 rounded border border-[#1e3557]" x-text="prod.breadcrumb_text || prod.category || 'General'"></span>
                                    <span class="text-[10px] font-bold text-[#E89725]" x-text="prod.brand || ''"></span>
                                </div>
                                <h3 class="font-bold text-white text-xs group-hover:text-[#E89725] transition line-clamp-1" x-text="prod.name"></h3>
                                <div class="flex items-center gap-2 text-[11px] text-[#8B9EB7] font-mono">
                                    <span x-show="prod.model" x-text="prod.model"></span>
                                    <span x-show="prod.model && prod.gtin">•</span>
                                    <span x-show="prod.gtin" x-text="'GTIN: ' + prod.gtin"></span>
                                </div>

                                <!-- Color swatches preview if available -->
                                <template x-if="prod.colors && prod.colors.length > 0">
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <template x-for="col in prod.colors" :key="col.hex">
                                            <span class="w-3.5 h-3.5 rounded-full border border-white/20 shadow-sm" :style="{ backgroundColor: col.hex }" :title="col.name"></span>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <div class="pt-3 border-t border-[#1e3557] flex items-center justify-between gap-2">
                                <template x-if="prod.is_claimed">
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-[10px] font-bold flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        {{ $locale === 'ar' ? 'معروض بمتجرك' : 'Already in Store' }}
                                    </span>
                                </template>

                                <template x-if="!prod.is_claimed">
                                    <div class="flex items-center gap-2 w-full justify-end">
                                        <!-- Quick 1-Click Claim -->
                                        <button type="button"
                                                @click="quickClaim(prod.first_variant_id)"
                                                class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#1e3557] hover:bg-[#2a4a75] text-white transition flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-[#E89725]" fill="currentColor" viewBox="0 0 24 24">
                                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                            </svg>
                                            <span>{{ $locale === 'ar' ? 'ربط سريع (Claim)' : 'Quick Claim' }}</span>
                                        </button>

                                        <!-- Configure Offer & Sell -->
                                        <button type="button"
                                                @click="openClaimModal(prod.first_variant_id, prod.name, prod.category)"
                                                class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-sm flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                            </svg>
                                            <span>{{ $locale === 'ar' ? 'تحديد السعر والبيع' : 'Sell' }}</span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- State 4: Clear Empty State (No Matches Found) -->
            <div x-show="hasSearched && !isSearching && searchResults.length === 0" x-cloak class="p-8 text-center rounded-2xl bg-[#0a1424] border border-[#1e3557]/60 space-y-3">
                <div class="w-10 h-10 mx-auto rounded-full bg-rose-500/10 border border-rose-500/20 flex items-center justify-center text-rose-400">
                    <svg class="w-5 h-5 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        <line x1="8" y1="8" x2="14" y2="14"></line>
                    </svg>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-white mb-1">
                        {{ $locale === 'ar' ? 'لم يتم العثور على أي منتج يطابق بحثك' : 'No matching catalog products found' }}
                    </h3>
                    <p class="text-[11px] text-[#8B9EB7]">
                        {{ $locale === 'ar' ? 'يمكنك إنشاء هذا المنتج كصنف جديد بمواصفاته الخاصة وإضافته لمتجرك.' : 'You can create a new proposal for this item with custom specifications and colors.' }}
                    </p>
                </div>
                <button type="button"
                        @click="activeTab = 'create'; $nextTick(() => { const el = document.querySelector('input[name=name_ar]'); if (el) el.value = searchQuery; });"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition inline-flex items-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>{{ $locale === 'ar' ? 'إنشاء هذا الصنف كمنتج جديد ←' : 'Create as New Product Proposal ←' }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- TAB 2: METHOD A - PROPOSE NEW PRODUCT -->
    <div x-show="activeTab === 'create'" x-cloak class="space-y-6">
        @if(!$canProposeNew)
            <div class="p-8 rounded-2xl bg-[#132238] border border-amber-500/30 text-center space-y-4">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400">
                    <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div class="max-w-md mx-auto">
                    <h3 class="text-sm font-bold text-white mb-1">
                        {{ $locale === 'ar' ? 'إضافة منتجات جديدة تتطلب توثيق المتجر' : 'Proposing New Products Requires Verified Store' }}
                    </h3>
                    <p class="text-xs text-[#8B9EB7] leading-relaxed">
                        {{ $locale === 'ar' ? 'يُسمح فقط للمتاجر المعتمدة بتقديم أصناف جديدة بالكتالوج العام لضمان دقة البيانات. يمكنك بيع أي منتج موجود بالكتالوج عبر التبويب الأول.' : 'Only verified stores can propose new catalog products to ensure data quality. You can immediately sell existing items from Tab 1.' }}
                    </p>
                </div>
                <button type="button" @click="activeTab = 'claim'" class="px-5 py-2 rounded-xl bg-[#E89725] text-[#0E1B2E] text-xs font-bold hover:bg-[#d6851e] transition">
                    {{ $locale === 'ar' ? 'الرجوع للبيع من الكتالوج العام' : 'Return to Catalog Search' }}
                </button>
            </div>
        @else
        <form method="POST" action="{{ route($lp.'merchant.products.store_new') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @if(!empty($duplicateListing) && !empty($duplicateProduct))
                <!-- Duplicate Offer Banner -->
                <div class="p-4 rounded-2xl bg-[#E89725]/10 border border-[#E89725]/30 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white shadow-sm">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#E89725]/20 border border-[#E89725]/40 flex items-center justify-center text-[#E89725] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-[#E89725]">
                                    {{ $locale === 'ar' ? 'نسخ وتكرار عرض مسبق:' : 'Duplicating Existing Offer:' }}
                                </span>
                                <span class="font-bold text-white">
                                    {{ $duplicateProduct->name_ar }} @if($duplicateProduct->model) ({{ $duplicateProduct->brand?->name }} {{ $duplicateProduct->model }}) @endif
                                </span>
                            </div>
                            <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                                {{ $locale === 'ar' ? 'تم تعبئة جميع المواصفات والأسعار والألوان تلقائياً. يمكنك تعديل أي حقل تريده ثم الضغط على حفظ العرض.' : 'All specifications, colors, and prices have been pre-filled. Adjust any fields needed and save.' }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route($lp.'merchant.products.create') }}" class="text-[#8B9EB7] hover:text-white text-xs underline shrink-0 px-2 py-1 rounded bg-[#132238] border border-[#1e3557]">
                        {{ $locale === 'ar' ? 'إلغاء والبدء من جديد' : 'Clear & Start Fresh' }}
                    </a>
                </div>
            @endif

            <!-- Hidden colors JSON input -->
            <input type="hidden" name="colors" :value="JSON.stringify(colors)">

            <!-- Auto-assigned Brand Hidden Input -->
            <input type="hidden" name="brand_id" :value="selectedBrandId">

            <!-- 1. Product Canonical Details -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <div class="border-b border-[#1e3557] pb-3">
                    <h2 class="text-sm font-bold text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>{{ $locale === 'ar' ? '1. بيانات ومواصفات المنتج الأساسية' : '1. Core Product Details' }}</span>
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <!-- Product Category Selector -->
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5 flex items-center justify-between">
                            <span>{{ $locale === 'ar' ? 'تصنيف وقسم المنتج في السوق *' : 'Product Category Classification *' }}</span>
                            <span class="text-[10px] text-[#FEA619] bg-[#FEA619]/10 px-2 py-0.5 rounded border border-[#FEA619]/20 font-bold">
                                {{ $locale === 'ar' ? 'محدد حسب نوع المتجر' : 'Filtered by Store Type' }}
                            </span>
                        </label>
                        <select name="primary_category_id"
                                required
                                @change="onCategorySelected($event.target.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs focus:border-[#E89725] focus:outline-none">
                            <option value="">{{ $locale === 'ar' ? '-- اختر القسم المناسب للمنتج --' : '-- Select Product Category --' }}</option>
                            @if(isset($selectorCategories))
                                @foreach($selectorCategories as $catItem)
                                    <option value="{{ $catItem['id'] }}"
                                            {{ (string)old('primary_category_id', $duplicateSubcategoryId ?? ($defaultCategoryId ?? '')) === (string)$catItem['id'] ? 'selected' : '' }}
                                            {{ !$catItem['is_assignable'] ? 'disabled class=text-slate-500 font-bold bg-[#070e1a]' : 'class=text-white' }}>
                                        {!! str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $catItem['depth'] ?? 0) !!}
                                        @if(($catItem['depth'] ?? 0) > 0) ↳ @endif
                                        {{ $locale === 'ar' ? $catItem['name_ar'] : ($catItem['name_en'] ?: $catItem['name_ar']) }}
                                        @if(!$catItem['is_assignable'])
                                            ({{ $locale === 'ar' ? 'قسم رئيسي للتنظيم' : 'Parent Category' }})
                                        @endif
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('primary_category_id')
                            <p class="text-rose-400 text-[11px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'اسم المنتج بالعربية *' : 'Product Name (Arabic) *' }}</label>
                        <input type="text" name="name_ar" value="{{ old('name_ar', $duplicateProduct?->name_ar) }}" required
                               placeholder="مثال: شاشة سامسونج 55 بوصة سمارت 4K"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'اسم المنتج بالإنجليزية' : 'Product Name (English)' }}</label>
                        <input type="text" name="name_en" value="{{ old('name_en', $duplicateProduct?->name_en) }}"
                               placeholder="e.g. Samsung 55 Inch Smart 4K UHD TV"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'الموديل / رقم الطراز (Model)' : 'Model Number' }}</label>
                        <input type="text" name="model" value="{{ old('model', $duplicateProduct?->model) }}"
                               placeholder="e.g. SM-A556E"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'الباركود الدولي (GTIN / Barcode)' : 'Barcode (GTIN)' }}</label>
                        <input type="text" name="gtin" value="{{ old('gtin') }}" dir="ltr"
                               placeholder="8806095384123"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono focus:outline-none focus:border-[#E89725]">
                        @if(!empty($duplicateVariant?->gtin))
                            <span class="text-[10px] text-[#8B9EB7] block mt-1">
                                {{ $locale === 'ar' ? 'الباركود السابق: ' . $duplicateVariant->gtin . ' (أدخل باركود جديد لهذا الصنف أو اتركه فارغاً)' : 'Original Barcode: ' . $duplicateVariant->gtin . ' (Enter new barcode or leave blank)' }}
                            </span>
                        @endif
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'وصف المنتج التفصيلي' : 'Detailed Description' }}</label>
                        <textarea name="description_ar" rows="3" class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">{{ old('description_ar', $duplicateProduct?->description_ar) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Functional Product Colors Management -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <div class="border-b border-[#1e3557] pb-3 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-white flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="10"></circle>
                                <circle cx="12" cy="7" r="1.5" fill="currentColor"></circle>
                                <circle cx="16" cy="10" r="1.5" fill="currentColor"></circle>
                                <circle cx="8" cy="10" r="1.5" fill="currentColor"></circle>
                                <circle cx="10" cy="15" r="1.5" fill="currentColor"></circle>
                            </svg>
                            <span>{{ $locale === 'ar' ? '2. ألوان المنتج وعينات الـ HEX' : '2. Product Colors & Swatches' }}</span>
                        </h2>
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
            </div>

            <!-- 3. Dynamic Category Specifications -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <div class="border-b border-[#1e3557] pb-3">
                    <h2 class="text-sm font-bold text-white flex items-center gap-2">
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
                        <span>{{ $locale === 'ar' ? '3. الخصائص الفنية للقسم (Dynamic Category Specifications)' : '3. Dynamic Category Specifications' }}</span>
                    </h2>
                    <p class="text-[11px] text-[#8B9EB7] mt-0.5">
                        {{ $locale === 'ar' ? 'حقول مواصفات محددة مركزياً للقسم لتغذية فلاتر البحث في السوق تلقائياً.' : 'Standardized category attributes powering marketplace filters.' }}
                    </p>
                </div>

                <!-- Placeholder when no category is selected -->
                <div x-show="!selectedCategoryId" class="p-6 text-center rounded-xl bg-[#0a1424] border border-[#1e3557]/60 text-xs text-[#8B9EB7]">
                    {{ $locale === 'ar' ? 'يرجى اختيار القسم الأساسي أعلاه لتحميل المواصفات الفنية المعتمدة لهذا التصنيف.' : 'Please select a category above to load its technical specification fields.' }}
                </div>

                <!-- Attributes Render Grid (Grouped by Mandatory & Optional) -->
                <div x-show="selectedCategoryId && selectedCategoryAttrs.length > 0" x-cloak class="space-y-6 pt-1">
                    
                    <!-- 1. Mandatory Specifications -->
                    <div x-show="selectedCategoryAttrs.filter(a => a.is_required).length > 0" class="space-y-3">
                        <div class="flex items-center gap-2 pb-2 border-b border-[#1e3557]/60">
                            <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                            <h3 class="text-xs font-bold text-white">
                                {{ $locale === 'ar' ? 'المواصفات الفنية الإلزامية *' : 'Mandatory Technical Specifications *' }}
                            </h3>
                            <span class="text-[10px] text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded border border-rose-500/20 font-bold">
                                {{ $locale === 'ar' ? 'مطلوبة للمراجعة والاعتماد' : 'Required for Review' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <template x-for="attr in selectedCategoryAttrs.filter(a => a.is_required)" :key="'req_' + attr.id">
                                <div class="text-xs">
                                    <label class="block font-semibold text-[#8B9EB7] mb-1.5 flex items-center justify-between">
                                        <div class="flex items-center gap-1 flex-wrap">
                                            <span x-text="attr.name"></span>
                                            <span x-show="attr.unit" class="text-[#E89725] font-mono" x-text="'(' + attr.unit + ')'"></span>
                                            <span class="text-rose-400 font-bold">*</span>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <span x-show="attr.spec_group" class="text-[9px] text-sky-300 bg-sky-500/10 px-1.5 py-0.5 rounded border border-sky-500/20" x-text="attr.spec_group"></span>
                                            <span x-show="attr.is_inherited" class="text-[9px] text-amber-400/90 bg-amber-400/10 px-1.5 py-0.5 rounded border border-amber-400/20">
                                                {{ $locale === 'ar' ? 'موروث' : 'Inherited' }}
                                            </span>
                                        </div>
                                    </label>
                                    
                                    <!-- Select Type -->
                                    <template x-if="attr.type === 'select'">
                                        <select :name="'attributes[' + attr.id + ']'" :required="attr.is_required"
                                                class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                            <option value="">{{ $locale === 'ar' ? '-- اختر خياراً --' : '-- Select --' }}</option>
                                            <template x-for="opt in attr.options" :key="opt.value || opt">
                                                <option :value="opt.value || opt"
                                                        x-text="{{ $locale === 'ar' ? '(opt.label_ar || opt.label_en || opt.value || opt)' : '(opt.label_en || opt.label_ar || opt.value || opt)' }}"
                                                        :selected="savedAttributes[attr.id] == (opt.value || opt)"></option>
                                            </template>
                                        </select>
                                    </template>

                                    <!-- Multi-Select Checkboxes -->
                                    <template x-if="attr.type === 'multi_select'">
                                        <div class="space-y-1.5 p-2 rounded-xl bg-[#0a1424] border border-[#1e3557] max-h-36 overflow-y-auto">
                                            <template x-for="opt in attr.options" :key="opt.value || opt">
                                                <label class="flex items-center gap-2 text-white cursor-pointer hover:text-[#E89725]">
                                                    <input type="checkbox" :name="'attributes[' + attr.id + '][]'" :value="opt.value || opt"
                                                           :checked="Array.isArray(savedAttributes[attr.id]) && savedAttributes[attr.id].includes(opt.value || opt)"
                                                           class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                                                    <span x-text="opt.label_ar || opt.value || opt"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- Measurement with Unit Pill -->
                                    <template x-if="attr.type === 'measurement'">
                                        <div class="relative flex items-center">
                                            <input type="number" step="any" :name="'attributes[' + attr.id + ']'" :required="attr.is_required"
                                                   :value="savedAttributes[attr.id] || ''"
                                                   class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725] ltr:pr-14 rtl:pl-14">
                                            <span class="absolute ltr:right-2.5 rtl:left-2.5 text-[11px] font-bold text-[#E89725] px-1.5 py-0.5 rounded bg-[#132238] border border-[#1e3557]" x-text="attr.unit || ''"></span>
                                        </div>
                                    </template>

                                    <!-- Number Type -->
                                    <template x-if="attr.type === 'number'">
                                        <input type="number" step="any" :name="'attributes[' + attr.id + ']'" :required="attr.is_required"
                                               :value="savedAttributes[attr.id] || ''"
                                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                    </template>

                                    <!-- Text Type -->
                                    <template x-if="attr.type === 'text'">
                                        <input type="text" :name="'attributes[' + attr.id + ']'" :required="attr.is_required"
                                               :value="savedAttributes[attr.id] || ''"
                                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                    </template>

                                    <!-- Boolean Type -->
                                    <template x-if="attr.type === 'boolean'">
                                        <select :name="'attributes[' + attr.id + ']'"
                                                class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                            <option value="">{{ $locale === 'ar' ? '-- اختر --' : '-- Select --' }}</option>
                                            <option value="1" :selected="savedAttributes[attr.id] == 1">{{ $locale === 'ar' ? 'نعم (Yes)' : 'Yes' }}</option>
                                            <option value="0" :selected="savedAttributes[attr.id] === 0 || savedAttributes[attr.id] === '0'">{{ $locale === 'ar' ? 'لا (No)' : 'No' }}</option>
                                        </select>
                                    </template>

                                    <!-- Range Type -->
                                    <template x-if="attr.type === 'range'">
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="number" step="any" :name="'attributes[' + attr.id + '][min]'" placeholder="{{ $locale === 'ar' ? 'الحد الأدنى' : 'Min' }}"
                                                   :value="savedAttributes[attr.id] ? savedAttributes[attr.id].min : ''"
                                                   class="w-full px-2.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs focus:border-[#E89725] outline-none">
                                            <input type="number" step="any" :name="'attributes[' + attr.id + '][max]'" placeholder="{{ $locale === 'ar' ? 'الحد الأقصى' : 'Max' }}"
                                                   :value="savedAttributes[attr.id] ? savedAttributes[attr.id].max : ''"
                                                   class="w-full px-2.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs focus:border-[#E89725] outline-none">
                                        </div>
                                    </template>

                                    <!-- Date Type -->
                                    <template x-if="attr.type === 'date'">
                                        <input type="date" :name="'attributes[' + attr.id + ']'" :required="attr.is_required"
                                               :value="savedAttributes[attr.id] || ''"
                                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- 2. Optional Specifications -->
                    <div x-show="selectedCategoryAttrs.filter(a => !a.is_required).length > 0" class="space-y-3">
                        <div class="flex items-center gap-2 pb-2 border-b border-[#1e3557]/60">
                            <span class="w-2 h-2 rounded-full bg-[#E89725]"></span>
                            <h3 class="text-xs font-bold text-white">
                                {{ $locale === 'ar' ? 'المواصفات الفنية الإضافية (تساعد في فلاتر البحث والفرز)' : 'Optional Technical Specifications (Enhances Discovery & Filters)' }}
                            </h3>
                            <span class="text-[10px] text-[#8B9EB7] bg-[#1e3557]/40 px-2 py-0.5 rounded border border-[#1e3557]">
                                {{ $locale === 'ar' ? 'اختيارية' : 'Optional' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <template x-for="attr in selectedCategoryAttrs.filter(a => !a.is_required)" :key="'opt_' + attr.id">
                                <div class="text-xs">
                                    <label class="block font-semibold text-[#8B9EB7] mb-1.5 flex items-center justify-between">
                                        <div class="flex items-center gap-1 flex-wrap">
                                            <span x-text="attr.name"></span>
                                            <span x-show="attr.unit" class="text-[#E89725] font-mono" x-text="'(' + attr.unit + ')'"></span>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <span x-show="attr.requirement_level === 'recommended'" class="text-[9px] text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded border border-emerald-500/20 font-bold">
                                                {{ $locale === 'ar' ? 'موصى به' : 'Recommended' }}
                                            </span>
                                            <span x-show="attr.spec_group" class="text-[9px] text-sky-300 bg-sky-500/10 px-1.5 py-0.5 rounded border border-sky-500/20" x-text="attr.spec_group"></span>
                                            <span x-show="attr.is_inherited" class="text-[9px] text-amber-400/90 bg-amber-400/10 px-1.5 py-0.5 rounded border border-amber-400/20">
                                                {{ $locale === 'ar' ? 'موروث' : 'Inherited' }}
                                            </span>
                                        </div>
                                    </label>
                                    
                                    <!-- Select Type -->
                                    <template x-if="attr.type === 'select'">
                                        <select :name="'attributes[' + attr.id + ']'"
                                                class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                            <option value="">{{ $locale === 'ar' ? '-- اختر خياراً --' : '-- Select --' }}</option>
                                            <template x-for="opt in attr.options" :key="opt.value || opt">
                                                <option :value="opt.value || opt"
                                                        x-text="{{ $locale === 'ar' ? '(opt.label_ar || opt.label_en || opt.value || opt)' : '(opt.label_en || opt.label_ar || opt.value || opt)' }}"
                                                        :selected="savedAttributes[attr.id] == (opt.value || opt)"></option>
                                            </template>
                                        </select>
                                    </template>

                                    <!-- Multi-Select Checkboxes -->
                                    <template x-if="attr.type === 'multi_select'">
                                        <div class="space-y-1.5 p-2 rounded-xl bg-[#0a1424] border border-[#1e3557] max-h-36 overflow-y-auto">
                                            <template x-for="opt in attr.options" :key="opt.value || opt">
                                                <label class="flex items-center gap-2 text-white cursor-pointer hover:text-[#E89725]">
                                                    <input type="checkbox" :name="'attributes[' + attr.id + '][]'" :value="opt.value || opt"
                                                           :checked="Array.isArray(savedAttributes[attr.id]) && savedAttributes[attr.id].includes(opt.value || opt)"
                                                           class="rounded text-[#E89725] focus:ring-[#E89725] bg-[#132238] border-[#1e3557]">
                                                    <span x-text="opt.label_ar || opt.value || opt"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- Measurement with Unit Pill -->
                                    <template x-if="attr.type === 'measurement'">
                                        <div class="relative flex items-center">
                                            <input type="number" step="any" :name="'attributes[' + attr.id + ']'"
                                                   :value="savedAttributes[attr.id] || ''"
                                                   class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725] ltr:pr-14 rtl:pl-14">
                                            <span class="absolute ltr:right-2.5 rtl:left-2.5 text-[11px] font-bold text-[#E89725] px-1.5 py-0.5 rounded bg-[#132238] border border-[#1e3557]" x-text="attr.unit || ''"></span>
                                        </div>
                                    </template>

                                    <!-- Number Type -->
                                    <template x-if="attr.type === 'number'">
                                        <input type="number" step="any" :name="'attributes[' + attr.id + ']'"
                                               :value="savedAttributes[attr.id] || ''"
                                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                    </template>

                                    <!-- Text Type -->
                                    <template x-if="attr.type === 'text'">
                                        <input type="text" :name="'attributes[' + attr.id + ']'"
                                               :value="savedAttributes[attr.id] || ''"
                                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                    </template>

                                    <!-- Boolean Type -->
                                    <template x-if="attr.type === 'boolean'">
                                        <select :name="'attributes[' + attr.id + ']'"
                                                class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                            <option value="">{{ $locale === 'ar' ? '-- اختر --' : '-- Select --' }}</option>
                                            <option value="1" :selected="savedAttributes[attr.id] == 1">{{ $locale === 'ar' ? 'نعم (Yes)' : 'Yes' }}</option>
                                            <option value="0" :selected="savedAttributes[attr.id] === 0 || savedAttributes[attr.id] === '0'">{{ $locale === 'ar' ? 'لا (No)' : 'No' }}</option>
                                        </select>
                                    </template>

                                    <!-- Range Type -->
                                    <template x-if="attr.type === 'range'">
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="number" step="any" :name="'attributes[' + attr.id + '][min]'" placeholder="{{ $locale === 'ar' ? 'الحد الأدنى' : 'Min' }}"
                                                   :value="savedAttributes[attr.id] ? savedAttributes[attr.id].min : ''"
                                                   class="w-full px-2.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs focus:border-[#E89725] outline-none">
                                            <input type="number" step="any" :name="'attributes[' + attr.id + '][max]'" placeholder="{{ $locale === 'ar' ? 'الحد الأقصى' : 'Max' }}"
                                                   :value="savedAttributes[attr.id] ? savedAttributes[attr.id].max : ''"
                                                   class="w-full px-2.5 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-xs focus:border-[#E89725] outline-none">
                                        </div>
                                    </template>

                                    <!-- Date Type -->
                                    <template x-if="attr.type === 'date'">
                                        <input type="date" :name="'attributes[' + attr.id + ']'"
                                               :value="savedAttributes[attr.id] || ''"
                                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white outline-none focus:border-[#E89725]">
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                </div>

                <div x-show="selectedCategoryId && selectedCategoryAttrs.length === 0 && !loadingAttributes" x-cloak class="p-5 text-center rounded-xl bg-[#0a1424] border border-[#1e3557]/60 text-xs text-[#8B9EB7]">
                    {{ $locale === 'ar' ? 'لا توجد مواصفات فنية إضافية محددة لهذا القسم حالياً.' : 'No specific technical attributes defined for this category yet.' }}
                </div>
            </div>

            <!-- 4. Commercial Offer & Branch Stock -->
            <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4">
                <div class="border-b border-[#1e3557] pb-3">
                    <h2 class="text-sm font-bold text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#E89725]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>{{ $locale === 'ar' ? '4. عرض السعر والمخزون الخاص بمتجرك' : '4. Store Offer & Branch Stock' }}</span>
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'سعر البيع (جنيه) *' : 'Selling Price (EGP) *' }}</label>
                        <input type="number" step="0.5" min="0.01" name="price" value="{{ old('price', !empty($duplicateListing?->price) ? number_format($duplicateListing->price, 2, '.', '') : '') }}" required
                               oninput="window.syncMerchantProfit && window.syncMerchantProfit(this.closest('form'), 'price')"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-sm font-bold text-[#E89725] focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'سعر التكلفة (خاص بك - جنيه)' : 'Cost Price (Private - EGP)' }}</label>
                        <input type="number" step="0.5" min="0" name="cost_price" value="{{ old('cost_price', !empty($duplicateListing?->cost_price) ? number_format($duplicateListing->cost_price, 2, '.', '') : '') }}"
                               oninput="window.syncMerchantProfit && window.syncMerchantProfit(this.closest('form'), 'cost')"
                               placeholder="{{ $locale === 'ar' ? 'اختياري لحساب الربح' : 'Optional for profit calc' }}"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white text-sm font-semibold focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'الربح المتوقع للوحدة (جنيه)' : 'Estimated Unit Profit (EGP)' }}</label>
                        @php
                            $initProfit = (!empty($duplicateListing?->price) && $duplicateListing?->cost_price !== null)
                                ? number_format((float) $duplicateListing->price - (float) $duplicateListing->cost_price, 2, '.', '')
                                : '';
                        @endphp
                        <input type="number" step="0.5" data-profit-input value="{{ $initProfit }}"
                               oninput="window.syncMerchantProfit && window.syncMerchantProfit(this.closest('form'), 'profit')"
                               placeholder="{{ $locale === 'ar' ? 'يُحسب تلقائياً' : 'Auto-calculated' }}"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-emerald-500/30 text-emerald-400 text-sm font-bold focus:outline-none focus:border-emerald-400">
                    </div>

                    <div>
                        <div x-show="colors.length > 0">
                            <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'إجمالي المخزون (محسوب من الألوان)' : 'Total Stock (from colors)' }}</label>
                            <div class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-[#E89725] font-bold text-sm flex items-center justify-between">
                                <span x-text="colors.reduce((sum, c) => sum + (parseInt(c.stock) || 0), 0) + ' {{ $locale === 'ar' ? 'قطعة' : 'units' }}'"></span>
                                <span class="text-[10px] text-[#8B9EB7] font-normal">{{ $locale === 'ar' ? 'موزع حسب الألوان' : 'Color breakdown' }}</span>
                            </div>
                            <input type="hidden" name="stock_quantity" :value="colors.reduce((sum, c) => sum + (parseInt(c.stock) || 0), 0)">
                        </div>
                        <div x-show="colors.length === 0">
                            <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'الكمية المتوفرة بالمخزن *' : 'Stock Quantity *' }}</label>
                            <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $duplicateListing?->stock_quantity ?? 1) }}"
                                   class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-bold focus:outline-none focus:border-[#E89725]">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'حالة السلعة *' : 'Condition *' }}</label>
                        @php $cond = old('condition', $duplicateListing?->condition->value ?? $duplicateListing?->condition ?? 'new'); @endphp
                        <select name="condition" required class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                            <option value="new" {{ $cond === 'new' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'جديد بالكرتونة والضمان (New)' : 'Brand New' }}</option>
                            <option value="open_box" {{ $cond === 'open_box' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مفتوح للتجربة (Open Box)' : 'Open Box' }}</option>
                            <option value="used" {{ $cond === 'used' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مستعمل بحالة جيدة (Used)' : 'Used' }}</option>
                            <option value="refurbished" {{ $cond === 'refurbished' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'مجدد مضمون (Refurbished)' : 'Refurbished' }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'كود الصنف الداخلي للمحل (SKU)' : 'Seller SKU' }}</label>
                        <input type="text" name="seller_sku" value="{{ old('seller_sku', $duplicateListing?->seller_sku ? $duplicateListing->seller_sku . '-COPY' : '') }}" placeholder="SHOP-AZ-01"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'الضمان المقدم' : 'Warranty' }}</label>
                        @php $wType = old('warranty_type', $duplicateListing?->warranty?->warranty_type ?? 'none'); @endphp
                        <select name="warranty_type" class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                            <option value="none" {{ $wType === 'none' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'بدون ضمان' : 'No Warranty' }}</option>
                            <option value="seller" {{ $wType === 'seller' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'ضمان المحل' : 'Store Warranty' }}</option>
                            <option value="manufacturer" {{ $wType === 'manufacturer' ? 'selected' : '' }}>{{ $locale === 'ar' ? 'ضمان الوكيل المعتمد' : 'Manufacturer Warranty' }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'مدة الضمان (بالأشهر)' : 'Warranty Duration (Months)' }}</label>
                        <input type="number" min="1" max="120" name="warranty_months" value="{{ old('warranty_months', $duplicateListing?->warranty?->warranty_months) }}" placeholder="12"
                               class="w-full px-3 py-2.5 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-[#8B9EB7] mb-1.5">{{ $locale === 'ar' ? 'صور المنتج (الحد الأقصى 5 صور)' : 'Product Images' }}</label>
                        <input type="file" name="images[]" multiple accept="image/*"
                               class="w-full text-xs text-[#8B9EB7] file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#182a45] file:text-white hover:file:bg-[#1e3557]">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route($lp.'merchant.products.index') }}" class="px-5 py-2.5 rounded-xl font-semibold text-xs text-[#8B9EB7] hover:text-white transition">
                    {{ $locale === 'ar' ? 'إلغاء والعودة' : 'Cancel' }}
                </a>
                <button type="submit" class="px-7 py-2.5 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-md flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    <span>{{ $locale === 'ar' ? 'حفظ وإرسال للاعتماد' : 'Save & Submit Proposal' }}</span>
                </button>
            </div>
        </form>
        @endif
    </div>

    <!-- QUICK CLAIM & SELL MODAL -->
    <div x-show="claimModalOpen"
         x-cloak
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
        <div @click.away="claimModalOpen = false" class="w-full max-w-lg rounded-2xl bg-[#132238] border border-[#1e3557] p-6 space-y-4 shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-[#1e3557]">
                <div>
                    <h3 class="font-bold text-white text-base">{{ $locale === 'ar' ? 'تحديد عرض السعر والبيع' : 'Add Store Offer' }}</h3>
                    <p class="text-xs text-[#E89725] font-semibold mt-0.5" x-text="selectedProductName"></p>
                </div>
                <button type="button" @click="claimModalOpen = false" class="text-[#8B9EB7] hover:text-white text-lg font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route($lp.'merchant.products.claim') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="product_variant_id" :value="selectedVariantId">

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block text-[#8B9EB7] font-semibold mb-1">{{ $locale === 'ar' ? 'سعر البيع (جنيه) *' : 'Selling Price (EGP) *' }}</label>
                        <input type="number" step="0.5" min="0.01" name="price" required
                               oninput="window.syncMerchantProfit && window.syncMerchantProfit(this.closest('form'), 'price')"
                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-bold text-[#E89725] focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block text-[#8B9EB7] font-semibold mb-1">{{ $locale === 'ar' ? 'سعر التكلفة (خاص - جنيه)' : 'Cost Price (Private - EGP)' }}</label>
                        <input type="number" step="0.5" min="0" name="cost_price"
                               oninput="window.syncMerchantProfit && window.syncMerchantProfit(this.closest('form'), 'cost')"
                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-semibold focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block text-[#8B9EB7] font-semibold mb-1">{{ $locale === 'ar' ? 'الربح المتوقع (جنيه)' : 'Estimated Profit (EGP)' }}</label>
                        <input type="number" step="0.5" data-profit-input
                               oninput="window.syncMerchantProfit && window.syncMerchantProfit(this.closest('form'), 'profit')"
                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-emerald-500/30 text-emerald-400 font-bold focus:outline-none focus:border-emerald-400">
                    </div>
                    <script>
                        window.syncMerchantProfit = window.syncMerchantProfit || function (form, source) {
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
                        <label class="block text-[#8B9EB7] font-semibold mb-1">{{ $locale === 'ar' ? 'الكمية المتوفرة لديك *' : 'Stock Quantity *' }}</label>
                        <input type="number" min="0" name="stock_quantity" value="1" required
                               class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                    </div>

                    <div>
                        <label class="block text-[#8B9EB7] font-semibold mb-1">{{ $locale === 'ar' ? 'حالة السلعة *' : 'Condition *' }}</label>
                        <select name="condition" required class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white focus:outline-none focus:border-[#E89725]">
                            <option value="new">{{ $locale === 'ar' ? 'جديد بالكرتونة والضمان' : 'New' }}</option>
                            <option value="open_box">{{ $locale === 'ar' ? 'مفتوح كسر زيرو' : 'Open Box' }}</option>
                            <option value="used">{{ $locale === 'ar' ? 'مستعمل بحالة ممتازة' : 'Used' }}</option>
                            <option value="refurbished">{{ $locale === 'ar' ? 'مجدد مضمون' : 'Refurbished' }}</option>
                        </select>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-[#8B9EB7] font-semibold mb-1">{{ $locale === 'ar' ? 'كود الصنف الخاص بك (SKU)' : 'Seller SKU' }}</label>
                        <input type="text" name="seller_sku" placeholder="SHOP-AZ-01" class="w-full px-3 py-2 rounded-xl bg-[#0a1424] border border-[#1e3557] text-white font-mono focus:outline-none focus:border-[#E89725]">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-[#1e3557]">
                    <button type="button" @click="claimModalOpen = false" class="px-4 py-2 rounded-xl text-xs text-[#8B9EB7] hover:text-white transition">
                        {{ $locale === 'ar' ? 'إلغاء' : 'Cancel' }}
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl font-bold text-xs bg-[#E89725] hover:bg-[#d48518] text-[#0E1B2E] transition shadow-md">
                        {{ $locale === 'ar' ? 'تأكيد وإضافة العرض' : 'Confirm & Add Offer' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
