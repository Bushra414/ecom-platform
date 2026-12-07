<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryHierarchyService
{
    /**
     * Local in-memory cache for resolved descendant IDs.
     *
     * @var array<int, array<int>>
     */
    protected array $descendantCache = [];

    /**
     * Local in-memory cache for ancestor paths.
     *
     * @var array<int, Collection<int, Category>>
     */
    protected array $ancestorCache = [];

    /**
     * Get all descendant category IDs (recursive to any depth).
     *
     * @return array<int>
     */
    public function getDescendantCategoryIds(int|Category $category, bool $includeSelf = true): array
    {
        $categoryId = $category instanceof Category ? $category->id : (int) $category;

        if (isset($this->descendantCache[$categoryId])) {
            $ids = $this->descendantCache[$categoryId];

            return $includeSelf ? $ids : array_values(array_diff($ids, [$categoryId]));
        }

        $allDescendants = [$categoryId];
        $currentParentIds = [$categoryId];

        while (! empty($currentParentIds)) {
            $childIds = Category::whereIn('parent_id', $currentParentIds)
                ->whereNotIn('id', $allDescendants)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($childIds)) {
                break;
            }

            $allDescendants = array_merge($allDescendants, $childIds);
            $currentParentIds = $childIds;
        }

        $allDescendants = array_values(array_unique($allDescendants));
        $this->descendantCache[$categoryId] = $allDescendants;

        return $includeSelf ? $allDescendants : array_values(array_diff($allDescendants, [$categoryId]));
    }

    /**
     * Get ancestors from root down to immediate parent.
     *
     * @return Collection<int, Category>
     */
    public function getAncestorCategories(int|Category $category): Collection
    {
        $cat = $category instanceof Category ? $category : Category::find($category);
        if (! $cat) {
            return new Collection;
        }

        if (isset($this->ancestorCache[$cat->id])) {
            return $this->ancestorCache[$cat->id];
        }

        $ancestors = collect();
        $current = $cat;

        while ($current->parent_id) {
            $parent = $current->parent ?? Category::find($current->parent_id);
            if (! $parent) {
                break;
            }
            // Cycle guard
            if ($ancestors->contains('id', $parent->id) || $parent->id === $cat->id) {
                break;
            }
            $ancestors->prepend($parent);
            $current = $parent;
        }

        $this->ancestorCache[$cat->id] = new Collection($ancestors->values()->all());

        return $this->ancestorCache[$cat->id];
    }

    /**
     * Get breadcrumb path for a category (from root to the category itself).
     *
     * @return array<array{id: int, name: string, name_en: string, name_ar: string, slug: string}>
     */
    public function getBreadcrumbs(int|Category $category): array
    {
        $cat = $category instanceof Category ? $category : Category::find($category);
        if (! $cat) {
            return [];
        }

        $ancestors = $this->getAncestorCategories($cat);
        $crumbs = [];

        foreach ($ancestors as $ancestor) {
            $crumbs[] = [
                'id' => $ancestor->id,
                'name' => $ancestor->name,
                'name_en' => $ancestor->name_en,
                'name_ar' => $ancestor->name_ar,
                'slug' => $ancestor->slug,
            ];
        }

        $crumbs[] = [
            'id' => $cat->id,
            'name' => $cat->name,
            'name_en' => $cat->name_en,
            'name_ar' => $cat->name_ar,
            'slug' => $cat->slug,
        ];

        return $crumbs;
    }

    /**
     * Get the full category tree formatted for nested navigation or select components.
     *
     * @return Collection<int, Category>
     */
    public function getCategoryTree(?int $rootId = null, bool $onlyActive = true): Collection
    {
        $cacheKey = "category_tree_root_{$rootId}_active_{$onlyActive}";

        return Cache::remember($cacheKey, 3600, function () use ($rootId, $onlyActive) {
            $query = Category::query()
                ->when($onlyActive, fn ($q) => $q->where('is_active', true))
                ->orderBy('sort_order')
                ->orderBy('name_en');

            if ($rootId) {
                $query->where('id', $rootId);
            } else {
                $query->whereNull('parent_id');
            }

            return $query->with(['children' => function ($cq) use ($onlyActive): void {
                $cq->when($onlyActive, fn ($q) => $q->where('is_active', true))
                    ->orderBy('sort_order')
                    ->orderBy('name_en')
                    ->with(['children' => function ($ccq) use ($onlyActive): void {
                        $ccq->when($onlyActive, fn ($q) => $q->where('is_active', true))
                            ->orderBy('sort_order')
                            ->orderBy('name_en')
                            ->with(['children' => function ($cccq) use ($onlyActive): void {
                                $cccq->when($onlyActive, fn ($q) => $q->where('is_active', true))
                                    ->orderBy('sort_order')
                                    ->orderBy('name_en');
                            }]);
                    }]);
            }])->get();
        });
    }

    /**
     * Build an allowed category tree filtered to a specific set of allowed category IDs.
     *
     * @param  array<int>  $allowedIds
     * @return Collection<int, Category>
     */
    public function getAllowedCategoryTree(array $allowedIds, bool $onlyActive = true): Collection
    {
        if (empty($allowedIds)) {
            return new Collection;
        }

        $allCategories = Category::query()
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();

        // Map each category to whether it or any of its descendants is allowed
        $allowedMap = [];
        foreach ($allCategories as $cat) {
            $descendants = $this->getDescendantCategoryIds($cat->id, true);
            $hasAllowed = ! empty(array_intersect($descendants, $allowedIds));
            $allowedMap[$cat->id] = $hasAllowed;
        }

        $filtered = $allCategories->filter(fn ($cat) => $allowedMap[$cat->id] ?? false);
        $byParent = $filtered->groupBy('parent_id');

        $attachChildren = function ($parents) use (&$attachChildren, $byParent): void {
            foreach ($parents as $parent) {
                $children = $byParent->get($parent->id, collect());
                $parent->setRelation('children', $children);
                if ($children->isNotEmpty()) {
                    $attachChildren($children);
                }
            }
        };

        $roots = $filtered->whereNull('parent_id')->values();
        $attachChildren($roots);

        return new Collection($roots->all());
    }

    /**
     * Flatten a category tree into an indexed list with breadcrumbs and assignability for selector UI.
     *
     * @param  Collection<int, Category>  $categoriesTree
     * @return array<int, array{id: int, slug: string, name: string, name_en: string, name_ar: string, is_assignable: bool, parent_id: ?int, breadcrumbs: array, breadcrumb_text: string, has_children: bool}>
     */
    public function flattenTreeForSelector(Collection $categoriesTree): array
    {
        $flattened = [];

        $traverse = function ($categories) use (&$traverse, &$flattened): void {
            foreach ($categories as $cat) {
                $crumbs = $this->getBreadcrumbs($cat);
                $names = array_column($crumbs, 'name');

                $flattened[] = [
                    'id' => $cat->id,
                    'slug' => $cat->slug,
                    'name' => $cat->name,
                    'name_en' => $cat->name_en,
                    'name_ar' => $cat->name_ar,
                    'depth' => max(0, count($crumbs) - 1),
                    'is_assignable' => (bool) $cat->is_assignable,
                    'parent_id' => $cat->parent_id,
                    'breadcrumbs' => $crumbs,
                    'breadcrumb_text' => implode(' > ', $names),
                    'has_children' => $cat->children->isNotEmpty(),
                ];

                if ($cat->children->isNotEmpty()) {
                    $traverse($cat->children);
                }
            }
        };

        $traverse($categoriesTree);

        return $flattened;
    }

    /**
     * Resolve effective attributes for a category with multi-level inheritance and child overriding.
     *
     * Attributes are inherited down the ancestor hierarchy (Root -> Group -> Subcategory -> Leaf).
     * If a descendant defines an attribute with the same `code`, the descendant's definition overrides
     * the ancestor's definition. Inactive attributes are omitted.
     *
     * @return Collection<int, CategoryAttribute>
     */
    public function getEffectiveAttributes(Category $category): Collection
    {
        $ancestors = $this->getAncestorCategories($category);
        $hierarchyCategories = $ancestors->concat([$category]);

        /** @var array<string, CategoryAttribute> $attributeMap */
        $attributeMap = [];

        foreach ($hierarchyCategories as $cat) {
            $catAttrs = CategoryAttribute::where('category_id', $cat->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            foreach ($catAttrs as $attr) {
                // If already defined by an ancestor, child override takes precedence
                $attributeMap[$attr->code] = $attr;
            }
        }

        $sorted = collect(array_values($attributeMap))->sortBy('sort_order')->values();

        return new Collection($sorted->all());
    }

    /**
     * Validate that proposed parent does not create a circular dependency.
     */
    public function validateNoCycle(int $categoryId, ?int $proposedParentId): bool
    {
        if ($proposedParentId === null) {
            return true;
        }

        if ($categoryId === $proposedParentId) {
            return false;
        }

        // The proposed parent cannot be one of the category's descendants
        $descendants = $this->getDescendantCategoryIds($categoryId, false);

        return ! in_array($proposedParentId, $descendants, true);
    }

    /**
     * Resolve the default assignable category for the given store (or global fallback).
     */
    public function resolveDefaultCategoryForStore(?Store $activeStore): ?Category
    {
        if ($activeStore !== null) {
            $cat = $activeStore->categories()->wherePivot('is_primary', true)->where('is_assignable', true)->first();
            if ($cat !== null) {
                return $cat;
            }

            $storeType = $activeStore->storeType ?: StoreType::where('slug', 'mobiles-computers')->first();
            if ($storeType !== null) {
                $preferred = $storeType->categories()
                    ->whereIn('slug', ['smartphones', 'mobile-phones'])
                    ->where('is_assignable', true)
                    ->orderByRaw("CASE WHEN slug = 'smartphones' THEN 1 WHEN slug = 'mobile-phones' THEN 2 ELSE 3 END")
                    ->first();
                if ($preferred !== null) {
                    return $preferred;
                }

                $subcat = $storeType->categories()
                    ->where('is_assignable', true)
                    ->orderBy('sort_order')
                    ->first();
                if ($subcat !== null) {
                    return $subcat;
                }
            }

            $allowedIds = $activeStore->getAllowedCategoryIds();
            if (! empty($allowedIds)) {
                $firstAssignable = Category::whereIn('id', $allowedIds)->where('is_assignable', true)->first();
                if ($firstAssignable !== null) {
                    return $firstAssignable;
                }
            }
        }

        return Category::where('slug', 'smartphones')->where('is_assignable', true)->first()
            ?? Category::where('slug', 'mobile-phones')->where('is_assignable', true)->first()
            ?? Category::where('is_assignable', true)->first();
    }

    /**
     * Clear all cached category trees and paths.
     */
    public function clearCache(): void
    {
        $this->descendantCache = [];
        $this->ancestorCache = [];
        Cache::forget('category_tree:all');
        Cache::forget('category_tree:active');
        Cache::forget('category_tree:nav');
        Cache::forget('categories:active:ids_tree');
        Cache::forget('api_categories_tree');
        Cache::forget('api_categories_flat');
        Cache::forget('store_catalog:all_categories');
        Cache::forget('mobile_home_feed');
        Cache::forget('mobile_home_feed:ar');
        Cache::forget('mobile_home_feed:en');
    }
}
