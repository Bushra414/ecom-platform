<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\Testing\LegacyStoreCatalogFallback;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StoreCatalogService
{
    /**
     * Category visual metadata dictionary.
     *
     * @var array<string, string>
     */
    protected array $categoryIcons = [
        'electronics' => 'devices',
        'home-appliances' => 'kitchen',
        'fashion-clothing' => 'apparel',
        'mens-clothing' => 'checkroom',
        'womens-clothing' => 'styler',
        'kids-clothing' => 'child_care',
        'mobile-phones' => 'smartphone',
        'smartphones' => 'smartphone',
        'accessories' => 'cable',
        'laptops-computers' => 'laptop_mac',
        'audio-headphones' => 'headphones',
        'gaming-consoles' => 'sports_esports',
        'televisions' => 'tv',
        'smart-tvs' => 'tv',
        'washing-machines' => 'local_laundry_service',
        'kitchen-appliances' => 'microwave',
        'refrigerators' => 'kitchen',
        'large-appliances' => 'countertops',
        'air-conditioners' => 'mode_fan',
    ];

    /**
     * Fallback images for department and subcategories.
     *
     * @var array<string, string>
     */
    protected array $categoryImages = [
        'electronics' => 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=800&auto=format&fit=crop&q=80',
        'home-appliances' => 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?w=800&auto=format&fit=crop&q=80',
        'fashion-clothing' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&auto=format&fit=crop&q=80',
        'mens-clothing' => 'https://images.unsplash.com/photo-1617137968427-85924c800a22?w=800&auto=format&fit=crop&q=80',
        'womens-clothing' => 'https://images.unsplash.com/photo-1483985988635-7672837f51b9?w=800&auto=format&fit=crop&q=80',
        'kids-clothing' => 'https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?w=800&auto=format&fit=crop&q=80',
        'mobile-phones' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02543?w=600&auto=format&fit=crop&q=80',
        'smartphones' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02543?w=600&auto=format&fit=crop&q=80',
        'accessories' => 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=600&auto=format&fit=crop&q=80',
        'laptops-computers' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=600&auto=format&fit=crop&q=80',
        'audio-headphones' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80',
        'gaming-consoles' => 'https://images.unsplash.com/photo-1486401899868-0e435ed85128?w=600&auto=format&fit=crop&q=80',
        'televisions' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=600&auto=format&fit=crop&q=80',
        'smart-tvs' => 'https://images.unsplash.com/photo-1593784991095-a205069470b6?w=600&auto=format&fit=crop&q=80',
        'washing-machines' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?w=600&auto=format&fit=crop&q=80',
        'kitchen-appliances' => 'https://images.unsplash.com/photo-1574269909862-7e1d70bb8078?w=600&auto=format&fit=crop&q=80',
        'refrigerators' => 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=600&auto=format&fit=crop&q=80',
        'large-appliances' => 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=600&auto=format&fit=crop&q=80',
        'air-conditioners' => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?w=800&auto=format&fit=crop&q=80',
    ];

    /**
     * Fallback promotional deals per department.
     *
     * @var array<string, array{en: string, ar: string}>
     */
    protected array $categoryDeals = [
        'electronics' => [
            'en' => 'Save up to 35% on Apple, Samsung & Anker',
            'ar' => 'وفّر حتى 35% على منتجات أبل وسامسونج وأنكر',
        ],
        'home-appliances' => [
            'en' => 'Up to 30% off on Smart TVs, Kitchen Gear & Home Care',
            'ar' => 'خصومات تصل إلى 30% على الشاشات الذكية ومعدات المطبخ',
        ],
        'fashion-clothing' => [
            'en' => 'Official Egyptian cotton & apparel collections',
            'ar' => 'تشكيلات القطن والملابس المصرية المعتمدة',
        ],
    ];

    /**
     * Resolve icon name for category slug.
     */
    public function resolveCategoryIcon(string $slug): string
    {
        return $this->categoryIcons[$slug] ?? 'category';
    }

    /**
     * Resolve fallback image URL for category slug.
     */
    public function resolveCategoryFallbackImage(string $slug): string
    {
        return $this->categoryImages[$slug] ?? 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=800&auto=format&fit=crop&q=80';
    }

    /**
     * Get all primary department categories with their subcategories and stats.
     * Queries database categories and calculates real active product counts.
     * Falls back to static seed data only when categories table is empty.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAllCategories(): array
    {
        if (! Schema::hasTable('categories')) {
            return app()->environment('testing', 'local') ? (new LegacyStoreCatalogFallback)->getStaticCategories() : [];
        }

        $rootCategories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->with(['children' => fn ($cq) => $cq->where('is_active', true)->orderBy('sort_order')])->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        if ($rootCategories->isEmpty()) {
            return app()->environment('testing', 'local') ? (new LegacyStoreCatalogFallback)->getStaticCategories() : [];
        }

        $hierarchyService = app(CategoryHierarchyService::class);
        $result = [];

        foreach ($rootCategories as $cat) {
            $subcategories = [];
            $rootDescendantIds = $hierarchyService->getDescendantCategoryIds($cat->id, true);

            foreach ($cat->children as $child) {
                if (! $child->is_active || ! $child->is_nav_visible) {
                    continue;
                }

                if ($child->is_assignable || $child->children->isEmpty()) {
                    $childDescendantIds = $hierarchyService->getDescendantCategoryIds($child->id, true);
                    $childCount = Product::query()
                        ->whereIn('primary_category_id', $childDescendantIds)
                        ->where('catalog_status', CatalogStatus::Active)
                        ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                        ->count();

                    $subcategories[$child->slug] = [
                        'id' => $child->id,
                        'slug' => $child->slug,
                        'name' => $child->name_en ?: $child->name_ar,
                        'name_ar' => $child->name_ar ?: $child->name_en,
                        'item_count' => $childCount,
                        'image' => $child->image_key ? Storage::url($child->image_key) : $this->resolveCategoryFallbackImage($child->slug),
                        'icon' => $child->icon ?: $this->resolveCategoryIcon($child->slug),
                        'is_assignable' => $child->is_assignable,
                    ];
                } else {
                    // Non-assignable intermediate grouping node: surface its active, nav-visible assignable leaves
                    foreach ($child->children as $grandchild) {
                        if (! $grandchild->is_active || ! $grandchild->is_nav_visible) {
                            continue;
                        }

                        $grandchildDescendantIds = $hierarchyService->getDescendantCategoryIds($grandchild->id, true);
                        $grandchildCount = Product::query()
                            ->whereIn('primary_category_id', $grandchildDescendantIds)
                            ->where('catalog_status', CatalogStatus::Active)
                            ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                            ->count();

                        $subcategories[$grandchild->slug] = [
                            'id' => $grandchild->id,
                            'slug' => $grandchild->slug,
                            'name' => $grandchild->name_en ?: $grandchild->name_ar,
                            'name_ar' => $grandchild->name_ar ?: $grandchild->name_en,
                            'item_count' => $grandchildCount,
                            'image' => $grandchild->image_key ? Storage::url($grandchild->image_key) : $this->resolveCategoryFallbackImage($grandchild->slug),
                            'icon' => $grandchild->icon ?: $this->resolveCategoryIcon($grandchild->slug),
                            'is_assignable' => $grandchild->is_assignable,
                            'parent_slug' => $child->slug,
                        ];
                    }
                }
            }

            $totalItems = Product::query()
                ->whereIn('primary_category_id', $rootDescendantIds)
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                ->count();

            $deal = $this->categoryDeals[$cat->slug] ?? [
                'en' => 'Special offers available',
                'ar' => 'عروض مميزة متوفرة',
            ];

            $result[$cat->slug] = [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->name_en ?: $cat->name_ar,
                'name_ar' => $cat->name_ar ?: $cat->name_en,
                'icon' => $cat->icon ?: $this->resolveCategoryIcon($cat->slug),
                'image' => $cat->image_key ? Storage::url($cat->image_key) : $this->resolveCategoryFallbackImage($cat->slug),
                'item_count' => $totalItems,
                'featured_deal' => $deal['en'],
                'featured_deal_ar' => $deal['ar'],
                'subcategories' => $subcategories,
            ];
        }

        return $result;
    }

    /**
     * Get a specific category by slug.
     *
     * @return array<string, mixed>|null
     */
    public function getCategoryBySlug(string $slug): ?array
    {
        // Category alias resolution for common storefront slugs
        $resolvedSlug = match ($slug) {
            'smart-tvs', 'televisions-video' => 'televisions',
            'large-appliances', 'major-appliances' => 'home-appliances',
            'computers-computing' => 'laptops-computers',
            'gaming' => 'gaming-consoles',
            'mens-fashion' => 'mens-clothing',
            'womens-fashion' => 'womens-clothing',
            'kids-fashion', 'children-clothing', 'childrens-clothing' => 'kids-clothing',
            default => $slug,
        };

        $categories = $this->getAllCategories();

        if (isset($categories[$resolvedSlug])) {
            return $categories[$resolvedSlug];
        }

        if (isset($categories[$slug])) {
            return $categories[$slug];
        }

        // Direct DB fallback
        if (Schema::hasTable('categories')) {
            $cat = Category::where('slug', $slug)->orWhere('slug', $resolvedSlug)->first();
            if ($cat) {
                $hierarchyService = app(CategoryHierarchyService::class);
                $subcategories = [];
                $children = $cat->children()->where('is_active', true)->where('is_nav_visible', true)->with(['children' => fn ($cq) => $cq->where('is_active', true)->where('is_nav_visible', true)->orderBy('sort_order')])->orderBy('sort_order')->get();

                foreach ($children as $child) {
                    if ($child->is_assignable || $child->children->isEmpty()) {
                        $childDescendantIds = $hierarchyService->getDescendantCategoryIds($child->id, true);
                        $childCount = Product::query()
                            ->whereIn('primary_category_id', $childDescendantIds)
                            ->where('catalog_status', CatalogStatus::Active)
                            ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                            ->count();

                        $subcategories[$child->slug] = [
                            'id' => $child->id,
                            'slug' => $child->slug,
                            'name' => $child->name_en ?: $child->name_ar,
                            'name_ar' => $child->name_ar ?: $child->name_en,
                            'item_count' => $childCount,
                            'image' => $child->image_key ? Storage::url($child->image_key) : $this->resolveCategoryFallbackImage($child->slug),
                            'icon' => $child->icon ?: $this->resolveCategoryIcon($child->slug),
                            'is_assignable' => $child->is_assignable,
                        ];
                    } else {
                        foreach ($child->children as $grandchild) {
                            if (! $grandchild->is_active || ! $grandchild->is_nav_visible) {
                                continue;
                            }

                            $grandchildDescendantIds = $hierarchyService->getDescendantCategoryIds($grandchild->id, true);
                            $grandchildCount = Product::query()
                                ->whereIn('primary_category_id', $grandchildDescendantIds)
                                ->where('catalog_status', CatalogStatus::Active)
                                ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                                ->count();

                            $subcategories[$grandchild->slug] = [
                                'id' => $grandchild->id,
                                'slug' => $grandchild->slug,
                                'name' => $grandchild->name_en ?: $grandchild->name_ar,
                                'name_ar' => $grandchild->name_ar ?: $grandchild->name_en,
                                'item_count' => $grandchildCount,
                                'image' => $grandchild->image_key ? Storage::url($grandchild->image_key) : $this->resolveCategoryFallbackImage($grandchild->slug),
                                'icon' => $grandchild->icon ?: $this->resolveCategoryIcon($grandchild->slug),
                                'is_assignable' => $grandchild->is_assignable,
                                'parent_slug' => $child->slug,
                            ];
                        }
                    }
                }

                $allCatIds = $hierarchyService->getDescendantCategoryIds($cat->id, true);
                $totalCount = Product::query()
                    ->whereIn('primary_category_id', $allCatIds)
                    ->where('catalog_status', CatalogStatus::Active)
                    ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                    ->count();

                $deal = $this->categoryDeals[$cat->slug] ?? [
                    'en' => 'Official distributor deals available',
                    'ar' => 'عروض الوكيل المعتمد متوفرة',
                ];

                return [
                    'id' => $cat->id,
                    'slug' => $cat->slug,
                    'name' => $cat->name_en ?: $cat->name_ar,
                    'name_ar' => $cat->name_ar ?: $cat->name_en,
                    'icon' => $cat->icon ?: $this->resolveCategoryIcon($cat->slug),
                    'image' => $cat->image_key ? Storage::url($cat->image_key) : $this->resolveCategoryFallbackImage($cat->slug),
                    'item_count' => $totalCount,
                    'featured_deal' => $deal['en'],
                    'featured_deal_ar' => $deal['ar'],
                    'subcategories' => $subcategories,
                ];
            }
        }

        if (app()->environment('testing', 'local')) {
            $fallback = new LegacyStoreCatalogFallback;

            return $fallback->getCategoryBySlug($resolvedSlug) ?? $fallback->getCategoryBySlug($slug);
        }

        return null;
    }

    /**
     * Get a specific subcategory.
     *
     * @return array<string, mixed>|null
     */
    public function getSubcategory(string $categorySlug, string $subcategorySlug): ?array
    {
        $resolvedCatSlug = match ($categorySlug) {
            'mens-fashion' => 'mens-clothing',
            'womens-fashion' => 'womens-clothing',
            'kids-fashion', 'children-clothing', 'childrens-clothing' => 'kids-clothing',
            default => $categorySlug,
        };

        $resolvedSubSlug = match ($subcategorySlug) {
            'smart-tvs', 'televisions-video' => 'televisions',
            'large-appliances', 'major-appliances' => 'refrigerators',
            'mobile-phones' => 'smartphones',
            'tablets-accessories' => 'accessories',
            'computers-computing' => 'laptops-computers',
            'gaming' => 'gaming-consoles',
            default => $subcategorySlug,
        };

        $category = $this->getCategoryBySlug($resolvedCatSlug);
        if ($category && isset($category['subcategories'][$subcategorySlug])) {
            return $category['subcategories'][$subcategorySlug];
        }

        if ($category && isset($category['subcategories'][$resolvedSubSlug])) {
            return $category['subcategories'][$resolvedSubSlug];
        }

        // Direct DB check
        if (Schema::hasTable('categories')) {
            $sub = Category::where('slug', $resolvedSubSlug)
                ->orWhere('slug', $subcategorySlug)
                ->first();

            if ($sub) {
                $hierarchyService = app(CategoryHierarchyService::class);
                $subCatIds = $hierarchyService->getDescendantCategoryIds($sub->id, true);
                $count = Product::query()
                    ->whereIn('primary_category_id', $subCatIds)
                    ->where('catalog_status', CatalogStatus::Active)
                    ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                    ->count();

                return [
                    'id' => $sub->id,
                    'slug' => $sub->slug,
                    'name' => $sub->name_en ?: $sub->name_ar,
                    'name_ar' => $sub->name_ar ?: $sub->name_en,
                    'item_count' => $count,
                    'image' => $sub->image_key ? Storage::url($sub->image_key) : $this->resolveCategoryFallbackImage($sub->slug),
                    'icon' => $sub->icon ?: $this->resolveCategoryIcon($sub->slug),
                    'is_assignable' => $sub->is_assignable,
                ];
            }
        }

        if (app()->environment('testing', 'local')) {
            $fallback = new LegacyStoreCatalogFallback;

            return $fallback->getSubcategory($resolvedCatSlug, $resolvedSubSlug)
                ?? $fallback->getSubcategory($categorySlug, $subcategorySlug);
        }

        return null;
    }

    /**
     * Filter, sort, and paginate products.
     * Queries Eloquent models when database contains active listings.
     * Falls back to static catalog sample data in test environments.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     products: array<int, array<string, mixed>>,
     *     total: int,
     *     current_page: int,
     *     per_page: int,
     *     last_page: int,
     *     from: int,
     *     to: int
     * }
     */
    public function getProducts(array $filters = [], string $sort = 'featured', int $page = 1, int $perPage = 12): array
    {
        $hasDbProducts = false;
        if (Schema::hasTable('products') && Schema::hasTable('listings')) {
            $hasDbProducts = Product::query()
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                ->exists();
        }

        if (! $hasDbProducts) {
            if (app()->environment('testing', 'local')) {
                return (new LegacyStoreCatalogFallback)->getFilteredProducts($filters, $sort, $page, $perPage);
            }

            return [
                'products' => [],
                'total' => 0,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => 1,
                'from' => 0,
                'to' => 0,
            ];
        }

        $categorySlug = $filters['category'] ?? null;
        $subcategorySlug = $filters['subcategory'] ?? null;

        $targetCategory = null;
        if (! empty($subcategorySlug)) {
            $targetCategory = Category::where('slug', $subcategorySlug)->first();
            if (! $targetCategory && $subcategorySlug === 'tablets-accessories') {
                $targetCategory = Category::where('slug', 'accessories')->first();
            }
        }
        if (! $targetCategory && ! empty($categorySlug)) {
            $targetCategory = Category::where('slug', $categorySlug)->first();
        }

        $query = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active));

        // 1. Recursive Branch-Aware Category / Subcategory Filter
        if ($targetCategory) {
            $hierarchyService = app(CategoryHierarchyService::class);
            $targetCatIds = $hierarchyService->getDescendantCategoryIds($targetCategory->id, true);
            $query->whereIn('primary_category_id', $targetCatIds);
        }

        // 2. Search query (q)
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(function ($sq) use ($q): void {
                $sq->where('name_en', 'like', "%{$q}%")
                    ->orWhere('name_ar', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhere('description_en', 'like', "%{$q}%")
                    ->orWhere('description_ar', 'like', "%{$q}%")
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('attributeValues', function ($avq) use ($q): void {
                        $avq->whereHas('attribute', fn ($aq) => $aq->where('is_searchable', true))
                            ->where(function ($vq) use ($q): void {
                                $vq->where('value_text_en', 'like', "%{$q}%")
                                    ->orWhere('value_text_ar', 'like', "%{$q}%");
                            });
                    });
            });
        }

        // 3. Brand slug (database relationship) & Brand names
        if (! empty($filters['brand_slug'])) {
            $brandSlug = trim((string) $filters['brand_slug']);
            $query->whereHas('brand', fn ($bq) => $bq->where('slug', $brandSlug));
        }

        if (! empty($filters['brands'])) {
            $brands = is_array($filters['brands']) ? $filters['brands'] : explode(',', (string) $filters['brands']);
            $brands = array_filter(array_map('trim', $brands));
            if (! empty($brands)) {
                $query->whereHas('brand', fn ($bq) => $bq->whereIn('name', $brands));
            }
        }

        // 4. Min / Max Price
        if (! empty($filters['min_price'])) {
            $min = (float) $filters['min_price'];
            $query->whereHas('variants.listings', function ($lq) use ($min): void {
                $lq->where('status', ListingStatus::Active)->where('price', '>=', $min);
            });
        }
        if (! empty($filters['max_price'])) {
            $max = (float) $filters['max_price'];
            $query->whereHas('variants.listings', function ($lq) use ($max): void {
                $lq->where('status', ListingStatus::Active)->where('price', '<=', $max);
            });
        }

        // 5. In Stock
        if (! empty($filters['in_stock'])) {
            $query->whereHas('variants.listings', function ($lq): void {
                $lq->where('status', ListingStatus::Active)->where('stock_quantity', '>', 0);
            });
        }

        // 6. Condition
        if (! empty($filters['condition'])) {
            $cond = $filters['condition'];
            $query->whereHas('variants.listings', function ($lq) use ($cond): void {
                $lq->where('status', ListingStatus::Active)->where('condition', $cond);
            });
        }

        // 7. Warranty
        if (! empty($filters['warranty'])) {
            $warr = $filters['warranty'];
            $query->whereHas('variants.listings.warranty', function ($wq) use ($warr): void {
                $wq->where('warranty_type', $warr);
            });
        }

        // 8. Dynamic Category Attributes
        if (! empty($filters['attrs']) && is_array($filters['attrs'])) {
            foreach ($filters['attrs'] as $attrCode => $attrVal) {
                if ($attrVal === null || $attrVal === '') {
                    continue;
                }
                $valArray = is_array($attrVal) ? $attrVal : explode(',', (string) $attrVal);
                $valArray = array_filter(array_map('trim', $valArray));
                if (empty($valArray)) {
                    continue;
                }

                $query->whereHas('attributeValues', function ($avq) use ($attrCode, $valArray): void {
                    $avq->whereHas('attribute', fn ($aq) => $aq->where('code', $attrCode))
                        ->where(function ($vsq) use ($valArray): void {
                            $vsq->whereIn('value_text_en', $valArray)
                                ->orWhereIn('value_text_ar', $valArray)
                                ->orWhereIn('value_number', $valArray);

                            $boolVals = [];
                            foreach ($valArray as $val) {
                                if ($val === '1' || strtolower($val) === 'true') {
                                    $boolVals[] = true;
                                } elseif ($val === '0' || strtolower($val) === 'false') {
                                    $boolVals[] = false;
                                }
                            }
                            if (! empty($boolVals)) {
                                $vsq->orWhereIn('value_boolean', $boolVals);
                            }

                            foreach ($valArray as $val) {
                                $vsq->orWhereJsonContains('value_json', $val);
                            }
                        });
                });
            }
        }

        // 9. Subcategories Filter within branch
        if (! empty($filters['subcategories'])) {
            $subCatSlugs = is_array($filters['subcategories']) ? $filters['subcategories'] : explode(',', (string) $filters['subcategories']);
            $subCatSlugs = array_filter(array_map('trim', $subCatSlugs));
            if (! empty($subCatSlugs)) {
                $subCats = Category::whereIn('slug', $subCatSlugs)->get();
                $allSubCatDescendants = [];
                $hierarchyService = app(CategoryHierarchyService::class);
                foreach ($subCats as $subCat) {
                    $allSubCatDescendants = array_merge($allSubCatDescendants, $hierarchyService->getDescendantCategoryIds($subCat->id, true));
                }
                if (! empty($allSubCatDescendants)) {
                    $query->whereIn('primary_category_id', array_unique($allSubCatDescendants));
                }
            }
        }

        // 10. Stores Filter
        if (! empty($filters['stores'])) {
            $stores = is_array($filters['stores']) ? $filters['stores'] : explode(',', (string) $filters['stores']);
            $stores = array_filter(array_map('trim', $stores));
            if (! empty($stores)) {
                $query->whereHas('variants.listings.store', function ($sq) use ($stores): void {
                    $sq->whereIn('slug', $stores)->orWhereIn('id', $stores);
                });
            }
        }

        // 11. Markets / Districts Filter
        if (! empty($filters['markets'])) {
            $markets = is_array($filters['markets']) ? $filters['markets'] : explode(',', (string) $filters['markets']);
            $markets = array_filter(array_map('trim', $markets));
            if (! empty($markets)) {
                $query->whereHas('variants.listings.store.market', function ($mq) use ($markets): void {
                    $mq->whereIn('slug', $markets)->orWhereIn('id', $markets);
                });
            }
        }

        // Sorting
        $minPriceSubquery = Listing::query()
            ->selectRaw('MIN(price)')
            ->join('product_variants', 'listings.product_variant_id', '=', 'product_variants.id')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('listings.status', ListingStatus::Active->value);

        $maxPriceSubquery = Listing::query()
            ->selectRaw('MAX(price)')
            ->join('product_variants', 'listings.product_variant_id', '=', 'product_variants.id')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('listings.status', ListingStatus::Active->value);

        $salesSubquery = null;
        if (Schema::hasTable('suborder_items')) {
            $salesSubquery = Listing::query()
                ->selectRaw('COALESCE(SUM(suborder_items.quantity), 0)')
                ->join('product_variants', 'listings.product_variant_id', '=', 'product_variants.id')
                ->leftJoin('suborder_items', 'listings.id', '=', 'suborder_items.listing_id')
                ->whereColumn('product_variants.product_id', 'products.id')
                ->where('listings.status', ListingStatus::Active->value);
        }

        switch ($sort) {
            case 'relevance':
                if (! empty($filters['q'])) {
                    $qTerm = trim((string) $filters['q']);
                    $likePrefix = $qTerm.'%';
                    $likeSub = '%'.$qTerm.'%';
                    $query->select('products.*')->selectRaw(
                        '(CASE
                            WHEN LOWER(products.name_en) = LOWER(?) OR LOWER(products.name_ar) = LOWER(?) OR LOWER(COALESCE(products.model, "")) = LOWER(?) THEN 100
                            WHEN EXISTS (SELECT 1 FROM brands WHERE brands.id = products.brand_id AND LOWER(brands.name) = LOWER(?)) THEN 75
                            WHEN products.name_en LIKE ? OR products.name_ar LIKE ? OR products.model LIKE ? THEN 50
                            WHEN EXISTS (SELECT 1 FROM brands WHERE brands.id = products.brand_id AND brands.name LIKE ?) THEN 40
                            WHEN products.name_en LIKE ? OR products.name_ar LIKE ? THEN 20
                            ELSE 10
                        END) as relevance_score',
                        [$qTerm, $qTerm, $qTerm, $qTerm, $likePrefix, $likePrefix, $likePrefix, $likePrefix, $likeSub, $likeSub]
                    )->orderByDesc('relevance_score')->orderByDesc('products.id');
                } else {
                    $query->latest('products.id');
                }
                break;
            case 'best_selling':
                if ($salesSubquery) {
                    $query->select('products.*')->selectSub($salesSubquery, 'total_sold')
                        ->orderByDesc('total_sold')
                        ->orderByDesc('products.id');
                } else {
                    $query->latest('products.id');
                }
                break;
            case 'price_asc':
                $query->select('products.*')->selectSub($minPriceSubquery, 'lowest_listing_price')
                    ->orderBy('lowest_listing_price', 'asc');
                break;
            case 'price_desc':
                $query->select('products.*')->selectSub($maxPriceSubquery, 'highest_listing_price')
                    ->orderBy('highest_listing_price', 'desc');
                break;
            case 'newest':
                $query->orderBy('products.id', 'desc');
                break;
            case 'rating_desc':
            case 'discount_desc':
            case 'featured':
            default:
                $query->latest('products.id');
                break;
        }

        $total = (clone $query)->count('products.id');
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $lastPage));
        $offset = ($page - 1) * $perPage;

        $products = $query->with([
            'brand',
            'primaryCategory.parent',
            'attributeValues.attribute',
            'variants.listings' => fn ($lq) => $lq->where('status', ListingStatus::Active)->with(['store.market', 'media', 'warranty']),
        ])
            ->offset($offset)
            ->limit($perPage)
            ->get();

        $transformed = $products->map(fn (Product $p) => $this->transformProductForCatalog($p))->all();

        return [
            'products' => $transformed,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];
    }

    /**
     * Transform an Eloquent Product model into the array format expected by catalog and card components.
     *
     * @return array<string, mixed>
     */
    public function transformProductForCatalog(Product $product): array
    {
        $activeListings = $product->variants->flatMap->listings->where('status', ListingStatus::Active);
        /** @var Listing|null $bestListing */
        $bestListing = $activeListings->sortBy('price')->first();

        $price = (float) ($bestListing?->price ?? 0);
        $comparePrice = (float) ($bestListing?->compare_at_price ?? 0);
        $origPrice = $comparePrice > $price ? $comparePrice : null;
        $discountPct = ($origPrice && $origPrice > $price)
            ? (int) round((($origPrice - $price) / $origPrice) * 100)
            : 0;

        $subCatSlug = $product->primaryCategory?->slug ?? 'electronics';
        $catSlug = $product->primaryCategory?->parent?->slug ?? $subCatSlug;

        // Image resolution
        $image = null;
        $mediaKey = $bestListing?->media?->first()?->object_key;
        if ($mediaKey) {
            if (str_starts_with($mediaKey, 'http://') || str_starts_with($mediaKey, 'https://')) {
                $image = $mediaKey;
            } else {
                $image = Storage::url($mediaKey);
            }
        }
        if (! $image) {
            $image = $this->resolveCategoryFallbackImage($subCatSlug);
        }

        $store = $bestListing?->store;
        $market = $store?->market;

        $attrs = [];
        foreach ($product->attributeValues as $val) {
            if ($val->attribute) {
                $attrs[$val->attribute->code] = $val->display_value;
            }
        }

        return [
            'id' => $product->id,
            'public_id' => $product->public_id,
            'slug' => $product->slug ?: $product->public_id,
            'listing_id' => $bestListing?->public_id,
            'title' => $product->name_en ?: ($product->name_ar ?? ''),
            'title_ar' => $product->name_ar ?: ($product->name_en ?? ''),
            'category' => $catSlug,
            'subcategory' => $subCatSlug,
            'brand' => $product->brand?->name ?? 'Shaabyati',
            'brand_slug' => $product->brand?->slug,
            'price' => $price,
            'original_price' => $origPrice,
            'discount_pct' => $discountPct,
            'rating' => 4.8,
            'review_count' => 36,
            'in_stock' => $activeListings->sum('stock_quantity') > 0,
            'express_delivery' => true,
            'free_shipping' => $price >= 1000,
            'condition' => $bestListing?->condition?->value ?? 'brand_new',
            'warranty' => $bestListing?->warranty?->warranty_type ?? 'official_agent',
            'installment_monthly' => $price > 0 ? (int) round($price / 12) : 0,
            'image' => $image,
            'badge' => $discountPct >= 10 ? "-{$discountPct}%" : null,
            'badge_ar' => $discountPct >= 10 ? "-{$discountPct}%" : null,
            'store_name' => $store ? ($store->name_en ?: $store->name_ar) : null,
            'store_slug' => $store?->slug,
            'district_name' => $market ? ($market->name_en ?: $market->name_ar) : null,
            'district_slug' => $market?->slug,
            'attributes' => $attrs,
        ];
    }

    /**
     * Get facet counts (brands, price min/max, dynamic category attributes) for a category or subcategory context.
     * Computes dynamically against active database products when available.
     *
     * @return array<string, mixed>
     */
    public function getFacets(?string $categorySlug = null, ?string $subcategorySlug = null): array
    {
        $hasDbProducts = false;
        if (Schema::hasTable('products') && Schema::hasTable('listings')) {
            $hasDbProducts = Product::query()
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active))
                ->exists();
        }

        if (! $hasDbProducts) {
            if (app()->environment('testing', 'local')) {
                return (new LegacyStoreCatalogFallback)->getFacets($categorySlug, $subcategorySlug);
            }

            return [
                'brands' => [],
                'subcategories' => [],
                'stores' => [],
                'markets' => [],
                'min_price' => 0,
                'max_price' => 0,
                'total_items' => 0,
                'attributes' => [],
            ];
        }

        $resolvedCatSlug = $categorySlug;
        $targetSubSlug = $subcategorySlug;
        if ($targetSubSlug && Schema::hasTable('categories') && ! Category::where('slug', $targetSubSlug)->exists()) {
            $targetSubSlug = match ($subcategorySlug) {
                'smartphones' => 'mobile-phones',
                'tablets-accessories' => 'accessories',
                default => $subcategorySlug,
            };
        }

        $query = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active));

        $catModel = null;
        $hierarchyService = app(CategoryHierarchyService::class);
        if ($targetSubSlug) {
            $catModel = Category::where('slug', $targetSubSlug)->first();
            if ($catModel) {
                $targetCatIds = $hierarchyService->getDescendantCategoryIds($catModel->id, true);
                $query->whereIn('primary_category_id', $targetCatIds);
            }
        } elseif ($resolvedCatSlug) {
            $catModel = Category::where('slug', $resolvedCatSlug)->first();
            if ($catModel) {
                $targetCatIds = $hierarchyService->getDescendantCategoryIds($catModel->id, true);
                $query->whereIn('primary_category_id', $targetCatIds);
            }
        }

        $matchingProducts = $query->with([
            'brand',
            'attributeValues.attribute',
            'variants.listings' => fn ($lq) => $lq->where('status', ListingStatus::Active)->with('store.market'),
        ])->get();

        $brands = [];
        $allPrices = [];
        $storesFacet = [];
        $marketsFacet = [];

        foreach ($matchingProducts as $p) {
            $b = $p->brand?->name;
            if ($b) {
                $brands[$b] = ($brands[$b] ?? 0) + 1;
            }
            foreach ($p->variants as $variant) {
                foreach ($variant->listings->where('status', ListingStatus::Active) as $listing) {
                    if ($listing->price > 0) {
                        $allPrices[] = (float) $listing->price;
                    }

                    if ($st = $listing->store) {
                        $sKey = $st->slug;
                        if (! isset($storesFacet[$sKey])) {
                            $storesFacet[$sKey] = [
                                'id' => $st->id,
                                'slug' => $st->slug,
                                'name' => $st->name_en ?: $st->name_ar,
                                'name_en' => $st->name_en,
                                'name_ar' => $st->name_ar,
                                'count' => 0,
                            ];
                        }
                        $storesFacet[$sKey]['count']++;

                        if ($mkt = $st->market) {
                            $mKey = $mkt->slug;
                            if (! isset($marketsFacet[$mKey])) {
                                $marketsFacet[$mKey] = [
                                    'id' => $mkt->id,
                                    'slug' => $mkt->slug,
                                    'name' => $mkt->name_en ?: $mkt->name_ar,
                                    'name_en' => $mkt->name_en,
                                    'name_ar' => $mkt->name_ar,
                                    'count' => 0,
                                ];
                            }
                            $marketsFacet[$mKey]['count']++;
                        }
                    }
                }
            }
        }
        arsort($brands);

        $minPrice = ! empty($allPrices) ? (int) floor(min($allPrices)) : 0;
        $maxPrice = ! empty($allPrices) ? (int) ceil(max($allPrices)) : 100000;

        $subcategoriesFacet = [];
        if ($catModel) {
            $children = $catModel->children()->where('is_active', true)->orderBy('sort_order')->get();
            foreach ($children as $child) {
                $childDescendantIds = $hierarchyService->getDescendantCategoryIds($child->id, true);
                $count = $matchingProducts->whereIn('primary_category_id', $childDescendantIds)->count();
                $subcategoriesFacet[] = [
                    'id' => $child->id,
                    'slug' => $child->slug,
                    'name' => $child->name_en ?: $child->name_ar,
                    'name_en' => $child->name_en,
                    'name_ar' => $child->name_ar,
                    'is_assignable' => $child->is_assignable,
                    'count' => $count,
                ];
            }
        }

        $dynamicAttributes = [];
        try {
            if ($catModel) {
                $attrs = $catModel->effectiveAttributes()->where('is_filter', true)->sortBy('filter_order');
                foreach ($attrs as $attr) {
                    $options = [];
                    if (! empty($attr->options_json) && is_array($attr->options_json)) {
                        foreach ($attr->options_json as $opt) {
                            $val = $opt['value'] ?? '';
                            $count = 0;
                            foreach ($matchingProducts as $item) {
                                foreach ($item->attributeValues as $pav) {
                                    if ($pav->category_attribute_id === $attr->id) {
                                        $pavVal = (string) ($pav->value_text_en ?: ($pav->value_text_ar ?: $pav->value_number));
                                        if ($pavVal === (string) $val) {
                                            $count++;
                                        }
                                    }
                                }
                            }
                            $options[] = [
                                'value' => $val,
                                'label_ar' => $opt['label_ar'] ?? $val,
                                'label_en' => $opt['label_en'] ?? $val,
                                'count' => $count,
                            ];
                        }
                    } else {
                        $distinctVals = [];
                        foreach ($matchingProducts as $item) {
                            foreach ($item->attributeValues as $pav) {
                                if ($pav->category_attribute_id === $attr->id) {
                                    $pavVal = (string) ($pav->value_text_en ?: ($pav->value_text_ar ?: $pav->value_number));
                                    if ($pavVal !== '') {
                                        $distinctVals[$pavVal] = ($distinctVals[$pavVal] ?? 0) + 1;
                                    }
                                }
                            }
                        }
                        foreach ($distinctVals as $val => $count) {
                            $options[] = [
                                'value' => $val,
                                'label_ar' => $val,
                                'label_en' => $val,
                                'count' => $count,
                            ];
                        }
                    }

                    $dynamicAttributes[] = [
                        'id' => $attr->id,
                        'code' => $attr->code,
                        'name_ar' => $attr->name_ar,
                        'name_en' => $attr->name_en,
                        'name' => $attr->name,
                        'type' => $attr->type->value,
                        'unit' => $attr->unit,
                        'filter_type' => $attr->filter_type ?: 'checkbox',
                        'options' => $options,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed computing database attribute facets: '.$e->getMessage(), ['exception' => $e]);
        }

        return [
            'brands' => $brands,
            'subcategories' => $subcategoriesFacet,
            'stores' => array_values($storesFacet),
            'markets' => array_values($marketsFacet),
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'total_items' => $matchingProducts->count(),
            'attributes' => $dynamicAttributes,
        ];
    }

    /**
     * Get context-aware facets for Search Results, Brand Catalog, or Category pages.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getFacetsForContext(array $filters = []): array
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('listings')) {
            return [
                'categories' => [],
                'brands' => [],
                'brand_items' => [],
                'subcategories' => [],
                'stores' => [],
                'markets' => [],
                'min_price' => 0,
                'max_price' => 0,
                'total_items' => 0,
                'attributes' => [],
                'inferred_category' => null,
            ];
        }

        $query = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('variants.listings', fn ($l) => $l->where('status', ListingStatus::Active));

        $hierarchyService = app(CategoryHierarchyService::class);
        $catModel = null;

        if (! empty($filters['subcategory'])) {
            $catModel = Category::where('slug', $filters['subcategory'])->first();
        } elseif (! empty($filters['category'])) {
            $catModel = Category::where('slug', $filters['category'])->first();
        }

        if ($catModel) {
            $targetCatIds = $hierarchyService->getDescendantCategoryIds($catModel->id, true);
            $query->whereIn('primary_category_id', $targetCatIds);
        }

        if (! empty($filters['brand_slug'])) {
            $brandSlug = trim((string) $filters['brand_slug']);
            $query->whereHas('brand', fn ($bq) => $bq->where('slug', $brandSlug));
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(function ($sq) use ($q): void {
                $sq->where('name_en', 'like', "%{$q}%")
                    ->orWhere('name_ar', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhere('description_en', 'like', "%{$q}%")
                    ->orWhere('description_ar', 'like', "%{$q}%")
                    ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('attributeValues', function ($avq) use ($q): void {
                        $avq->whereHas('attribute', fn ($aq) => $aq->where('is_searchable', true))
                            ->where(function ($vq) use ($q): void {
                                $vq->where('value_text_en', 'like', "%{$q}%")
                                    ->orWhere('value_text_ar', 'like', "%{$q}%");
                            });
                    });
            });
        }

        $matchingProducts = $query->with([
            'brand',
            'primaryCategory.parent',
            'attributeValues.attribute',
            'variants.listings' => fn ($lq) => $lq->where('status', ListingStatus::Active)->with('store.market'),
        ])->get();

        $brands = [];
        $brandItems = [];
        $categoriesFacet = [];
        $allPrices = [];
        $storesFacet = [];
        $marketsFacet = [];

        foreach ($matchingProducts as $p) {
            if ($brandObj = $p->brand) {
                $bName = $brandObj->name;
                $brands[$bName] = ($brands[$bName] ?? 0) + 1;
                if (! isset($brandItems[$brandObj->slug])) {
                    $brandItems[$brandObj->slug] = [
                        'name' => $bName,
                        'slug' => $brandObj->slug,
                        'count' => 0,
                    ];
                }
                $brandItems[$brandObj->slug]['count']++;
            }

            if ($pCat = $p->primaryCategory) {
                $cKey = $pCat->slug;
                if (! isset($categoriesFacet[$cKey])) {
                    $categoriesFacet[$cKey] = [
                        'id' => $pCat->id,
                        'slug' => $pCat->slug,
                        'name_en' => $pCat->name_en ?: $pCat->name_ar,
                        'name_ar' => $pCat->name_ar ?: $pCat->name_en,
                        'count' => 0,
                    ];
                }
                $categoriesFacet[$cKey]['count']++;
            }

            foreach ($p->variants as $variant) {
                foreach ($variant->listings->where('status', ListingStatus::Active) as $listing) {
                    if ($listing->price > 0) {
                        $allPrices[] = (float) $listing->price;
                    }

                    if ($st = $listing->store) {
                        $sKey = $st->slug;
                        if (! isset($storesFacet[$sKey])) {
                            $storesFacet[$sKey] = [
                                'id' => $st->id,
                                'slug' => $st->slug,
                                'name' => $st->name_en ?: $st->name_ar,
                                'name_en' => $st->name_en,
                                'name_ar' => $st->name_ar,
                                'count' => 0,
                            ];
                        }
                        $storesFacet[$sKey]['count']++;

                        if ($mkt = $st->market) {
                            $mKey = $mkt->slug;
                            if (! isset($marketsFacet[$mKey])) {
                                $marketsFacet[$mKey] = [
                                    'id' => $mkt->id,
                                    'slug' => $mkt->slug,
                                    'name' => $mkt->name_en ?: $mkt->name_ar,
                                    'name_en' => $mkt->name_en,
                                    'name_ar' => $mkt->name_ar,
                                    'count' => 0,
                                ];
                            }
                            $marketsFacet[$mKey]['count']++;
                        }
                    }
                }
            }
        }

        arsort($brands);
        uasort($categoriesFacet, fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $minPrice = ! empty($allPrices) ? (int) floor(min($allPrices)) : 0;
        $maxPrice = ! empty($allPrices) ? (int) ceil(max($allPrices)) : 100000;

        // If no explicit category filter was chosen, infer the category when all results share one category
        $inferredCategory = $catModel;
        if (! $inferredCategory && count($categoriesFacet) === 1) {
            $onlySlug = array_key_first($categoriesFacet);
            $inferredCategory = Category::where('slug', $onlySlug)->first();
        }

        $dynamicAttributes = [];
        if ($inferredCategory && $matchingProducts->isNotEmpty()) {
            try {
                $attrs = $inferredCategory->effectiveAttributes()->where('is_filter', true)->sortBy('filter_order');
                foreach ($attrs as $attr) {
                    $options = [];
                    $isBool = $attr->type->value === 'boolean' || $attr->filter_type === 'boolean_pill';

                    if ($isBool) {
                        $yesCount = 0;
                        foreach ($matchingProducts as $item) {
                            foreach ($item->attributeValues as $pav) {
                                if ($pav->category_attribute_id === $attr->id && ($pav->value_boolean === true || $pav->value_text_en === '1')) {
                                    $yesCount++;
                                    break;
                                }
                            }
                        }
                        if ($yesCount > 0) {
                            $dynamicAttributes[] = [
                                'id' => $attr->id,
                                'code' => $attr->code,
                                'name_ar' => $attr->name_ar,
                                'name_en' => $attr->name_en,
                                'name' => $attr->name,
                                'type' => $attr->type->value,
                                'unit' => $attr->unit,
                                'filter_type' => 'boolean_pill',
                                'options' => [
                                    ['value' => '1', 'label_ar' => 'نعم', 'label_en' => 'Yes', 'count' => $yesCount],
                                ],
                            ];
                        }

                        continue;
                    }

                    if (! empty($attr->options_json) && is_array($attr->options_json)) {
                        foreach ($attr->options_json as $opt) {
                            $val = (string) ($opt['value'] ?? '');
                            if ($val === '') {
                                continue;
                            }
                            $count = 0;
                            foreach ($matchingProducts as $item) {
                                foreach ($item->attributeValues as $pav) {
                                    if ($pav->category_attribute_id === $attr->id) {
                                        $jsonVals = is_array($pav->value_json) ? $pav->value_json : [];
                                        $pavVal = (string) ($pav->value_text_en ?: ($pav->value_text_ar ?: $pav->value_number));
                                        if ($pavVal === $val || in_array($val, $jsonVals, true)) {
                                            $count++;
                                            break;
                                        }
                                    }
                                }
                            }
                            if ($count > 0) {
                                $options[] = [
                                    'value' => $val,
                                    'label_ar' => $opt['label_ar'] ?? $val,
                                    'label_en' => $opt['label_en'] ?? $val,
                                    'count' => $count,
                                ];
                            }
                        }
                    } else {
                        $distinctVals = [];
                        foreach ($matchingProducts as $item) {
                            foreach ($item->attributeValues as $pav) {
                                if ($pav->category_attribute_id === $attr->id) {
                                    if (is_array($pav->value_json) && ! empty($pav->value_json)) {
                                        foreach ($pav->value_json as $jv) {
                                            $jvStr = trim((string) $jv);
                                            if ($jvStr !== '') {
                                                $distinctVals[$jvStr] = ($distinctVals[$jvStr] ?? 0) + 1;
                                            }
                                        }
                                    } else {
                                        $pavVal = trim((string) ($pav->value_text_en ?: ($pav->value_text_ar ?: $pav->value_number)));
                                        if ($pavVal !== '') {
                                            $distinctVals[$pavVal] = ($distinctVals[$pavVal] ?? 0) + 1;
                                        }
                                    }
                                }
                            }
                        }
                        arsort($distinctVals);
                        foreach ($distinctVals as $val => $count) {
                            $options[] = [
                                'value' => (string) $val,
                                'label_ar' => (string) $val,
                                'label_en' => (string) $val,
                                'count' => $count,
                            ];
                        }
                    }

                    if (! empty($options)) {
                        $dynamicAttributes[] = [
                            'id' => $attr->id,
                            'code' => $attr->code,
                            'name_ar' => $attr->name_ar,
                            'name_en' => $attr->name_en,
                            'name' => $attr->name,
                            'type' => $attr->type->value,
                            'unit' => $attr->unit,
                            'filter_type' => $attr->filter_type ?: 'checkbox',
                            'options' => $options,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Failed computing context facets: '.$e->getMessage(), ['exception' => $e]);
            }
        }

        return [
            'categories' => array_values($categoriesFacet),
            'brands' => $brands,
            'brand_items' => array_values($brandItems),
            'subcategories' => [],
            'stores' => array_values($storesFacet),
            'markets' => array_values($marketsFacet),
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'total_items' => $matchingProducts->count(),
            'attributes' => $dynamicAttributes,
            'inferred_category' => $inferredCategory ? [
                'slug' => $inferredCategory->slug,
                'name_en' => $inferredCategory->name_en ?: $inferredCategory->name_ar,
                'name_ar' => $inferredCategory->name_ar ?: $inferredCategory->name_en,
            ] : null,
        ];
    }

    /**
     * Return structured autocomplete suggestions for brands, categories, products, and search terms.
     *
     * @return array{
     *     brands: array<int, array<string, mixed>>,
     *     categories: array<int, array<string, mixed>>,
     *     products: array<int, array<string, mixed>>,
     *     terms: array<int, array<string, string>>
     * }
     */
    public function recordSearchTerm(string $query, ?string $locale = null): void
    {
        $cleanTerm = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if ($cleanTerm === '' || ! Schema::hasTable('popular_searches')) {
            return;
        }

        if (mb_strlen($cleanTerm) > 120) {
            $cleanTerm = mb_substr($cleanTerm, 0, 120);
        }

        $resolvedLocale = $locale ?? (app()->getLocale() === 'ar' ? 'ar' : 'en');
        $normalized = mb_strtolower($cleanTerm);
        $now = now();

        $updated = DB::table('popular_searches')
            ->where('locale', $resolvedLocale)
            ->where('normalized_term', $normalized)
            ->increment('search_count', 1, [
                'term' => $cleanTerm,
                'last_searched_at' => $now,
                'updated_at' => $now,
            ]);

        if ($updated === 0) {
            DB::table('popular_searches')->insertOrIgnore([
                'term' => $cleanTerm,
                'normalized_term' => $normalized,
                'locale' => $resolvedLocale,
                'search_count' => 1,
                'last_searched_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Cache::forget('popular_searches:'.$resolvedLocale);
    }

    /**
     * @return array<int, array{term: string, count: int, url: string}>
     */
    public function getPopularSearchTerms(string $prefix = '', int $limit = 6, ?string $locale = null): array
    {
        $resolvedLocale = $locale ?? (app()->getLocale() === 'ar' ? 'ar' : 'en');
        $lp = $resolvedLocale === 'ar' ? 'ar.' : '';
        $cleanPrefix = mb_strtolower(trim($prefix));

        if ($cleanPrefix === '') {
            return Cache::remember("popular_searches:{$resolvedLocale}:{$limit}", now()->addMinutes(5), function () use ($resolvedLocale, $limit, $lp): array {
                if (! Schema::hasTable('popular_searches')) {
                    return [];
                }

                return DB::table('popular_searches')
                    ->select(['term', 'search_count'])
                    ->where('locale', $resolvedLocale)
                    ->orderByDesc('search_count')
                    ->orderByDesc('last_searched_at')
                    ->limit($limit)
                    ->get()
                    ->map(fn (object $row): array => [
                        'term' => (string) $row->term,
                        'count' => (int) $row->search_count,
                        'url' => route($lp.'search.index', ['q' => (string) $row->term]),
                    ])
                    ->all();
            });
        }

        if (! Schema::hasTable('popular_searches')) {
            return [];
        }

        return DB::table('popular_searches')
            ->select(['term', 'search_count'])
            ->where('locale', $resolvedLocale)
            ->where('normalized_term', 'like', $cleanPrefix.'%')
            ->orderByDesc('search_count')
            ->orderByDesc('last_searched_at')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): array => [
                'term' => (string) $row->term,
                'count' => (int) $row->search_count,
                'url' => route($lp.'search.index', ['q' => (string) $row->term]),
            ])
            ->all();
    }

    public function getSuggestions(string $query, int $limit = 6): array
    {
        $q = trim($query);
        $isAr = app()->getLocale() === 'ar';
        $locale = $isAr ? 'ar' : 'en';
        $lp = $isAr ? 'ar.' : '';

        if ($q === '') {
            return [
                'brands' => [],
                'categories' => [],
                'products' => [],
                'terms' => [],
                'popular' => $this->getPopularSearchTerms('', 6, $locale),
            ];
        }

        $normalizedKey = 'search_suggestions:'.$locale.':'.$limit.':'.md5(mb_strtolower($q));

        return Cache::remember($normalizedKey, now()->addMinutes(5), function () use ($q, $limit, $isAr, $locale, $lp): array {
            if (! Schema::hasTable('products')) {
                return [
                    'brands' => [],
                    'categories' => [],
                    'products' => [],
                    'terms' => [],
                    'popular' => [],
                ];
            }

            $minPriceSubquery = Listing::query()
                ->selectRaw('MIN(price)')
                ->join('product_variants', 'listings.product_variant_id', '=', 'product_variants.id')
                ->whereColumn('product_variants.product_id', 'products.id')
                ->where('listings.status', ListingStatus::Active->value);

            $likePrefix = $q.'%';
            $products = Product::query()
                ->select(['products.id', 'products.public_id', 'products.slug', 'products.name_en', 'products.name_ar', 'products.brand_id', 'products.primary_category_id'])
                ->selectSub($minPriceSubquery, 'min_listing_price')
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('variants.listings', fn ($lq) => $lq->where('status', ListingStatus::Active))
                ->where(function ($pq) use ($q): void {
                    $pq->where('name_en', 'like', "%{$q}%")
                        ->orWhere('name_ar', 'like', "%{$q}%")
                        ->orWhere('model', 'like', "%{$q}%");
                })
                ->with(['brand:id,name,slug', 'primaryCategory:id,slug'])
                ->orderByRaw('CASE WHEN products.name_en LIKE ? OR products.name_ar LIKE ? THEN 0 ELSE 1 END', [$likePrefix, $likePrefix])
                ->orderByDesc('products.id')
                ->take($limit)
                ->get()
                ->map(function (Product $p) use ($isAr, $lp): array {
                    $catSlug = $p->primaryCategory?->slug ?? 'electronics';

                    return [
                        'public_id' => $p->public_id,
                        'title' => $isAr ? ($p->name_ar ?: ($p->name_en ?? '')) : ($p->name_en ?: ($p->name_ar ?? '')),
                        'brand' => $p->brand?->name ?? 'Shaabyati',
                        'price' => (float) ($p->min_listing_price ?? 0),
                        'thumbnail' => $this->resolveCategoryFallbackImage($catSlug),
                        'url' => route($lp.'products.show', $p->slug ?: $p->public_id),
                    ];
                })
                ->all();

            $popular = $this->getPopularSearchTerms($q, 4, $locale);

            return [
                'brands' => [],
                'categories' => [],
                'products' => $products,
                'terms' => [],
                'popular' => $popular,
            ];
        });
    }

    /**
     * Get similar products (alternatives) for the given product.
     *
     * @return Collection<int, Product>
     */
    public function getSimilarProducts(Product $product, int $limit = 4)
    {
        $primaryCategoryId = $product->primary_category_id;

        $query = Product::query()
            ->where('id', '!=', $product->id)
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('variants.listings', function ($lq): void {
                $lq->where('status', ListingStatus::Active);
            })
            ->with([
                'brand',
                'primaryCategory',
                'variants.listings' => function ($lq): void {
                    $lq->where('status', ListingStatus::Active)
                        ->with(['store.market', 'media']);
                },
            ]);

        // Prioritize same subcategory / primary category
        if ($primaryCategoryId) {
            $query->where('primary_category_id', $primaryCategoryId);
        }

        $results = $query->take($limit)->get();

        // If not enough products in same subcategory, fallback to parent category
        if ($results->count() < $limit && $product->primaryCategory?->parent_id) {
            $parentCatId = $product->primaryCategory->parent_id;
            $existingIds = $results->pluck('id')->push($product->id)->all();

            $fallback = Product::query()
                ->whereNotIn('id', $existingIds)
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('primaryCategory', function ($cq) use ($parentCatId): void {
                    $cq->where('parent_id', $parentCatId);
                })
                ->whereHas('variants.listings', function ($lq): void {
                    $lq->where('status', ListingStatus::Active);
                })
                ->with([
                    'brand',
                    'primaryCategory',
                    'variants.listings' => function ($lq): void {
                        $lq->where('status', ListingStatus::Active)
                            ->with(['store.market', 'media']);
                    },
                ])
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
    public function getRelatedAccessories(Product $product, int $limit = 4)
    {
        $catSlug = $product->primaryCategory?->slug ?? '';
        $parentCatSlug = $product->primaryCategory?->parent?->slug ?? '';

        // Determine target accessory category slugs
        $accessoryCategorySlugs = [];

        if (str_contains($catSlug, 'gaming') || str_contains($parentCatSlug, 'gaming')) {
            $accessoryCategorySlugs = ['gaming-consoles', 'accessories', 'pc-accessories', 'audio-headphones'];
        } elseif (str_contains($catSlug, 'tv') || str_contains($catSlug, 'television') || str_contains($parentCatSlug, 'tv') || str_contains($parentCatSlug, 'television')) {
            $accessoryCategorySlugs = ['audio-headphones', 'accessories', 'gaming-consoles'];
        } elseif (str_contains($catSlug, 'mobile') || str_contains($catSlug, 'phone') || str_contains($catSlug, 'smartphone')) {
            $accessoryCategorySlugs = ['accessories', 'power-banks', 'audio-headphones', 'smartwatches'];
        } elseif (str_contains($catSlug, 'laptop') || str_contains($catSlug, 'computer')) {
            $accessoryCategorySlugs = ['pc-accessories', 'accessories', 'audio-headphones'];
        } else {
            $accessoryCategorySlugs = ['accessories', 'pc-accessories', 'audio-headphones', 'power-banks'];
        }

        $query = Product::query()
            ->where('id', '!=', $product->id)
            ->where('catalog_status', CatalogStatus::Active)
            ->whereHas('primaryCategory', function ($cq) use ($accessoryCategorySlugs): void {
                $cq->whereIn('slug', $accessoryCategorySlugs);
            })
            ->whereHas('variants.listings', function ($lq): void {
                $lq->where('status', ListingStatus::Active);
            })
            ->with([
                'brand',
                'primaryCategory',
                'variants.listings' => function ($lq): void {
                    $lq->where('status', ListingStatus::Active)
                        ->with(['store.market', 'media']);
                },
            ])
            ->take($limit)
            ->get();

        // If no products found in specific accessory categories, get accessories with slug like 'accessor'
        if ($query->isEmpty()) {
            $query = Product::query()
                ->where('id', '!=', $product->id)
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('primaryCategory', function ($cq): void {
                    $cq->where('slug', 'like', '%accessor%');
                })
                ->whereHas('variants.listings', function ($lq): void {
                    $lq->where('status', ListingStatus::Active);
                })
                ->with([
                    'brand',
                    'primaryCategory',
                    'variants.listings' => function ($lq): void {
                        $lq->where('status', ListingStatus::Active)
                            ->with(['store.market', 'media']);
                    },
                ])
                ->take($limit)
                ->get();
        }

        return $query;
    }
}
