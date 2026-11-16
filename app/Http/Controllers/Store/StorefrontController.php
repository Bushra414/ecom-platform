<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Catalog\Services\ProductReviewService;
use App\Modules\Catalog\Services\StoreCatalogService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        protected StoreCatalogService $catalogService,
        protected ProductReviewService $reviewService,
    ) {}

    /**
     * Storefront Homepage.
     */
    public function index(): View
    {
        return view('store.index');
    }

    /**
     * Categories Directory Page (CW-05).
     */
    public function categories(): View
    {
        $categories = $this->catalogService->getAllCategories();

        return view('store.categories.index', compact('categories'));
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

        // Get top deals in this category
        $featured = $this->catalogService->getProducts([
            'category' => $category,
        ], 'discount_desc', 1, 4);

        return view('store.categories.show', [
            'category' => $categoryData,
            'featuredProducts' => $featured['products'],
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

        return view('store.products.index', [
            'category' => $categoryData,
            'subcategory' => $subcategoryData,
            'products' => $results['products'],
            'pagination' => $results,
            'facets' => $facets,
            'activeFilters' => $filters,
            'currentSort' => $sort,
            'viewMode' => (string) $request->input('view', 'grid'),
        ]);
    }

    /**
     * Canonical Product Page with Multi-Merchant Offers Comparison (C-07).
     */
    public function productShow(Request $request, string $slug): View
    {
        $product = Product::query()
            ->where('public_id', $slug)
            ->orWhere('id', is_numeric($slug) ? $slug : 0)
            ->with(['brand', 'primaryCategory', 'variants'])
            ->firstOrFail();

        $variantIds = $product->variants->pluck('id');

        $offers = Listing::query()
            ->whereIn('product_variant_id', $variantIds)
            ->where('status', ListingStatus::Active)
            ->with(['store.market', 'merchant', 'warranty', 'variant', 'media'])
            ->orderBy('price', 'asc')
            ->get();

        $reviewSummary = $this->reviewService->summarizeForProduct($product, 10);

        $isWishlisted = $request->user() !== null
            ? Wishlist::query()->ownedBy($request->user())->where('product_id', $product->id)->exists()
            : false;

        return view('store.products.show', compact('product', 'offers', 'reviewSummary', 'isWishlisted'));
    }

    /**
     * Physical Storefront Profile on Commercial Street (C-08).
     */
    public function storeShow(Request $request, string $slug): View
    {
        $store = Store::query()
            ->where('slug', $slug)
            ->orWhere('public_id', $slug)
            ->with(['market', 'location', 'hours', 'categories'])
            ->firstOrFail();

        $listings = Listing::query()
            ->where('store_id', $store->id)
            ->where('status', ListingStatus::Active)
            ->with(['variant.product.brand', 'media'])
            ->latest()
            ->paginate(12);

        $wishlistedProductIds = $request->user() !== null
            ? Wishlist::query()->ownedBy($request->user())->pluck('product_id')->all()
            : [];

        return view('store.stores.show', compact('store', 'listings', 'wishlistedProductIds'));
    }
}
