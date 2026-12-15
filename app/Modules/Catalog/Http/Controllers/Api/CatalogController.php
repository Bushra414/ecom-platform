<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Actions\SearchCatalog;
use App\Modules\Catalog\Http\Requests\ProposeProductRequest;
use App\Modules\Catalog\Http\Resources\BrandResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CatalogMetadataService;
use App\Modules\Catalog\Services\StoreCatalogService;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CatalogController extends Controller
{
    use PaginationMeta;

    /**
     * Search the canonical product catalog.
     */
    public function search(Request $request, SearchCatalog $action, CatalogMetadataService $metadataService): JsonResponse
    {
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $categorySlug = $request->filled('subcategory')
            ? trim((string) $request->input('subcategory'))
            : ($request->filled('category') ? trim((string) $request->input('category')) : null);
        $sort = $request->filled('sort') ? trim((string) $request->input('sort')) : null;
        $brand = $request->filled('brand') ? trim((string) $request->input('brand')) : null;
        $inStockOnly = $request->boolean('in_stock');
        $minPrice = $request->filled('min_price') ? (float) $request->input('min_price') : null;
        $maxPrice = $request->filled('max_price') ? (float) $request->input('max_price') : null;
        $condition = $request->filled('condition') ? trim((string) $request->input('condition')) : null;

        $paginator = $action->execute(
            query: $request->input('q'),
            categoryId: $categoryId,
            brandId: $request->filled('brand_id') ? (int) $request->input('brand_id') : null,
            perPage: min((int) $request->input('per_page', 15), 50),
            categorySlug: $categorySlug,
            sort: $sort,
            inStockOnly: $inStockOnly,
            brand: $brand,
            minPrice: $minPrice,
            maxPrice: $maxPrice,
            condition: $condition
        );

        $meta = array_merge(
            $this->paginationMeta($paginator),
            $metadataService->forSearchCategory($categoryId, $categorySlug)
        );

        return response()->json([
            'data' => ProductResource::collection($paginator->items()),
            'meta' => $meta,
            'message' => 'Catalog search results retrieved successfully.',
        ]);
    }

    /**
     * List all product categories (hierarchical tree or flat).
     */
    public function categories(Request $request): JsonResponse
    {
        $tree = $request->boolean('tree', true);
        $cacheKey = $tree ? 'api_categories_tree_v2' : 'api_categories_flat_v2';

        $data = Cache::remember($cacheKey, 3600, function () use ($tree, $request): array {
            $categories = Category::query()
                ->where('is_active', true)
                ->where('is_nav_visible', true)
                ->orderBy('sort_order')
                ->get();

            if ($tree) {
                $grouped = $categories->groupBy('parent_id');

                $attachChildren = function ($items) use (&$attachChildren, $grouped) {
                    return $items->map(function (Category $category) use (&$attachChildren, $grouped): Category {
                        $children = $attachChildren($grouped->get($category->id, collect()));
                        $category->setRelation('children', $children);

                        return $category;
                    })->values();
                };

                $categories = $attachChildren($grouped->get(null, collect()));
            }

            return CategoryResource::collection($categories)->resolve($request);
        });

        return response()->json([
            'data' => $data,
            'message' => 'Categories retrieved successfully.',
        ]);
    }

    /**
     * List all brands.
     */
    public function brands(): JsonResponse
    {
        $brands = Brand::orderBy('name')->get();

        return response()->json([
            'data' => BrandResource::collection($brands),
            'message' => 'Brands retrieved successfully.',
        ]);
    }

    /**
     * Search suggestions with popular tracking for mobile search autocomplete.
     */
    public function suggestions(Request $request, StoreCatalogService $catalogService): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        return response()->json([
            'data' => $catalogService->getSuggestions($q),
            'message' => 'Search suggestions retrieved successfully.',
        ]);
    }

    /**
     * Propose a new product when it cannot be found in the canonical catalog.
     */
    public function propose(
        Merchant $merchant,
        ProposeProductRequest $request,
        ProposeProduct $action
    ): JsonResponse {
        $this->authorize('update', $merchant);

        if ($merchant->status !== MerchantStatus::Active) {
            return response()->json([
                'message' => 'Merchant account is currently suspended.',
            ], 403);
        }

        $product = $action->execute($merchant, $request->user(), $request->validated());
        $product->loadMissing(['brand', 'primaryCategory', 'variants']);

        return response()->json([
            'data' => array_merge(
                (new ProductResource($product))->resolve($request),
                [
                    'variants' => $product->variants->map(fn ($variant): array => [
                        'id' => $variant->id,
                        'public_id' => $variant->public_id,
                        'gtin' => $variant->gtin,
                        'option_signature' => $variant->option_signature,
                        'canonical_sku' => $variant->canonical_sku,
                        'status' => $variant->status,
                    ])->values()->all(),
                ]
            ),
            'message' => 'Product proposed successfully and submitted for catalog review.',
        ], 201);
    }
}
