<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Actions\SearchCatalog;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Http\Resources\BrandResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use Illuminate\Support\Facades\Cache;

class CatalogMetadataService
{
    public function __construct(
        private readonly SearchCatalog $searchCatalog,
    ) {}

    /**
     * Resolve cached category context, siblings, and available brands for catalog search responses.
     *
     * @return array<string, mixed>
     */
    public function forSearchCategory(?int $categoryId, ?string $categorySlug): array
    {
        if ($categoryId === null && ($categorySlug === null || $categorySlug === '')) {
            return [];
        }

        $targetCategory = Category::query()
            ->where('is_active', true)
            ->with('parent')
            ->when(
                $categoryId !== null,
                fn ($q) => $q->where('id', $categoryId),
                fn ($q) => $q->where('slug', $categorySlug)
            )
            ->first();

        if ($targetCategory === null) {
            return [];
        }

        $cacheKey = 'catalog_search_meta:'.$targetCategory->id;

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($targetCategory): array {
            $parentId = $targetCategory->parent_id !== null
                ? $targetCategory->parent_id
                : $targetCategory->id;

            $siblings = Category::query()
                ->where('is_active', true)
                ->where('parent_id', $parentId)
                ->orderBy('sort_order')
                ->get();

            $categoryIds = $this->searchCatalog->resolveCategoryIds($targetCategory->id, null) ?? [];
            $availableBrands = empty($categoryIds)
                ? collect()
                : Brand::query()
                    ->whereHas('products', fn ($pq) => $pq
                        ->where('catalog_status', CatalogStatus::Active)
                        ->whereIn('primary_category_id', $categoryIds))
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug']);

            return [
                'category' => (new CategoryResource($targetCategory))->resolve(),
                'parent_category' => $targetCategory->parent
                    ? (new CategoryResource($targetCategory->parent))->resolve()
                    : null,
                'siblings' => CategoryResource::collection($siblings)->resolve(),
                'brands' => BrandResource::collection($availableBrands)->resolve(),
            ];
        });
    }
}
