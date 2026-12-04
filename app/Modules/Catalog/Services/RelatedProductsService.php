<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Enums\ListingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RelatedProductsService
{
    /**
     * Get similar products (alternatives) for the given product.
     *
     * @return Collection<int, Product>
     */
    public function getSimilarProducts(Product $product, int $limit = 4): Collection
    {
        $query = $this->activeCatalogQuery($product->id);

        if ($product->primary_category_id) {
            $query->where('primary_category_id', $product->primary_category_id);
        }

        $results = $query->take($limit)->get();

        // If not enough products in the same subcategory, fall back to sibling subcategories
        if ($results->count() < $limit && $product->primaryCategory?->parent_id) {
            $parentCatId = $product->primaryCategory->parent_id;
            $existingIds = $results->pluck('id')->push($product->id)->all();

            $fallback = $this->activeCatalogQuery($product->id)
                ->whereNotIn('id', $existingIds)
                ->whereHas('primaryCategory', fn (Builder $cq) => $cq->where('parent_id', $parentCatId))
                ->take($limit - $results->count())
                ->get();

            $results = $results->merge($fallback);
        }

        return $results;
    }

    /**
     * Get related accessories / complementary add-ons for the given product.
     *
     * @return Collection<int, Product>
     */
    public function getRelatedAccessories(Product $product, int $limit = 4): Collection
    {
        $catSlug = $product->primaryCategory?->slug ?? '';
        $parentCatSlug = $product->primaryCategory?->parent?->slug ?? '';

        $accessoryCategorySlugs = match (true) {
            str_contains($catSlug, 'gaming') || str_contains($parentCatSlug, 'gaming') => [
                'gaming-consoles', 'accessories', 'pc-accessories', 'audio-headphones',
            ],
            str_contains($catSlug, 'tv') || str_contains($catSlug, 'television')
                || str_contains($parentCatSlug, 'tv') || str_contains($parentCatSlug, 'television') => [
                    'audio-headphones', 'accessories', 'gaming-consoles',
                ],
            str_contains($catSlug, 'mobile') || str_contains($catSlug, 'phone') || str_contains($catSlug, 'smartphone') => [
                'accessories', 'power-banks', 'audio-headphones', 'smartwatches',
            ],
            str_contains($catSlug, 'laptop') || str_contains($catSlug, 'computer') => [
                'pc-accessories', 'accessories', 'audio-headphones',
            ],
            default => ['accessories', 'pc-accessories', 'audio-headphones', 'power-banks'],
        };

        $results = $this->activeCatalogQuery($product->id)
            ->whereHas('primaryCategory', fn (Builder $cq) => $cq->whereIn('slug', $accessoryCategorySlugs))
            ->take($limit)
            ->get();

        if ($results->isEmpty()) {
            $results = $this->activeCatalogQuery($product->id)
                ->whereHas('primaryCategory', fn (Builder $cq) => $cq->where('slug', 'like', '%accessor%'))
                ->take($limit)
                ->get();
        }

        return $results;
    }

    /**
     * Base query for active catalog products that have at least one active listing.
     */
    private function activeCatalogQuery(int $excludeProductId): Builder
    {
        return Product::query()
            ->where('id', '!=', $excludeProductId)
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('variants.listings', fn (Builder $lq) => $lq->where('status', ListingStatus::Active))
            ->with([
                'brand',
                'primaryCategory',
                'variants.listings' => function ($lq): void {
                    $lq->where('status', ListingStatus::Active)
                        ->with(['store.market', 'media']);
                },
            ]);
    }
}
