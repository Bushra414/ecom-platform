<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\BarcodeLookupService;
use App\Modules\Catalog\Services\CategorySpecificationService;
use App\Modules\Listings\Models\ProductMatchRequest;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use App\Services\ProductImageResolver;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantCatalogController extends Controller
{
    use PaginationMeta;

    /**
     * Look up a product by GTIN barcode inside Shaabyati's internal catalog.
     */
    public function barcodeLookup(Request $request, BarcodeLookupService $barcodeLookup): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'report_conflict' => ['nullable', 'boolean'],
            'attempted_product_name' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'in:manual,camera,bulk_import'],
        ]);

        $store = null;
        if (! empty($validated['store_id'])) {
            $store = Store::find((int) $validated['store_id']);
            if ($store) {
                $this->authorize('view', $store);
            }
        }

        $result = $barcodeLookup->lookup((string) $validated['barcode'], $store);

        if (! empty($validated['report_conflict']) && $result['scenario'] === 'found' && $store?->merchant) {
            $conflict = $barcodeLookup->recordConflict(
                merchant: $store->merchant,
                rawGtin: (string) $validated['barcode'],
                existingVariant: null,
                store: $store,
                actor: $request->user(),
                attemptedProductName: $validated['attempted_product_name'] ?? null,
                source: $validated['source'] ?? 'manual',
            );
            $result['scenario'] = 'conflict';
            $result['conflict_id'] = $conflict->public_id;
            $result['message'] = 'Barcode conflict recorded for administrator review.';
        }

        return response()->json([
            'data' => $result,
            'message' => $result['message'],
        ]);
    }

    /**
     * Search canonical products with variant IDs for merchant claiming.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $brandId = $request->filled('brand_id') ? (int) $request->input('brand_id') : null;

        $paginator = Product::query()
            ->with(['brand', 'primaryCategory', 'variants.listings.media'])
            ->where('catalog_status', CatalogStatus::Active)
            ->when($categoryId !== null, fn ($builder) => $builder->where('primary_category_id', $categoryId))
            ->when($brandId !== null, fn ($builder) => $builder->where('brand_id', $brandId))
            ->when($q !== '', function ($builder) use ($q): void {
                $builder->where(function ($nested) use ($q): void {
                    $nested->where('name_ar', 'LIKE', "%{$q}%")
                        ->orWhere('name_en', 'LIKE', "%{$q}%")
                        ->orWhere('model', 'LIKE', "%{$q}%")
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'LIKE', "%{$q}%"))
                        ->orWhereHas('variants', fn ($v) => $v->where('gtin', $q)->orWhere('canonical_sku', 'LIKE', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 20), 50));

        $data = collect($paginator->items())->map(function (Product $product): array {
            $firstMedia = $product->variants
                ->flatMap(fn (ProductVariant $variant) => $variant->listings ?? collect())
                ->flatMap(fn ($listing) => $listing->media ?? collect())
                ->first();

            return [
                'id' => $product->public_id,
                'slug' => $product->slug ?: $product->public_id,
                'name_ar' => $product->name_ar,
                'name_en' => $product->name_en,
                'model' => $product->model,
                'catalog_status' => $product->catalog_status?->value,
                'image_url' => ProductImageResolver::resolveVariant(
                    $firstMedia?->object_key ?? $product->primary_image_url,
                    'card',
                    $firstMedia?->variants
                ),
                'brand' => $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                    'slug' => $product->brand->slug,
                ] : null,
                'primary_category' => $product->primaryCategory ? [
                    'id' => $product->primaryCategory->id,
                    'name_ar' => $product->primaryCategory->name_ar,
                    'name_en' => $product->primaryCategory->name_en,
                    'slug' => $product->primaryCategory->slug,
                ] : null,
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'public_id' => $variant->public_id,
                    'gtin' => $variant->gtin,
                    'option_signature' => $variant->option_signature,
                    'canonical_sku' => $variant->canonical_sku,
                    'status' => $variant->status,
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'data' => $data,
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Merchant catalog search results retrieved successfully.',
        ]);
    }

    /**
     * Return grouped dynamic specification attributes for an assignable category.
     */
    public function categoryAttributes(Category $category, CategorySpecificationService $specService): JsonResponse
    {
        $grouped = $specService->getGroupedEffectiveAttributes($category);

        $groups = $grouped->map(function ($attributes, string $groupKey): array {
            return [
                'group_key' => $groupKey,
                'group_label' => $groupKey,
                'attributes' => $attributes->map(fn (CategoryAttribute $attr): array => [
                    'id' => $attr->id,
                    'code' => $attr->code,
                    'name_ar' => $attr->name_ar,
                    'name_en' => $attr->name_en,
                    'type' => $attr->type->value,
                    'unit' => $attr->unit,
                    'is_required' => (bool) ($attr->is_required || $attr->requirement_level === 'required'),
                    'is_filterable' => (bool) $attr->is_filterable,
                    'options_json' => $attr->options_json ?? [],
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'data' => [
                'category' => [
                    'id' => $category->id,
                    'name_ar' => $category->name_ar,
                    'name_en' => $category->name_en,
                    'is_assignable' => (bool) $category->is_assignable,
                ],
                'groups' => $groups,
            ],
            'message' => 'Category attributes retrieved successfully.',
        ]);
    }

    /**
     * List catalog proposals submitted by the merchant.
     */
    public function proposals(Request $request, Merchant $merchant): JsonResponse
    {
        $this->authorize('view', $merchant);

        $paginator = ProductMatchRequest::query()
            ->where('merchant_id', $merchant->id)
            ->with([
                'sourceProduct.brand',
                'sourceProduct.primaryCategory',
                'sourceProduct.variants',
            ])
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 20), 50));

        $data = collect($paginator->items())->map(function (ProductMatchRequest $proposal): array {
            $product = $proposal->sourceProduct;

            return [
                'id' => $proposal->public_id,
                'status' => $proposal->status,
                'review_notes' => $proposal->review_notes,
                'reviewed_at' => $proposal->reviewed_at?->toIso8601String(),
                'created_at' => $proposal->created_at?->toIso8601String(),
                'product' => $product ? [
                    'id' => $product->public_id,
                    'name_ar' => $product->name_ar,
                    'name_en' => $product->name_en,
                    'model' => $product->model,
                    'catalog_status' => $product->catalog_status?->value,
                    'brand' => $product->brand?->name,
                    'category' => $product->primaryCategory ? [
                        'id' => $product->primaryCategory->id,
                        'name_ar' => $product->primaryCategory->name_ar,
                        'name_en' => $product->primaryCategory->name_en,
                    ] : null,
                    'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                        'id' => $variant->id,
                        'public_id' => $variant->public_id,
                        'option_signature' => $variant->option_signature,
                        'gtin' => $variant->gtin,
                    ])->values()->all(),
                ] : null,
            ];
        })->values()->all();

        return response()->json([
            'data' => $data,
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Merchant catalog proposals retrieved successfully.',
        ]);
    }
}
