<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SearchCatalog
{
    /**
     * Search the canonical catalog by name, model, brand, or barcode/GTIN.
     */
    public function execute(?string $query = null, ?int $categoryId = null, ?int $brandId = null, int $perPage = 15): LengthAwarePaginator
    {
        $q = trim((string) $query);

        return Product::query()
            ->with(['brand', 'primaryCategory', 'variants'])
            ->where('catalog_status', CatalogStatus::Active)
            ->when($categoryId, fn ($builder) => $builder->where('primary_category_id', $categoryId))
            ->when($brandId, fn ($builder) => $builder->where('brand_id', $brandId))
            ->when(! empty($q), function ($builder) use ($q): void {
                $builder->where(function ($nested) use ($q): void {
                    $nested->where('name_ar', 'LIKE', "%{$q}%")
                        ->orWhere('name_en', 'LIKE', "%{$q}%")
                        ->orWhere('model', 'LIKE', "%{$q}%")
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'LIKE', "%{$q}%"))
                        ->orWhereHas('variants', fn ($v) => $v->where('gtin', $q)->orWhere('canonical_sku', 'LIKE', "%{$q}%"));
                });
            })
            ->latest()
            ->paginate($perPage);
    }
}
