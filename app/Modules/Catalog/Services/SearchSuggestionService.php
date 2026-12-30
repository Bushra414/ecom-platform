<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Store;
use App\Services\ProductImageResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SearchSuggestionService
{
    /**
     * Fallback images for department/subcategory thumbnails when listing media is unavailable.
     *
     * @var array<string, string>
     */
    private const CATEGORY_FALLBACK_IMAGES = [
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
     * Record a search query to track popular terms per locale.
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

        Cache::forget("popular_searches:{$resolvedLocale}:6");
        Cache::forget("popular_searches:{$resolvedLocale}:4");
    }

    /**
     * Get popular search terms matching an optional prefix.
     *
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

    /**
     * Return structured autocomplete suggestions for brands, categories, products, and popular terms.
     *
     * @return array{
     *     brands: array<int, array<string, mixed>>,
     *     categories: array<int, array<string, mixed>>,
     *     stores: array<int, array<string, mixed>>,
     *     products: array<int, array<string, mixed>>,
     *     terms: array<int, array<string, string>>,
     *     popular: array<int, array{term: string, count: int, url: string}>
     * }
     */
    public function getSuggestions(string $query, int $limit = 6, ?string $categorySlug = null): array
    {
        $q = trim($query);
        $catFilter = $categorySlug !== null && trim($categorySlug) !== '' ? trim($categorySlug) : null;
        $isAr = app()->getLocale() === 'ar';
        $locale = $isAr ? 'ar' : 'en';
        $lp = $isAr ? 'ar.' : '';

        if ($q === '') {
            return [
                'brands' => [],
                'categories' => [],
                'stores' => [],
                'products' => [],
                'terms' => [],
                'popular' => $this->getPopularSearchTerms('', 6, $locale),
            ];
        }

        $normalizedKey = 'search_suggestions:'.$locale.':'.$limit.':'.($catFilter ?? 'all').':'.md5(mb_strtolower($q));

        return Cache::remember($normalizedKey, now()->addMinutes(5), function () use ($q, $limit, $catFilter, $isAr, $locale, $lp): array {
            if (! Schema::hasTable('products')) {
                return [
                    'brands' => [],
                    'categories' => [],
                    'stores' => [],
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
            $productsQuery = Product::query()
                ->select(['products.id', 'products.public_id', 'products.slug', 'products.name_en', 'products.name_ar', 'products.brand_id', 'products.primary_category_id'])
                ->selectSub($minPriceSubquery, 'min_listing_price')
                ->where('catalog_status', CatalogStatus::Active)
                ->whereHas('variants.listings', fn ($lq) => $lq->where('status', ListingStatus::Active))
                ->where(function ($pq) use ($q): void {
                    $pq->where('name_en', 'like', "%{$q}%")
                        ->orWhere('name_ar', 'like', "%{$q}%")
                        ->orWhere('model', 'like', "%{$q}%");
                });

            if ($catFilter !== null) {
                $productsQuery->whereHas('primaryCategory', function ($cq) use ($catFilter): void {
                    $cq->where('slug', $catFilter)
                        ->orWhereHas('parent', fn ($pq) => $pq->where('slug', $catFilter));
                });
            }

            $rawProducts = $productsQuery
                ->with(['brand:id,name,slug', 'primaryCategory:id,slug'])
                ->orderByRaw('CASE WHEN products.name_en LIKE ? OR products.name_ar LIKE ? THEN 0 ELSE 1 END', [$likePrefix, $likePrefix])
                ->orderByDesc('products.id')
                ->take($limit)
                ->get();

            $productIds = $rawProducts->pluck('id')->all();
            $mediaByProduct = [];
            if ($productIds !== []) {
                $mediaRows = DB::table('listing_media')
                    ->join('listings', 'listings.id', '=', 'listing_media.listing_id')
                    ->join('product_variants', 'product_variants.id', '=', 'listings.product_variant_id')
                    ->whereIn('product_variants.product_id', $productIds)
                    ->where('listings.status', ListingStatus::Active->value)
                    ->select('product_variants.product_id', 'listing_media.object_key', 'listing_media.variants')
                    ->orderBy('listing_media.sort_order')
                    ->get();

                foreach ($mediaRows as $row) {
                    if (! isset($mediaByProduct[$row->product_id])) {
                        $mediaByProduct[$row->product_id] = $row;
                    }
                }
            }

            $products = $rawProducts
                ->map(function (Product $p) use ($isAr, $lp, $mediaByProduct): array {
                    $catSlug = $p->primaryCategory?->slug ?? 'electronics';
                    $firstMedia = $mediaByProduct[$p->id] ?? null;
                    $variants = $firstMedia && is_string($firstMedia->variants)
                        ? json_decode($firstMedia->variants, true)
                        : null;
                    $thumbnail = $firstMedia
                        ? ProductImageResolver::resolveVariant($firstMedia->object_key, 'thumbnail', is_array($variants) ? $variants : null)
                        : (self::CATEGORY_FALLBACK_IMAGES[$catSlug] ?? self::CATEGORY_FALLBACK_IMAGES['electronics']);

                    return [
                        'public_id' => $p->public_id,
                        'title' => $isAr ? ($p->name_ar ?: ($p->name_en ?? '')) : ($p->name_en ?: ($p->name_ar ?? '')),
                        'brand' => $p->brand?->name ?? 'Shaabyati',
                        'price' => (float) ($p->min_listing_price ?? 0),
                        'thumbnail' => $thumbnail,
                        'url' => route($lp.'products.show', $p->slug ?: $p->public_id),
                    ];
                })
                ->all();

            $categories = Category::query()
                ->where('is_active', true)
                ->where(function ($cq) use ($q): void {
                    $cq->where('name_en', 'like', "%{$q}%")
                        ->orWhere('name_ar', 'like', "%{$q}%");
                })
                ->orderBy('sort_order')
                ->take(3)
                ->get(['name_en', 'name_ar', 'slug'])
                ->map(fn (Category $c): array => [
                    'name' => $isAr ? ($c->name_ar ?: $c->name_en) : ($c->name_en ?: $c->name_ar),
                    'slug' => $c->slug,
                    'url' => route($lp.'search.index', ['category' => $c->slug]),
                ])
                ->all();

            $brands = Brand::query()
                ->where('name', 'like', "%{$q}%")
                ->orderBy('name')
                ->take(3)
                ->get(['name', 'slug'])
                ->map(fn (Brand $b): array => [
                    'name' => $b->name,
                    'slug' => $b->slug,
                    'url' => route($lp.'search.index', ['brands' => [$b->slug]]),
                ])
                ->all();

            $stores = Store::query()
                ->leftJoin('markets', 'markets.id', '=', 'stores.market_id')
                ->where('stores.status', StoreStatus::Active->value)
                ->where('stores.verification_status', StoreVerificationStatus::Verified->value)
                ->where('stores.visibility', StoreVisibility::Public->value)
                ->where(function ($sq) use ($q): void {
                    $sq->where('stores.name_en', 'like', "%{$q}%")
                        ->orWhere('stores.name_ar', 'like', "%{$q}%");
                })
                ->select([
                    'stores.slug',
                    'stores.name_en',
                    'stores.name_ar',
                    'markets.name_en as market_name_en',
                    'markets.name_ar as market_name_ar',
                ])
                ->take(2)
                ->get()
                ->map(fn ($s): array => [
                    'name' => $isAr ? ($s->name_ar ?: $s->name_en) : ($s->name_en ?: $s->name_ar),
                    'district' => $isAr ? ($s->market_name_ar ?: ($s->market_name_en ?? '')) : ($s->market_name_en ?: ($s->market_name_ar ?? '')),
                    'url' => route($lp.'shops.show', ['slug' => $s->slug]),
                ])
                ->all();

            $popular = $this->getPopularSearchTerms($q, 4, $locale);

            return [
                'brands' => $brands,
                'categories' => $categories,
                'stores' => $stores,
                'products' => $products,
                'terms' => [],
                'popular' => $popular,
            ];
        });
    }
}
