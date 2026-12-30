<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Catalog\Services\CategorySpecificationService;
use App\Modules\Catalog\Services\ColorEngineService;
use App\Modules\Catalog\Services\ProductReviewService;
use App\Modules\Catalog\Services\StoreCatalogService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Services\ShoppingModeService;
use App\Services\ProductImageResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        protected StoreCatalogService $catalogService,
        protected ProductReviewService $reviewService,
        protected ShoppingModeService $modeService,
    ) {}

    /**
     * Storefront Homepage.
     */
    public function index(Request $request): View
    {
        if (! Schema::hasTable('listings') || ! Schema::hasTable('products')) {
            return view('store.index', [
                'featuredListings' => collect(),
                'featuredBrands' => collect(),
                'electronicsListings' => collect(),
                'appliancesListings' => collect(),
                'gamingListings' => collect(),
                'recentlyViewedListings' => collect(),
                'storeCountsByProduct' => [],
            ]);
        }

        $shoppingMode = $this->modeService->determineMode($request);
        $activeShop = $shoppingMode === ShoppingModeService::MODE_SHOP
            ? $this->modeService->getActiveShop($request)
            : null;
        $activeDistrict = $shoppingMode === ShoppingModeService::MODE_DISTRICT
            ? $this->modeService->getActiveDistrict($request)
            : null;

        // Base query for active public listings
        $baseListingQuery = function () use ($activeShop, $activeDistrict) {
            $query = Listing::query()
                ->where('status', ListingStatus::Active)
                ->where('visibility', ListingVisibility::Public);

            if ($activeShop !== null) {
                $query->where('store_id', $activeShop->id);
            } elseif ($activeDistrict !== null) {
                $query->whereHas('store', fn ($sq) => $sq->where('market_id', $activeDistrict->id));
            }

            return $query;
        };

        // 1. Featured Deals (Active merchant promo discounts + compare_at_price deals)
        $featuredListings = $baseListingQuery()
            ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store.market', 'merchant', 'media', 'discounts'])
            ->where(function ($query): void {
                $query->whereHas('discounts', fn ($dq) => $dq->active())
                    ->orWhere(function ($cq): void {
                        $cq->where('compare_at_price', '>', 0)
                            ->whereColumn('compare_at_price', '>', 'price');
                    });
            })
            ->withCount(['discounts as active_promo_count' => fn ($dq) => $dq->active()])
            ->orderByDesc('active_promo_count')
            ->orderByRaw('CASE WHEN compare_at_price > price AND compare_at_price > 0 THEN ((compare_at_price - price) / compare_at_price) ELSE 0 END DESC')
            ->take(5)
            ->get();

        // If not enough listings with compare_at_price, fallback to any active listings
        if ($featuredListings->count() < 5) {
            $existingIds = $featuredListings->pluck('id');
            $moreListings = $baseListingQuery()
                ->whereNotIn('id', $existingIds)
                ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store.market', 'merchant', 'media'])
                ->latest('id')
                ->take(5 - $featuredListings->count())
                ->get();
            $featuredListings = $featuredListings->concat($moreListings);
        }

        // 2. Featured Brands with active catalog products
        $featuredBrands = Brand::query()
            ->whereHas('products.variants.listings', fn ($q) => $q->where('status', ListingStatus::Active))
            ->withCount(['products' => fn ($q) => $q->where('catalog_status', CatalogStatus::Active)])
            ->orderByDesc('products_count')
            ->take(8)
            ->get();

        // 3. Electronics & Mobiles listings
        $electronicsListings = $baseListingQuery()
            ->whereHas('variant.product.primaryCategory', function ($q): void {
                $q->whereIn('slug', ['electronics', 'mobile-phones', 'smartphones', 'laptops-computers', 'audio-headphones', 'gaming-consoles', 'accessories', 'televisions', 'smart-tvs'])
                    ->orWhereHas('parent', fn ($pq) => $pq->where('slug', 'electronics'));
            })
            ->with(['variant.product.brand', 'store.market', 'media', 'discounts'])
            ->latest('id')
            ->take(6)
            ->get();

        // 4. Home & Kitchen Appliances listings
        $appliancesListings = $baseListingQuery()
            ->whereHas('variant.product.primaryCategory', function ($q): void {
                $q->whereIn('slug', ['home-appliances', 'kitchen-appliances', 'washing-machines', 'refrigerators', 'air-conditioners', 'large-appliances'])
                    ->orWhereHas('parent', fn ($pq) => $pq->where('slug', 'home-appliances'));
            })
            ->with(['variant.product.brand', 'store.market', 'media', 'discounts'])
            ->latest('id')
            ->take(6)
            ->get();

        // 5. Gaming & Tech Gadgets listings
        $gamingListings = $baseListingQuery()
            ->whereHas('variant.product.primaryCategory', function ($q): void {
                $q->whereIn('slug', ['gaming-consoles', 'audio-headphones', 'accessories'])
                    ->orWhereHas('parent', fn ($pq) => $pq->whereIn('slug', ['electronics', 'gaming-consoles']));
            })
            ->with(['variant.product.brand', 'store.market', 'media', 'discounts'])
            ->latest('id')
            ->take(6)
            ->get();

        // 6. Conditional Recently Viewed Products (only when session history exists)
        $recentlyViewedIds = collect($request->session()->get('recently_viewed_product_ids', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->take(6)
            ->values();

        $recentlyViewedListings = collect();
        if ($recentlyViewedIds->isNotEmpty()) {
            $recentlyViewedListings = $baseListingQuery()
                ->whereHas('variant', fn ($vq) => $vq->whereIn('product_id', $recentlyViewedIds))
                ->with(['variant.product.brand', 'store.market', 'media', 'discounts'])
                ->get()
                ->unique(fn ($l) => $l->variant?->product_id)
                ->take(6)
                ->values();
        }

        // 7. Real multi-store offer counts per product (no fabricated counts)
        $displayedProductIds = $featuredListings
            ->concat($electronicsListings)
            ->concat($appliancesListings)
            ->concat($gamingListings)
            ->concat($recentlyViewedListings)
            ->map(fn ($l) => $l->variant?->product_id)
            ->filter()
            ->unique()
            ->values();

        $storeCountsByProduct = [];
        if ($displayedProductIds->isNotEmpty()) {
            $storeCountsByProduct = Listing::query()
                ->join('product_variants', 'listings.product_variant_id', '=', 'product_variants.id')
                ->whereIn('product_variants.product_id', $displayedProductIds)
                ->where('listings.status', ListingStatus::Active)
                ->where('listings.visibility', ListingVisibility::Public)
                ->selectRaw('product_variants.product_id as product_id, COUNT(DISTINCT listings.store_id) as store_count')
                ->groupBy('product_variants.product_id')
                ->pluck('store_count', 'product_id')
                ->map(fn ($c) => (int) $c)
                ->all();
        }

        return view('store.index', compact(
            'featuredListings',
            'featuredBrands',
            'electronicsListings',
            'appliancesListings',
            'gamingListings',
            'recentlyViewedListings',
            'storeCountsByProduct',
        ));
    }

    /**
     * All Categories Directory Page.
     */
    public function categoriesIndex(): View
    {
        $categories = Schema::hasTable('categories')
            ? Category::query()
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get()
                ->map(function (Category $root): array {
                    return [
                        'id' => $root->id,
                        'slug' => $root->slug,
                        'name_en' => $root->name_en ?: $root->name_ar,
                        'name_ar' => $root->name_ar ?: $root->name_en,
                        'image' => ProductImageResolver::resolveCategoryImage($root->image_key, $root->slug),
                        'children' => $root->children->map(fn (Category $child): array => [
                            'slug' => $child->slug,
                            'name_en' => $child->name_en ?: $child->name_ar,
                            'name_ar' => $child->name_ar ?: $child->name_en,
                        ])->values()->all(),
                    ];
                })
            : collect();

        return view('store.categories.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Category Hub / Subcategories Showcase Page.
     */
    public function category(string $category): View
    {
        $categoryData = $this->catalogService->getCategoryBySlug($category);

        if (! $categoryData) {
            abort(404, 'Category not found');
        }

        $resolvedSlug = $categoryData['slug'] ?? $category;

        // Get top deals in this category
        $featured = $this->catalogService->getProducts([
            'category' => $resolvedSlug,
        ], 'discount_desc', 1, 4);

        $bestSellingMobiles = collect();
        $categoryListings = collect();

        if (Schema::hasTable('listings') && Schema::hasTable('products')) {
            if ($resolvedSlug === 'electronics') {
                $bestSellingMobiles = Listing::query()
                    ->where('status', ListingStatus::Active)
                    ->where('visibility', ListingVisibility::Public)
                    ->whereHas('variant.product.primaryCategory', function ($q): void {
                        $q->whereIn('slug', ['smartphones', 'mobile-phones'])
                            ->orWhereHas('parent', fn ($pq) => $pq->where('slug', 'mobile-phones'));
                    })
                    ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store.market', 'media'])
                    ->latest('id')
                    ->take(10)
                    ->get();

                if ($bestSellingMobiles->count() < 6) {
                    $existingIds = $bestSellingMobiles->pluck('id');
                    $fallbackElectronics = Listing::query()
                        ->where('status', ListingStatus::Active)
                        ->where('visibility', ListingVisibility::Public)
                        ->whereNotIn('id', $existingIds)
                        ->whereHas('variant.product.primaryCategory', function ($q): void {
                            $q->where('slug', 'electronics')
                                ->orWhereHas('parent', fn ($pq) => $pq->where('slug', 'electronics'));
                        })
                        ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store.market', 'media'])
                        ->latest('id')
                        ->take(10 - $bestSellingMobiles->count())
                        ->get();

                    $bestSellingMobiles = $bestSellingMobiles->concat($fallbackElectronics);
                }
            } elseif (in_array($resolvedSlug, ['mens-clothing', 'womens-clothing', 'kids-clothing', 'fashion-clothing', 'home-appliances'], true)) {
                $catModel = Schema::hasTable('categories')
                    ? Category::where('slug', $resolvedSlug)->first()
                    : null;

                if ($catModel) {
                    $catIds = app(CategoryHierarchyService::class)->getDescendantCategoryIds($catModel->id, true);
                    $categoryListings = Listing::query()
                        ->where('status', ListingStatus::Active)
                        ->where('visibility', ListingVisibility::Public)
                        ->whereHas('variant.product', fn ($pq) => $pq->whereIn('primary_category_id', $catIds))
                        ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store.market', 'media'])
                        ->latest('id')
                        ->take(10)
                        ->get();
                }
            }
        }

        return view('store.categories.show', [
            'category' => $categoryData,
            'featuredProducts' => $featured['products'],
            'bestSellingMobiles' => $bestSellingMobiles,
            'categoryListings' => $categoryListings,
        ]);
    }

    /**
     * Subcategory Product Listing Page with Shopping Controls (CW-06).
     */
    public function subcategory(Request $request, string $category, string $subcategory): View
    {
        $categoryData = $this->catalogService->getCategoryBySlug($category);
        $subcategoryData = $this->catalogService->getSubcategory($category, $subcategory);

        if (! $categoryData || ! $subcategoryData) {
            abort(404, 'Category or Subcategory not found');
        }

        // Parse query filters
        $filters = [
            'category' => $category,
            'subcategory' => $subcategory,
            'brands' => $request->input('brands', []),
            'subcategories' => $request->input('subcategories', []),
            'stores' => $request->input('stores', []),
            'markets' => $request->input('markets', []),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'min_rating' => $request->input('min_rating'),
            'in_stock' => $request->boolean('in_stock'),
            'express_delivery' => $request->boolean('express_delivery'),
            'condition' => $request->input('condition'),
            'warranty' => $request->input('warranty'),
            'attrs' => (array) $request->input('attr', []),
            'q' => $request->input('q'),
        ];

        $sort = (string) $request->input('sort', 'featured');
        $page = (int) $request->input('page', 1);

        $results = $this->catalogService->getProducts($filters, $sort, $page, 12);
        $facets = $this->catalogService->getFacets($category, $subcategory);

        $breadcrumbs = [];
        if (Schema::hasTable('categories')) {
            $subModel = Category::where('slug', $subcategory)->first();
            if ($subModel) {
                $breadcrumbs = app(CategoryHierarchyService::class)->getBreadcrumbs($subModel->id);
            }
        }

        return view('store.products.index', [
            'category' => $categoryData,
            'subcategory' => $subcategoryData,
            'breadcrumbs' => $breadcrumbs,
            'products' => $results['products'],
            'pagination' => $results,
            'facets' => $facets,
            'activeFilters' => $filters,
            'currentSort' => $sort,
            'viewMode' => (string) $request->input('view', 'grid'),
        ]);
    }

    /**
     * Canonical Product Page with Multi-Merchant Offers Comparison (C-07)
     * and Shopping Mode Context Awareness (General, District, or Store).
     */
    public function productShow(Request $request, string $slug): View
    {
        $product = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
            ->where(function ($q) use ($slug): void {
                $q->where('slug', $slug)
                    ->orWhere('public_id', $slug)
                    ->orWhere('id', is_numeric($slug) ? $slug : 0);
            })
            ->with([
                'brand',
                'primaryCategory.parent',
                'variants.listings' => fn ($q) => $q->where('status', ListingStatus::Active),
                'attributeValues.attribute',
            ])
            ->firstOrFail();

        $variantIds = $product->variants->pluck('id');

        // Track recently viewed products in session (capped at 8)
        $recentIds = collect($request->session()->get('recently_viewed_product_ids', []))
            ->reject(fn ($id) => (int) $id === (int) $product->id)
            ->prepend($product->id)
            ->take(8)
            ->values()
            ->all();
        $request->session()->put('recently_viewed_product_ids', $recentIds);

        $offers = Listing::query()
            ->whereIn('product_variant_id', $variantIds)
            ->where('status', ListingStatus::Active)
            ->with(['store.market', 'merchant', 'warranty', 'variant', 'media', 'discounts'])
            ->orderBy('price', 'asc')
            ->get();

        // Check contextual parameters from shopping mode
        $contextStore = null;
        if ($request->filled('store') || $request->filled('shop')) {
            $storeSlug = (string) ($request->input('store') ?? $request->input('shop'));
            $contextStore = Store::query()->where('slug', $storeSlug)->orWhere('public_id', $storeSlug)->first();
        }

        $contextDistrict = null;
        if ($request->filled('district')) {
            $districtSlug = (string) $request->input('district');
            $contextDistrict = Market::query()->where('slug', $districtSlug)->orWhere('public_id', $districtSlug)->first();
        }

        // If context store exists, prioritize that store's offer in the buy box
        $preferredOffer = null;
        if ($contextStore !== null) {
            $preferredOffer = $offers->firstWhere('store_id', $contextStore->id);
        } elseif ($contextDistrict !== null) {
            $preferredOffer = $offers->first(fn ($o) => (int) $o->store?->market_id === (int) $contextDistrict->id);
        }

        $reviewSummary = $this->reviewService->summarizeForProduct($product, 10);

        $isWishlisted = $request->user() !== null
            ? Wishlist::query()->ownedBy($request->user())->where('product_id', $product->id)->exists()
            : false;

        $similarProducts = $this->catalogService->getSimilarProducts($product, 4);
        $relatedAccessories = $this->catalogService->getRelatedAccessories($product, 4);

        // Build per-color inventory availability for current store offer
        $selectedStoreId = $preferredOffer?->store_id ?? $offers->first()?->store_id;

        $colorAvailability = collect();
        if ($selectedStoreId) {
            $storeListings = $offers->where('store_id', $selectedStoreId)->keyBy('product_variant_id');
            $defaultListingId = $preferredOffer?->public_id ?? $offers->first()?->public_id;
            $defaultEffectivePrice = (float) ($preferredOffer?->effective_price ?? $offers->first()?->effective_price ?? 0);
            $defaultOriginalPrice = (float) ($preferredOffer?->price ?? $offers->first()?->price ?? 0);
            $defaultStock = (int) ($preferredOffer?->stock_quantity ?? $offers->first()?->stock_quantity ?? 0);

            foreach ($product->variants as $variant) {
                if (! $variant->color_hex) {
                    continue;
                }
                $hex = strtoupper($variant->color_hex);
                $l = $storeListings->get($variant->id);
                $stock = $l ? (int) $l->stock_quantity : 0;
                $listingId = $l?->public_id ?? $defaultListingId;
                $effectivePrice = $l ? (float) $l->effective_price : $defaultEffectivePrice;
                $originalPrice = $l ? (float) $l->price : $defaultOriginalPrice;
                $discountPct = $l ? $l->discount_percentage : ($preferredOffer?->discount_percentage ?? null);

                $englishName = ColorEngineService::normalizeColorName($variant->color_name_en ?: ($variant->color_name_ar ?: 'Standard'), $hex);

                $colorAvailability->put($hex, [
                    'name' => $englishName,
                    'name_ar' => $englishName,
                    'name_en' => $englishName,
                    'hex' => $hex,
                    'stock' => $stock,
                    'in_stock' => $stock > 0,
                    'listing_id' => $listingId,
                    'price' => $effectivePrice,
                    'original_price' => $originalPrice,
                    'discount_pct' => $discountPct,
                ]);
            }

            // Also check $product->colors to make sure all product colors are displayed (legacy & partial products)
            if (! empty($product->colors) && is_array($product->colors)) {
                foreach ($product->colors as $c) {
                    if (empty($c['hex'])) {
                        continue;
                    }
                    $hex = strtoupper($c['hex']);
                    if (! $colorAvailability->has($hex)) {
                        $stock = isset($c['stock']) ? (int) $c['stock'] : ($colorAvailability->isEmpty() ? $defaultStock : 0);
                        $englishName = ColorEngineService::normalizeColorName($c['name_en'] ?? ($c['name'] ?? 'Color'), $hex);
                        $colorAvailability->put($hex, [
                            'name' => $englishName,
                            'name_ar' => $englishName,
                            'name_en' => $englishName,
                            'hex' => $hex,
                            'stock' => $stock,
                            'in_stock' => $stock > 0,
                            'listing_id' => $defaultListingId,
                            'price' => $defaultEffectivePrice,
                            'original_price' => $defaultOriginalPrice,
                            'discount_pct' => $preferredOffer?->discount_percentage ?? null,
                        ]);
                    }
                }
            }
        }

        // Fallback for catalog products with colors array
        if ($colorAvailability->isEmpty() && ! empty($product->colors) && is_array($product->colors)) {
            $defaultListingId = $preferredOffer?->public_id ?? $offers->first()?->public_id;
            $defaultEffectivePrice = (float) ($preferredOffer?->effective_price ?? $offers->first()?->effective_price ?? 0);
            $defaultOriginalPrice = (float) ($preferredOffer?->price ?? $offers->first()?->price ?? 0);
            $defaultStock = (int) ($preferredOffer?->stock_quantity ?? $offers->first()?->stock_quantity ?? 0);

            foreach ($product->colors as $c) {
                if (empty($c['hex'])) {
                    continue;
                }
                $hex = strtoupper($c['hex']);
                $stock = isset($c['stock']) ? (int) $c['stock'] : $defaultStock;
                $englishName = ColorEngineService::normalizeColorName($c['name_en'] ?? ($c['name'] ?? 'Color'), $hex);
                $colorAvailability->put($hex, [
                    'name' => $englishName,
                    'name_ar' => $englishName,
                    'name_en' => $englishName,
                    'hex' => $hex,
                    'stock' => $stock,
                    'in_stock' => $stock > 0,
                    'listing_id' => $defaultListingId,
                    'price' => $defaultEffectivePrice,
                    'original_price' => $defaultOriginalPrice,
                    'discount_pct' => $preferredOffer?->discount_percentage ?? null,
                ]);
            }
        }

        // Build non-color variant option groups (e.g. Size, Storage, Edition) from option_signature
        $variantOptionGroups = [];
        $activeOfferListingIds = $offers->keyBy('product_variant_id');
        foreach ($product->variants as $variant) {
            $signature = (string) ($variant->option_signature ?? '');
            if ($signature === '') {
                continue;
            }
            $variantListing = $activeOfferListingIds->get($variant->id);
            foreach (explode('|', $signature) as $pair) {
                $parts = explode(':', $pair, 2);
                if (count($parts) !== 2) {
                    continue;
                }
                $optionKey = strtolower(trim($parts[0]));
                $optionValue = trim($parts[1]);
                if ($optionKey === '' || $optionValue === '' || $optionKey === 'color') {
                    continue;
                }
                $displayLabel = ucwords(str_replace('_', ' ', $optionKey));
                $displayValue = strtoupper(str_replace('_', ' ', $optionValue));
                if (! isset($variantOptionGroups[$optionKey])) {
                    $variantOptionGroups[$optionKey] = [
                        'label' => $displayLabel,
                        'options' => [],
                    ];
                }
                if (! isset($variantOptionGroups[$optionKey]['options'][$displayValue])) {
                    $variantOptionGroups[$optionKey]['options'][$displayValue] = [
                        'value' => $displayValue,
                        'listing_id' => $variantListing?->public_id ?? $preferredOffer?->public_id ?? $offers->first()?->public_id,
                        'in_stock' => $variantListing ? ((int) $variantListing->stock_quantity > 0) : false,
                        'price' => $variantListing ? (float) $variantListing->effective_price : null,
                    ];
                }
            }
        }

        $groupedSpecs = app(CategorySpecificationService::class)
            ->getProductDisplaySpecifications($product);

        return view('store.products.show', compact(
            'product',
            'offers',
            'preferredOffer',
            'contextStore',
            'contextDistrict',
            'reviewSummary',
            'isWishlisted',
            'similarProducts',
            'relatedAccessories',
            'colorAvailability',
            'variantOptionGroups',
            'groupedSpecs'
        ));
    }

    /**
     * Physical Storefront Profile on Commercial Street (C-08)
     * with In-Store Search, Category Filtering, and Isolated Store Inventory.
     */
    public function storeShow(Request $request, string $slug): View
    {
        $store = Store::query()
            ->whereIn('status', [StoreStatus::Active, StoreStatus::Inactive])
            ->where('verification_status', StoreVerificationStatus::Verified)
            ->where(function ($q) use ($slug): void {
                $q->where('slug', $slug)
                    ->orWhere('public_id', $slug);
            })
            ->with(['market.city', 'location', 'hours', 'categories'])
            ->firstOrFail();

        // Persist store context in session for shop shopping mode
        $this->modeService->setMode($request, ShoppingModeService::MODE_SHOP, null, $store->slug);

        $listingsQuery = Listing::query()
            ->where('store_id', $store->id)
            ->where('status', ListingStatus::Active)
            ->with(['variant.product.brand', 'variant.product.primaryCategory', 'media', 'warranty']);

        // In-store keyword search
        if ($request->filled('q')) {
            $q = mb_strtolower(trim((string) $request->input('q')));
            $listingsQuery->whereHas('variant.product', function ($p) use ($q): void {
                $p->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%");
            });
        }

        // In-store category filter
        if ($request->filled('category')) {
            $catSlug = (string) $request->input('category');
            $listingsQuery->whereHas('variant.product.primaryCategory', function ($c) use ($catSlug): void {
                $c->where('slug', $catSlug)
                    ->orWhereHas('parent', fn ($p) => $p->where('slug', $catSlug));
            });
        }

        // In-store brand filter
        if ($request->filled('brand')) {
            $brandSlug = (string) $request->input('brand');
            $listingsQuery->whereHas('variant.product.brand', function ($b) use ($brandSlug): void {
                $b->where('slug', $brandSlug);
            });
        }

        // In-store condition filter
        if ($request->filled('condition')) {
            $condition = (string) $request->input('condition');
            $listingsQuery->where('condition', $condition);
        }

        // In-store availability filter
        if ($request->boolean('in_stock')) {
            $listingsQuery->where('stock_quantity', '>', 0);
        }

        // In-store price range filter
        if ($request->filled('min_price') && is_numeric($request->input('min_price'))) {
            $listingsQuery->where('price', '>=', (float) $request->input('min_price'));
        }
        if ($request->filled('max_price') && is_numeric($request->input('max_price'))) {
            $listingsQuery->where('price', '<=', (float) $request->input('max_price'));
        }

        // Sorting
        $sort = (string) $request->input('sort', 'featured');
        switch ($sort) {
            case 'price_asc':
                $listingsQuery->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $listingsQuery->orderBy('price', 'desc');
                break;
            case 'newest':
                $listingsQuery->latest('id');
                break;
            case 'featured':
            default:
                $listingsQuery->orderBy('stock_quantity', 'desc')->latest('id');
                break;
        }

        $listings = $listingsQuery->paginate(12)->withQueryString();

        // Store-scoped taxonomy facets with live active listing counts
        $baseStoreListings = fn () => Listing::query()
            ->where('listings.store_id', $store->id)
            ->where('listings.status', ListingStatus::Active);

        $totalStoreListings = $baseStoreListings()->count();

        $categoryCounts = $baseStoreListings()
            ->join('product_variants', 'product_variants.id', '=', 'listings.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereNotNull('products.primary_category_id')
            ->selectRaw('products.primary_category_id as category_id, COUNT(DISTINCT listings.id) as active_count')
            ->groupBy('products.primary_category_id')
            ->pluck('active_count', 'category_id');

        $storeCategories = Category::query()
            ->where('is_active', true)
            ->whereIn('id', $categoryCounts->keys())
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get()
            ->each(function (Category $cat) use ($categoryCounts): void {
                $cat->setAttribute('active_count', (int) ($categoryCounts[$cat->id] ?? 0));
            });

        $brandCounts = $baseStoreListings()
            ->join('product_variants', 'product_variants.id', '=', 'listings.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->whereNotNull('products.brand_id')
            ->selectRaw('products.brand_id as brand_id, COUNT(DISTINCT listings.id) as active_count')
            ->groupBy('products.brand_id')
            ->pluck('active_count', 'brand_id');

        $storeBrands = Brand::query()
            ->whereIn('id', $brandCounts->keys())
            ->orderBy('name')
            ->get()
            ->each(function (Brand $brand) use ($brandCounts): void {
                $brand->setAttribute('active_count', (int) ($brandCounts[$brand->id] ?? 0));
            })
            ->sortByDesc('active_count')
            ->values();

        $storeConditions = $baseStoreListings()
            ->selectRaw('listings.condition, COUNT(*) as active_count')
            ->whereNotNull('listings.condition')
            ->groupBy('listings.condition')
            ->pluck('active_count', 'condition');

        $priceAgg = $baseStoreListings()
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();
        $storePriceRange = [
            'min' => $priceAgg?->min_price !== null ? (float) $priceAgg->min_price : 0.0,
            'max' => $priceAgg?->max_price !== null ? (float) $priceAgg->max_price : 0.0,
        ];

        $wishlistedProductIds = $request->user() !== null
            ? Wishlist::query()->ownedBy($request->user())->pluck('product_id')->all()
            : [];

        $activeFilters = [
            'q' => $request->input('q'),
            'category' => $request->input('category'),
            'brand' => $request->input('brand'),
            'condition' => $request->input('condition'),
            'in_stock' => $request->boolean('in_stock'),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'sort' => $sort,
        ];

        return view('store.stores.show', compact(
            'store',
            'listings',
            'totalStoreListings',
            'storeCategories',
            'storeBrands',
            'storeConditions',
            'storePriceRange',
            'wishlistedProductIds',
            'activeFilters'
        ));
    }

    /**
     * Global Search Results Page with Dynamic Category-Aware Filtering.
     */
    public function search(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $filters = $this->extractCatalogFilters($request);

        $defaultSort = $q !== '' ? 'relevance' : 'featured';
        $sort = (string) $request->input('sort', $defaultSort);
        $page = max(1, (int) $request->input('page', 1));

        if ($q !== '' && $page === 1) {
            $this->catalogService->recordSearchTerm($q);
        }

        $results = $this->catalogService->getProducts($filters, $sort, $page, 12);
        $facets = $this->catalogService->getFacetsForContext([
            'q' => $q,
            'category' => $filters['category'] ?? null,
            'subcategory' => $filters['subcategory'] ?? null,
        ]);

        // Surface clickable brand discovery banners if query matches official brands
        $matchedBrands = collect();
        if ($q !== '' && Schema::hasTable('brands')) {
            $matchedBrands = Brand::query()
                ->where('name', 'like', "%{$q}%")
                ->withCount(['products' => fn ($pq) => $pq->where('catalog_status', CatalogStatus::Active)])
                ->orderByDesc('products_count')
                ->take(4)
                ->get();
        }

        $suggestedBrands = Schema::hasTable('brands')
            ? Brand::query()->withCount(['products' => fn ($pq) => $pq->where('catalog_status', CatalogStatus::Active)])->orderByDesc('products_count')->take(6)->get()
            : collect();

        $suggestedCategories = Schema::hasTable('categories')
            ? Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->take(6)->get()
            : collect();

        return view('store.search.index', [
            'mode' => 'search',
            'query' => $q,
            'brandModel' => null,
            'matchedBrands' => $matchedBrands,
            'suggestedBrands' => $suggestedBrands,
            'suggestedCategories' => $suggestedCategories,
            'products' => $results['products'],
            'pagination' => $results,
            'facets' => $facets,
            'activeFilters' => $filters,
            'currentSort' => $sort,
            'viewMode' => (string) $request->input('view', 'grid'),
        ]);
    }

    /**
     * Dedicated Brand Catalog Page using database brand relationship.
     */
    public function brand(Request $request, string $slug): View
    {
        $brandModel = Brand::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $filters = $this->extractCatalogFilters($request);
        $filters['brand_slug'] = $brandModel->slug;

        $sort = (string) $request->input('sort', 'featured');
        $page = max(1, (int) $request->input('page', 1));

        $results = $this->catalogService->getProducts($filters, $sort, $page, 12);
        $facets = $this->catalogService->getFacetsForContext([
            'brand_slug' => $brandModel->slug,
            'category' => $filters['category'] ?? null,
            'subcategory' => $filters['subcategory'] ?? null,
        ]);

        $suggestedCategories = Schema::hasTable('categories')
            ? Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->take(6)->get()
            : collect();

        return view('store.search.index', [
            'mode' => 'brand',
            'query' => trim((string) $request->input('q', '')),
            'brandModel' => $brandModel,
            'matchedBrands' => collect(),
            'suggestedBrands' => collect(),
            'suggestedCategories' => $suggestedCategories,
            'products' => $results['products'],
            'pagination' => $results,
            'facets' => $facets,
            'activeFilters' => $filters,
            'currentSort' => $sort,
            'viewMode' => (string) $request->input('view', 'grid'),
        ]);
    }

    /**
     * Structured JSON Search Suggestions Endpoint for autocomplete integration.
     */
    public function searchSuggestions(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        $category = trim((string) $request->input('category', ''));

        return response()->json($this->catalogService->getSuggestions($q, 6, $category !== '' ? $category : null));
    }

    /**
     * Extract normalized catalog filter parameters from an HTTP request.
     *
     * @return array<string, mixed>
     */
    private function extractCatalogFilters(Request $request): array
    {
        return [
            'category' => $request->input('category'),
            'subcategory' => $request->input('subcategory'),
            'brands' => $request->input('brands', []),
            'subcategories' => $request->input('subcategories', []),
            'stores' => $request->input('stores', []),
            'markets' => $request->input('markets', []),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'min_rating' => $request->input('min_rating'),
            'in_stock' => $request->boolean('in_stock'),
            'express_delivery' => $request->boolean('express_delivery'),
            'condition' => $request->input('condition'),
            'warranty' => $request->input('warranty'),
            'attrs' => (array) $request->input('attr', []),
            'q' => trim((string) $request->input('q', '')),
        ];
    }
}
