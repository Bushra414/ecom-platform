<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\Store\StoreCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        protected StoreCatalogService $catalogService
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
}
