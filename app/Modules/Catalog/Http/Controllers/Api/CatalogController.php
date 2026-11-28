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
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * Search the canonical product catalog.
     */
    public function search(Request $request, SearchCatalog $action): JsonResponse
    {
        $paginator = $action->execute(
            query: $request->input('q'),
            categoryId: $request->filled('category_id') ? (int) $request->input('category_id') : null,
            brandId: $request->filled('brand_id') ? (int) $request->input('brand_id') : null,
            perPage: min((int) $request->input('per_page', 15), 50)
        );

        return response()->json([
            'data' => ProductResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'message' => 'Catalog search results retrieved successfully.',
        ]);
    }

    /**
     * List all product categories (hierarchical tree or flat).
     */
    public function categories(Request $request): JsonResponse
    {
        $tree = $request->boolean('tree', true);

        $categories = Category::query()
            ->where('is_active', true)
            ->when($tree, fn ($q) => $q->whereNull('parent_id')->with('children'))
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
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

        return response()->json([
            'data' => new ProductResource($product),
            'message' => 'Product proposed successfully and submitted for catalog review.',
        ], 201);
    }
}
