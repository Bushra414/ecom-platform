<?php

namespace App\Modules\Stores\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Validation\ValidationException;

class StoreCategoryEligibilityService
{
    public function __construct(
        protected CategoryHierarchyService $hierarchyService
    ) {}

    /**
     * Get all permitted category IDs for a store type, respecting branch-aware inclusion.
     *
     * @return array<int>
     */
    public function getPermittedCategoryIdsForStoreType(StoreType $storeType): array
    {
        $pivotRows = $storeType->categories()
            ->withPivot('include_descendants')
            ->get();

        if ($pivotRows->isEmpty()) {
            return [];
        }

        $allPermitted = [];

        foreach ($pivotRows as $cat) {
            $includeDescendants = (bool) ($cat->pivot->include_descendants ?? true);

            if ($includeDescendants) {
                $descendantIds = $this->hierarchyService->getDescendantCategoryIds($cat->id, true);
                $allPermitted = array_merge($allPermitted, $descendantIds);
            } else {
                $allPermitted[] = (int) $cat->id;
            }
        }

        return array_values(array_unique($allPermitted));
    }

    /**
     * Get all allowed category IDs for a specific physical store.
     *
     * Strict commercial rules:
     * 1. If store has a store type:
     *    - 'preset' scope: store inherits all permitted categories from store type.
     *    - 'custom' scope: store is strictly limited to its explicit categories. If no categories are selected,
     *      returns [] (no ambiguous fallback).
     * 2. If store has no store type:
     *    - Allows whatever categories the store has configured, or empty if none.
     *
     * @return array<int>
     */
    public function getAllowedCategoryIdsForStore(Store $store): array
    {
        $storeType = $store->relationLoaded('storeType') ? $store->storeType : $store->storeType()->first();

        if ($storeType) {
            $presetIds = $this->getPermittedCategoryIdsForStoreType($storeType);

            // If scope is explicitly 'preset', store uses the store type preset directly
            if (($store->category_scope ?? 'preset') === 'preset') {
                return $presetIds;
            }

            // If scope is 'custom', store must have explicit store_categories configured
            $storeCategories = $store->relationLoaded('categories')
                ? $store->categories
                : $store->categories()->get();

            if ($storeCategories->isEmpty()) {
                return [];
            }

            $selectedBaseIds = $storeCategories->pluck('id')->map(fn ($id) => (int) $id)->all();
            $expandedStoreIds = [];

            foreach ($selectedBaseIds as $catId) {
                $descendants = $this->hierarchyService->getDescendantCategoryIds($catId, true);
                $expandedStoreIds = array_merge($expandedStoreIds, $descendants);
            }

            $expandedStoreIds = array_values(array_unique($expandedStoreIds));

            // Strictly bounded by the store type's preset
            return array_values(array_intersect($expandedStoreIds, $presetIds));
        }

        // Store with no store type
        $storeCategories = $store->relationLoaded('categories')
            ? $store->categories
            : $store->categories()->get();

        if ($storeCategories->isEmpty()) {
            $defaultType = StoreType::where('slug', 'mobiles-computers')->first();
            if ($defaultType) {
                return $this->getPermittedCategoryIdsForStoreType($defaultType);
            }

            return Category::where('is_active', true)->pluck('id')->all();
        }

        $allIds = [];
        foreach ($storeCategories->pluck('id')->all() as $catId) {
            $descendants = $this->hierarchyService->getDescendantCategoryIds((int) $catId, true);
            $allIds = array_merge($allIds, $descendants);
        }

        return array_values(array_unique($allIds));
    }

    /**
     * Check if a category is allowed for a store.
     */
    public function isCategoryAllowedForStore(Store $store, int|Category|null $category): bool
    {
        if (! $category) {
            return false;
        }

        $categoryId = $category instanceof Category ? $category->id : (int) $category;
        $allowedIds = $this->getAllowedCategoryIdsForStore($store);

        return in_array($categoryId, $allowedIds, true);
    }

    /**
     * Validate product category eligibility and throw ValidationException if forbidden.
     *
     * @throws ValidationException
     */
    public function validateProductEligibility(Store $store, int|Category $category): void
    {
        if (! $this->isCategoryAllowedForStore($store, $category)) {
            throw ValidationException::withMessages([
                'primary_category_id' => [__('نوع متجرك لا يسمح بإضافة أو إدراج منتجات ضمن هذا القسم أو التصنيف.')],
            ]);
        }
    }
}
