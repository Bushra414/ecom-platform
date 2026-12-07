<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class SearchCatalog
{
    /**
     * Search the canonical catalog by name, model, brand, or barcode/GTIN.
     */
    public function execute(
        ?string $query = null,
        ?int $categoryId = null,
        ?int $brandId = null,
        int $perPage = 15,
        ?string $categorySlug = null,
        ?string $sort = null,
        bool $inStockOnly = false,
        ?string $brand = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        ?string $condition = null
    ): LengthAwarePaginator {
        $q = trim((string) $query);
        $brandFilter = trim((string) $brand);
        $conditionFilter = trim((string) $condition);
        $categoryIds = $this->resolveCategoryIds($categoryId, $categorySlug);

        $minPriceSub = Listing::query()
            ->selectRaw('MIN(listings.price)')
            ->join('product_variants', 'product_variants.id', '=', 'listings.product_variant_id')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('listings.status', ListingStatus::Active->value)
            ->where('listings.visibility', ListingVisibility::Public->value);

        return Product::query()
            ->with([
                'brand',
                'primaryCategory.parent',
                'variants.listings' => function ($listingQuery): void {
                    $listingQuery
                        ->where('status', ListingStatus::Active)
                        ->where('visibility', ListingVisibility::Public)
                        ->whereHas('store', function ($storeQuery): void {
                            $storeQuery
                                ->where('status', StoreStatus::Active)
                                ->where('verification_status', StoreVerificationStatus::Verified);
                        })
                        ->with(['store.market', 'media', 'discounts']);
                },
            ])
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('variants.listings', function ($listingQuery) use ($inStockOnly, $minPrice, $maxPrice, $conditionFilter): void {
                $listingQuery
                    ->where('status', ListingStatus::Active)
                    ->where('visibility', ListingVisibility::Public)
                    ->when($inStockOnly, fn ($lq) => $lq->where('stock_quantity', '>', 0))
                    ->when($minPrice !== null, fn ($lq) => $lq->where('price', '>=', $minPrice))
                    ->when($maxPrice !== null, fn ($lq) => $lq->where('price', '<=', $maxPrice))
                    ->when($conditionFilter !== '', fn ($lq) => $lq->where('condition', $conditionFilter))
                    ->whereHas('store', function ($storeQuery): void {
                        $storeQuery
                            ->where('status', StoreStatus::Active)
                            ->where('verification_status', StoreVerificationStatus::Verified);
                    });
            })
            ->when($categoryIds !== null, function ($builder) use ($categoryIds): void {
                if ($categoryIds === []) {
                    $builder->whereRaw('1 = 0');

                    return;
                }

                $builder->whereIn('primary_category_id', $categoryIds);
            })
            ->when($brandId, fn ($builder) => $builder->where('brand_id', $brandId))
            ->when($brandFilter !== '', function ($builder) use ($brandFilter): void {
                $builder->whereHas('brand', function ($bq) use ($brandFilter): void {
                    $bq->where('slug', $brandFilter)->orWhere('name', $brandFilter);
                });
            })
            ->when(! empty($q), function ($builder) use ($q): void {
                $builder->where(function ($nested) use ($q): void {
                    $nested->where('name_ar', 'LIKE', "%{$q}%")
                        ->orWhere('name_en', 'LIKE', "%{$q}%")
                        ->orWhere('model', 'LIKE', "%{$q}%")
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'LIKE', "%{$q}%"))
                        ->orWhereHas('variants', fn ($v) => $v->where('gtin', $q)->orWhere('canonical_sku', 'LIKE', "%{$q}%"));
                });
            })
            ->when($sort === 'price_asc', fn ($builder) => $builder->orderBy($minPriceSub, 'asc'))
            ->when($sort === 'price_desc', fn ($builder) => $builder->orderBy($minPriceSub, 'desc'))
            ->when(! in_array($sort, ['price_asc', 'price_desc'], true), fn ($builder) => $builder->latest())
            ->paginate($perPage);
    }

    /**
     * Resolve target category IDs including all active descendant subcategories.
     *
     * @return array<int, int>|null
     */
    public function resolveCategoryIds(?int $categoryId, ?string $categorySlug): ?array
    {
        if ($categoryId === null && ($categorySlug === null || $categorySlug === '')) {
            return null;
        }

        $allCategories = Cache::remember('categories:active:ids_tree', 3600, fn (): array => Category::query()
            ->where('is_active', true)
            ->get(['id', 'parent_id', 'slug'])
            ->map(fn (Category $cat): array => [
                'id' => $cat->id,
                'parent_id' => $cat->parent_id,
                'slug' => $cat->slug,
            ])
            ->all()
        );

        $categoriesCollection = collect($allCategories);
        $root = $categoryId !== null
            ? $categoriesCollection->firstWhere('id', $categoryId)
            : $categoriesCollection->firstWhere('slug', $categorySlug);

        if (! $root) {
            return [];
        }

        $childrenByParent = $categoriesCollection->groupBy('parent_id');
        $ids = [];
        $queue = [$root['id']];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            if (isset($ids[$currentId])) {
                continue;
            }
            $ids[$currentId] = true;

            foreach ($childrenByParent->get($currentId, collect()) as $child) {
                $queue[] = $child['id'];
            }
        }

        return array_keys($ids);
    }
}
