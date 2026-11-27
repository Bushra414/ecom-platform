@props([
    'category' => null,
    'subcategory' => null,
    'facets' => [],
    'activeFilters' => [],
    'formAction' => null,
    'clearUrl' => null,
    'hideBrands' => false,
])

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $resolvedAction = $formAction ?? ($category && $subcategory ? route($lp.'categories.subcategory', ['category' => $category['slug'], 'subcategory' => $subcategory['slug']]) : url()->current());
    $resolvedClearUrl = $clearUrl ?? $resolvedAction;
    $selectedBrands = (array) ($activeFilters['brands'] ?? []);
    $selectedCategory = $activeFilters['category'] ?? '';
    $minPrice = $activeFilters['min_price'] ?? '';
    $maxPrice = $activeFilters['max_price'] ?? '';
    $minRating = $activeFilters['min_rating'] ?? '';
    $inStock = !empty($activeFilters['in_stock']);
    $express = !empty($activeFilters['express_delivery']);
    $condition = $activeFilters['condition'] ?? '';
    $warranty = $activeFilters['warranty'] ?? '';
@endphp

<aside class="w-full bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-space-md shadow-sm">
    <div class="flex items-center justify-between pb-space-sm border-b border-surface-container mb-space-md">
        <h3 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-1.5">
            <span class="material-symbols-outlined text-primary text-xl">tune</span>
            <span>{{ __('Shopping Filters') }}</span>
        </h3>
        <a href="{{ $resolvedClearUrl }}"
           class="font-body-sm text-body-sm text-error hover:underline font-semibold">
            {{ __('Clear All') }}
        </a>
    </div>

    <form method="GET" action="{{ $resolvedAction }}" id="shopping-filters-form" data-loader-id="products-catalog-loader" class="space-y-space-lg">
        <!-- Preserve Search Query & Sort -->
        @if (!empty($activeFilters['q']))
            <input type="hidden" name="q" value="{{ $activeFilters['q'] }}">
        @endif
        @if (!empty(request('sort')))
            <input type="hidden" name="sort" value="{{ request('sort') }}">
        @endif
        @if (!empty(request('view')))
            <input type="hidden" name="view" value="{{ request('view') }}">
        @endif

        <!-- 1. Categories Hierarchy (Subcategory Mode) or Dynamic Category Selector (Search/Brand Mode) -->
        @if ($category && $subcategory)
            <div>
                <h4 class="font-headline-sm text-headline-sm text-primary mb-space-xs">{{ __('Department') }}</h4>
                <div class="text-body-sm text-on-surface-variant space-y-1">
                    <a href="{{ route($lp.'categories.show', ['category' => $category['slug']]) }}" class="flex items-center gap-1 font-semibold text-primary hover:underline">
                        <span class="material-symbols-outlined text-xs rtl-flip">arrow_back</span>
                        <span>{{ app()->getLocale() === 'ar' ? $category['name_ar'] : $category['name'] }}</span>
                    </a>
                    <div class="pl-space-md rtl:pl-0 rtl:pr-space-md font-bold text-on-surface flex items-center gap-1 text-secondary">
                        <span class="material-symbols-outlined text-xs">arrow_right</span>
                        <span>{{ app()->getLocale() === 'ar' ? $subcategory['name_ar'] : $subcategory['name'] }}</span>
                    </div>
                </div>
            </div>
        @elseif (!empty($facets['categories']))
            <div>
                <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm">{{ __('Category') }}</h4>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="category" value=""
                                {{ empty($selectedCategory) ? 'checked' : '' }}
                                onchange="this.form.submit()"
                                class="text-secondary focus:ring-secondary">
                            <span class="font-medium">{{ __('All Categories') }}</span>
                        </div>
                    </label>
                    @foreach ($facets['categories'] as $catItem)
                        <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="category" value="{{ $catItem['slug'] }}"
                                    {{ $selectedCategory === $catItem['slug'] ? 'checked' : '' }}
                                    onchange="this.form.submit()"
                                    class="text-secondary focus:ring-secondary">
                                <span class="font-medium">{{ app()->getLocale() === 'ar' ? $catItem['name_ar'] : $catItem['name_en'] }}</span>
                            </div>
                            <span class="text-xs text-outline font-normal">({{ $catItem['count'] }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 1.1 Subcategories Facet -->
        @if (!empty($facets['subcategories']))
            <div class="pt-space-md border-t border-surface-container">
                <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm flex items-center justify-between">
                    <span>{{ __('Subcategories') }}</span>
                </h4>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    @php
                        $selectedSubcategories = (array) ($activeFilters['subcategories'] ?? []);
                    @endphp
                    @foreach ($facets['subcategories'] as $subItem)
                        <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="subcategories[]" value="{{ $subItem['slug'] }}"
                                    {{ in_array($subItem['slug'], $selectedSubcategories, true) ? 'checked' : '' }}
                                    onchange="this.form.submit()"
                                    class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                                <span class="font-medium">{{ app()->getLocale() === 'ar' ? $subItem['name_ar'] : $subItem['name_en'] }}</span>
                            </div>
                            <span class="text-xs text-outline font-normal">({{ $subItem['count'] }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 2. Price Range (EGP) -->
        <div class="pt-space-md border-t border-surface-container">
            <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm flex items-center justify-between">
                <span>{{ __('Price Range (EGP)') }}</span>
            </h4>
            <div class="grid grid-cols-2 gap-space-xs items-center mb-space-sm">
                <div>
                    <label for="filter-min-price" class="text-[11px] text-on-surface-variant block">{{ __('Min') }}</label>
                    <input type="number" id="filter-min-price" name="min_price" value="{{ $minPrice }}" placeholder="0"
                        class="w-full px-2 py-1.5 text-xs bg-surface-container-low border border-outline-variant rounded focus:outline-none focus:border-primary">
                </div>
                <div>
                    <label for="filter-max-price" class="text-[11px] text-on-surface-variant block">{{ __('Max') }}</label>
                    <input type="number" id="filter-max-price" name="max_price" value="{{ $maxPrice }}" placeholder="{{ $facets['max_price'] ?? '100000' }}"
                        class="w-full px-2 py-1.5 text-xs bg-surface-container-low border border-outline-variant rounded focus:outline-none focus:border-primary">
                </div>
            </div>
            <button type="submit" class="w-full py-1.5 px-space-sm bg-primary-container hover:bg-primary text-on-primary font-label-button text-label-button rounded transition-colors text-xs flex items-center justify-center gap-1">
                <span class="material-symbols-outlined text-sm">filter_alt</span>
                <span>{{ __('Apply Price') }}</span>
            </button>
        </div>

        <!-- 3. Brand Checkboxes -->
        @if (!$hideBrands && !empty($facets['brands']))
            <div class="pt-space-md border-t border-surface-container">
                <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm">{{ __('Brand') }}</h4>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    @foreach ($facets['brands'] as $brandName => $count)
                        <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="brands[]" value="{{ $brandName }}"
                                    {{ in_array($brandName, $selectedBrands, true) ? 'checked' : '' }}
                                    onchange="this.form.submit()"
                                    class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                                <span class="font-medium">{{ $brandName }}</span>
                            </div>
                            <span class="text-xs text-outline font-normal">({{ $count }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 3.1 Dynamic Category Specifications & Facets -->
        @if (!empty($facets['attributes']))
            @foreach ($facets['attributes'] as $attrFacet)
                @php
                    $attrCode = $attrFacet['code'];
                    $selectedAttrVals = (array) ($activeFilters['attrs'][$attrCode] ?? []);
                @endphp
                <details open class="group pt-space-md border-t border-surface-container">
                    <summary class="font-headline-sm text-headline-sm text-on-surface mb-space-sm flex items-center justify-between cursor-pointer list-none select-none">
                        <span class="flex items-center gap-1.5">
                            <span>{{ app()->getLocale() === 'ar' ? $attrFacet['name_ar'] : $attrFacet['name_en'] }}</span>
                            @if(!empty($attrFacet['unit']))
                                <span class="text-[10px] text-outline font-normal px-1.5 py-0.5 rounded bg-surface-container">({{ $attrFacet['unit'] }})</span>
                            @endif
                        </span>
                        <span class="material-symbols-outlined text-base text-outline transition-transform group-open:rotate-180">expand_more</span>
                    </summary>

                    @if ($attrFacet['filter_type'] === 'boolean_pill')
                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-1.5 text-xs text-on-surface hover:text-primary cursor-pointer">
                                <input type="radio" name="attr[{{ $attrCode }}]" value="" {{ empty($selectedAttrVals) || in_array('', $selectedAttrVals, true) ? 'checked' : '' }}
                                    onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                                <span>{{ __('All') }}</span>
                            </label>
                            <label class="flex items-center gap-1.5 text-xs text-on-surface hover:text-primary cursor-pointer">
                                <input type="radio" name="attr[{{ $attrCode }}]" value="1" {{ in_array('1', $selectedAttrVals, true) ? 'checked' : '' }}
                                    onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                                <span>{{ app()->getLocale() === 'ar' ? 'نعم' : 'Yes' }}</span>
                            </label>
                        </div>
                    @elseif ($attrFacet['filter_type'] === 'radio')
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer">
                                <input type="radio" name="attr[{{ $attrCode }}]" value="" {{ empty($selectedAttrVals) ? 'checked' : '' }}
                                    onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                                <span>{{ __('All') }}</span>
                            </label>
                            @foreach ($attrFacet['options'] as $opt)
                                <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" name="attr[{{ $attrCode }}]" value="{{ $opt['value'] }}"
                                            {{ in_array($opt['value'], $selectedAttrVals, true) ? 'checked' : '' }}
                                            onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                                        <span>{{ app()->getLocale() === 'ar' ? $opt['label_ar'] : $opt['label_en'] }}</span>
                                    </div>
                                    @if(!empty($opt['count']))
                                        <span class="text-xs text-outline">({{ $opt['count'] }})</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @else
                        <!-- Checkboxes by default -->
                        <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                            @foreach ($attrFacet['options'] as $opt)
                                <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" name="attr[{{ $attrCode }}][]" value="{{ $opt['value'] }}"
                                            {{ in_array($opt['value'], $selectedAttrVals, true) ? 'checked' : '' }}
                                            onchange="this.form.submit()"
                                            class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                                        <span class="font-medium">{{ app()->getLocale() === 'ar' ? $opt['label_ar'] : $opt['label_en'] }}</span>
                                    </div>
                                    @if(!empty($opt['count']))
                                        <span class="text-xs text-outline font-normal">({{ $opt['count'] }})</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                </details>
            @endforeach
        @endif

        <!-- 3.2 Stores & Sellers -->
        @if (!empty($facets['stores']))
            <div class="pt-space-md border-t border-surface-container">
                <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm flex items-center justify-between">
                    <span>{{ __('Stores & Sellers') }}</span>
                </h4>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    @php
                        $selectedStores = (array) ($activeFilters['stores'] ?? []);
                    @endphp
                    @foreach ($facets['stores'] as $st)
                        <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="stores[]" value="{{ $st['slug'] }}"
                                    {{ in_array($st['slug'], $selectedStores, true) ? 'checked' : '' }}
                                    onchange="this.form.submit()"
                                    class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                                <span class="font-medium">{{ app()->getLocale() === 'ar' ? $st['name_ar'] : $st['name_en'] }}</span>
                            </div>
                            <span class="text-xs text-outline font-normal">({{ $st['count'] }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 3.3 Districts & Markets -->
        @if (!empty($facets['markets']))
            <div class="pt-space-md border-t border-surface-container">
                <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm flex items-center justify-between">
                    <span>{{ __('Districts & Markets') }}</span>
                </h4>
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                    @php
                        $selectedMarkets = (array) ($activeFilters['markets'] ?? []);
                    @endphp
                    @foreach ($facets['markets'] as $mkt)
                        <label class="flex items-center justify-between text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="markets[]" value="{{ $mkt['slug'] }}"
                                    {{ in_array($mkt['slug'], $selectedMarkets, true) ? 'checked' : '' }}
                                    onchange="this.form.submit()"
                                    class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                                <span class="font-medium">{{ app()->getLocale() === 'ar' ? $mkt['name_ar'] : $mkt['name_en'] }}</span>
                            </div>
                            <span class="text-xs text-outline font-normal">({{ $mkt['count'] }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 4. Fulfillment & Speed -->
        <div class="pt-space-md border-t border-surface-container">
            <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm">{{ __('Fulfillment') }}</h4>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="checkbox" name="express_delivery" value="1" {{ $express ? 'checked' : '' }}
                        onchange="this.form.submit()"
                        class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                    <span class="font-semibold text-secondary flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">local_shipping</span>Shaabyati Express ({{ __('Next Day') }})
                    </span>
                </label>
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="checkbox" name="in_stock" value="1" {{ $inStock ? 'checked' : '' }}
                        onchange="this.form.submit()"
                        class="rounded border-outline text-secondary focus:ring-secondary w-4 h-4">
                    <span>{{ __('In Stock Only') }}</span>
                </label>
            </div>
        </div>

        <!-- 5. Customer Rating -->
        <div class="pt-space-md border-t border-surface-container">
            <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm">{{ __('Customer Rating') }}</h4>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="min_rating" value="4.5" {{ $minRating === '4.5' ? 'checked' : '' }}
                        onchange="this.form.submit()"
                        class="text-secondary focus:ring-secondary">
                    <span class="flex items-center text-secondary-container text-xs">
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star_half</span>
                    </span>
                    <span class="text-xs">&amp; {{ __('Up (4.5+)') }}</span>
                </label>
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="min_rating" value="4.0" {{ $minRating === '4.0' ? 'checked' : '' }}
                        onchange="this.form.submit()"
                        class="text-secondary focus:ring-secondary">
                    <span class="flex items-center text-secondary-container text-xs">
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm font-fill">star</span>
                        <span class="material-symbols-outlined text-sm">star</span>
                    </span>
                    <span class="text-xs">&amp; {{ __('Up (4.0+)') }}</span>
                </label>
            </div>
        </div>

        <!-- 6. Item Condition -->
        <div class="pt-space-md border-t border-surface-container">
            <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm">{{ __('Condition') }}</h4>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="condition" value="" {{ empty($condition) ? 'checked' : '' }}
                        onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                    <span>{{ __('All Conditions') }}</span>
                </label>
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="condition" value="new" {{ $condition === 'new' ? 'checked' : '' }}
                        onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                    <span>{{ __('Brand New (Sealed)') }}</span>
                </label>
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="condition" value="refurbished" {{ $condition === 'refurbished' ? 'checked' : '' }}
                        onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                    <span>{{ __('Certified Refurbished') }}</span>
                </label>
            </div>
        </div>

        <!-- 7. Warranty -->
        <div class="pt-space-md border-t border-surface-container">
            <h4 class="font-headline-sm text-headline-sm text-on-surface mb-space-sm">{{ __('Warranty') }}</h4>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="warranty" value="" {{ empty($warranty) ? 'checked' : '' }}
                        onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                    <span>{{ __('All') }}</span>
                </label>
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="warranty" value="brand" {{ $warranty === 'brand' ? 'checked' : '' }}
                        onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                    <span>{{ __('Official Brand Warranty') }}</span>
                </label>
                <label class="flex items-center gap-2 text-body-sm text-on-surface hover:text-primary cursor-pointer select-none">
                    <input type="radio" name="warranty" value="seller" {{ $warranty === 'seller' ? 'checked' : '' }}
                        onchange="this.form.submit()" class="text-secondary focus:ring-secondary">
                    <span>{{ __('Store Warranty') }}</span>
                </label>
            </div>
        </div>
    </form>
</aside>
