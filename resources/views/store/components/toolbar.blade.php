@props([
    'pagination',
    'activeFilters' => [],
    'currentSort' => 'featured',
    'viewMode' => 'grid'
])

@php
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $total = $pagination['total'] ?? 0;
    $from = $pagination['from'] ?? 0;
    $to = $pagination['to'] ?? 0;
@endphp

<div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-space-sm sm:p-space-md mb-space-md shadow-sm">
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-space-sm">
        <!-- Left: Result count & Mobile filter button -->
        <div class="flex items-center justify-between sm:justify-start gap-space-sm">
            <button type="button" id="open-filters-btn" class="lg:hidden flex items-center gap-1.5 px-space-md py-1.5 bg-primary-container text-on-primary rounded-lg text-xs font-bold shadow-sm">
                <span class="material-symbols-outlined text-base">tune</span>
                <span>{{ __('Filters') }}</span>
            </button>
            <p class="font-body-sm text-body-sm text-on-surface-variant">
                {{ __('Showing') }} <span class="font-bold text-on-surface">{{ $from }}–{{ $to }}</span> {{ __('of') }} <span class="font-bold text-on-surface">{{ $total }}</span> {{ __('products') }}
            </p>
        </div>

        <!-- Right: Sort Dropdown & Grid/List view toggle -->
        <div class="flex items-center justify-between sm:justify-end gap-space-sm">
            <!-- Sort dropdown form -->
            <form method="GET" class="flex items-center gap-1.5" id="sort-form">
                @foreach (request()->except(['sort', 'page']) as $k => $v)
                    @if (is_array($v))
                        @foreach ($v as $subV)
                            <input type="hidden" name="{{ $k }}[]" value="{{ $subV }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach

                <label for="sort-select" class="text-xs text-on-surface-variant font-medium hidden md:inline">{{ __('Sort by:') }}</label>
                <select name="sort" id="sort-select" onchange="this.form.submit()"
                    class="text-xs bg-surface-container-low border border-outline-variant rounded-lg px-2.5 py-1.5 text-on-surface font-semibold focus:outline-none focus:border-primary">
                    <option value="featured" {{ $currentSort === 'featured' ? 'selected' : '' }}>{{ __('Featured / Recommended') }}</option>
                    <option value="price_asc" {{ $currentSort === 'price_asc' ? 'selected' : '' }}>{{ __('Price: Low to High') }}</option>
                    <option value="price_desc" {{ $currentSort === 'price_desc' ? 'selected' : '' }}>{{ __('Price: High to Low') }}</option>
                    <option value="rating_desc" {{ $currentSort === 'rating_desc' ? 'selected' : '' }}>{{ __('Highest Rated') }}</option>
                    <option value="discount_desc" {{ $currentSort === 'discount_desc' ? 'selected' : '' }}>{{ __('Biggest Discount') }}</option>
                    <option value="newest" {{ $currentSort === 'newest' ? 'selected' : '' }}>{{ __('Newest Arrivals') }}</option>
                </select>
            </form>

            <!-- Grid vs List View Toggle -->
            <div class="flex items-center bg-surface-container-low rounded-lg p-0.5 border border-outline-variant/40">
                <button type="button" id="view-grid-btn" aria-label="{{ __('Grid View') }}"
                    class="p-1 rounded {{ $viewMode === 'grid' ? 'bg-primary text-on-primary' : 'text-on-surface-variant' }} transition-colors">
                    <span class="material-symbols-outlined text-base block">grid_view</span>
                </button>
                <button type="button" id="view-list-btn" aria-label="{{ __('List View') }}"
                    class="p-1 rounded {{ $viewMode === 'list' ? 'bg-primary text-on-primary' : 'text-on-surface-variant' }} transition-colors">
                    <span class="material-symbols-outlined text-base block">view_list</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Active Filter Tags / Pills -->
    @php
        $hasActiveAttrs = !empty($activeFilters['attrs']) && is_array($activeFilters['attrs']) && count(array_filter($activeFilters['attrs'])) > 0;
        $hasActive = !empty($activeFilters['brands']) || !empty($activeFilters['min_price']) || !empty($activeFilters['max_price']) || !empty($activeFilters['express_delivery']) || !empty($activeFilters['condition']) || !empty($activeFilters['warranty']) || $hasActiveAttrs;
    @endphp

    @if ($hasActive)
        <div class="flex flex-wrap items-center gap-space-xs pt-space-sm mt-space-sm border-t border-surface-container">
            <span class="text-xs text-on-surface-variant font-medium">{{ __('Active filters:') }}</span>

            @if (!empty($activeFilters['brands']))
                @foreach ((array) $activeFilters['brands'] as $b)
                    <span class="inline-flex items-center gap-1 bg-surface-container px-2.5 py-0.5 rounded-full text-xs text-on-surface font-semibold border border-outline-variant/30">
                        <span>{{ $b }}</span>
                        <a href="{{ request()->fullUrlWithQuery(['brands' => array_values(array_diff((array) $activeFilters['brands'], [$b]))]) }}" class="hover:text-error ms-1 text-sm leading-none">&times;</a>
                    </span>
                @endforeach
            @endif

            @if (!empty($activeFilters['min_price']) || !empty($activeFilters['max_price']))
                <span class="inline-flex items-center gap-1 bg-surface-container px-2.5 py-0.5 rounded-full text-xs text-on-surface font-semibold border border-outline-variant/30">
                    <span>{{ $activeFilters['min_price'] ?: '0' }} - {{ $activeFilters['max_price'] ?: '∞' }} EGP</span>
                    <a href="{{ request()->fullUrlWithQuery(['min_price' => null, 'max_price' => null]) }}" class="hover:text-error ms-1 text-sm leading-none">&times;</a>
                </span>
            @endif

            @if (!empty($activeFilters['express_delivery']))
                <span class="inline-flex items-center gap-1 bg-secondary-container/20 text-on-secondary-container px-2.5 py-0.5 rounded-full text-xs font-semibold border border-secondary/20">
                    <span class="material-symbols-outlined text-xs">local_shipping</span> Shaabyati Express
                    <a href="{{ request()->fullUrlWithQuery(['express_delivery' => null]) }}" class="hover:text-error ms-1 text-sm leading-none">&times;</a>
                </span>
            @endif

            @if (!empty($activeFilters['condition']))
                <span class="inline-flex items-center gap-1 bg-surface-container px-2.5 py-0.5 rounded-full text-xs text-on-surface font-semibold border border-outline-variant/30">
                    <span>{{ ucfirst($activeFilters['condition']) }}</span>
                    <a href="{{ request()->fullUrlWithQuery(['condition' => null]) }}" class="hover:text-error ms-1 text-sm leading-none">&times;</a>
                </span>
            @endif

            @if (!empty($activeFilters['warranty']))
                <span class="inline-flex items-center gap-1 bg-surface-container px-2.5 py-0.5 rounded-full text-xs text-on-surface font-semibold border border-outline-variant/30">
                    <span>{{ ucfirst($activeFilters['warranty']) }} Warranty</span>
                    <a href="{{ request()->fullUrlWithQuery(['warranty' => null]) }}" class="hover:text-error ms-1 text-sm leading-none">&times;</a>
                </span>
            @endif

            @if ($hasActiveAttrs)
                @foreach ($activeFilters['attrs'] as $code => $val)
                    @if (!empty($val))
                        @php
                            $displayVal = is_array($val) ? implode(', ', $val) : ($val === '1' ? __('Yes') : $val);
                        @endphp
                        <span class="inline-flex items-center gap-1 bg-[#E89725]/10 text-[#E89725] px-2.5 py-0.5 rounded-full text-xs font-semibold border border-[#E89725]/30">
                            <span>{{ $code }}: {{ $displayVal }}</span>
                            <a href="{{ request()->fullUrlWithQuery(['attr' => array_diff_key((array) $activeFilters['attrs'], [$code => ''])]) }}" class="hover:text-error ms-1 text-sm leading-none">&times;</a>
                        </span>
                    @endif
                @endforeach
            @endif

            <a href="{{ url()->current() }}" class="text-xs text-error hover:underline font-bold ms-1">
                {{ __('Clear All') }}
            </a>
        </div>
    @endif
</div>
