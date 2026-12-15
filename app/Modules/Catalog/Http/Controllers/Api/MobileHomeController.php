<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Marketing\Models\MerchantDiscount;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Services\ProductImageResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MobileHomeController extends Controller
{
    /**
     * Get aggregated home discovery feed for the mobile application.
     */
    public function index(Request $request): JsonResponse
    {
        $ttlMinutes = max(1, (int) config('storefront.mobile_home_cache_minutes', 5));
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';

        $data = Cache::remember("mobile_home_feed:{$locale}", now()->addMinutes($ttlMinutes), function () use ($locale): array {
            return $this->buildFeed($locale);
        });
        Cache::put('mobile_home_feed', true, now()->addMinutes($ttlMinutes));

        return response()->json([
            'data' => $data,
            'message' => 'Mobile home feed retrieved successfully.',
        ]);
    }

    /**
     * Build the mobile home discovery payload.
     *
     * @return array<string, mixed>
     */
    private function buildFeed(string $locale = 'ar'): array
    {
        $isAr = $locale === 'ar';

        // 1. Commercial Districts / Popular Markets
        $marketModels = Market::query()
            ->with('city')
            ->withCount(['stores' => function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            }])
            ->orderByDesc('stores_count')
            ->take(8)
            ->get();

        $districts = $marketModels->map(fn ($market) => [
            'id' => $market->public_id,
            'name_ar' => $market->name_ar,
            'name_en' => $market->name_en,
            'slug' => $market->slug,
            'city' => $isAr
                ? ($market->city?->name_ar ?? $market->city?->name_en ?? '')
                : ($market->city?->name_en ?? $market->city?->name_ar ?? ''),
            'city_ar' => $market->city?->name_ar ?? '',
            'city_en' => $market->city?->name_en ?? $market->city?->name_ar ?? '',
            'stores_count' => $market->stores_count,
            'image_url' => ProductImageResolver::resolveDistrictImage($market->banner_image_key, $market->slug),
        ]);

        // 2. Top Categories (Root categories)
        $categoryModels = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->take(10)
            ->get();

        $categories = $categoryModels->map(fn ($cat) => [
            'id' => $cat->id,
            'name_ar' => $cat->name_ar,
            'name_en' => $cat->name_en,
            'slug' => $cat->slug,
            'icon' => $cat->icon,
            'image_url' => ProductImageResolver::resolveCategoryImage($cat->image_key, $cat->slug),
        ]);

        // 3. Promotional Banners: active merchant promo campaigns first, then top market & category
        $banners = [];
        $activePromos = MerchantDiscount::query()
            ->active()
            ->whereHas('store', function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            })
            ->whereHas('listings', function ($q): void {
                $q->where('status', ListingStatus::Active)
                    ->where('visibility', ListingVisibility::Public);
            })
            ->with(['store', 'listings.media'])
            ->orderByDesc('discount_percentage')
            ->take(3)
            ->get();

        foreach ($activePromos as $idx => $promo) {
            $store = $promo->store;
            if (! $store) {
                continue;
            }
            $firstMedia = $promo->listings->flatMap(fn ($l) => $l->media)->first();
            $pct = rtrim(rtrim(number_format((float) $promo->discount_percentage, 1), '0'), '.');
            $banners[] = [
                'id' => 100 + $idx,
                'title_ar' => $promo->title ?: ('خصم '.$pct.'%'),
                'title_en' => $promo->title ?: ($pct.'% OFF'),
                'subtitle_ar' => ($store->name_ar ?: $store->name_en).' · خصم '.$pct.'%',
                'subtitle_en' => ($store->name_en ?: $store->name_ar).' · '.$pct.'% OFF',
                'image_url' => ProductImageResolver::resolveVariant(
                    $firstMedia?->object_key ?? $store->logo_path,
                    'card',
                    $firstMedia?->variants
                ),
                'target_type' => 'store',
                'target_slug' => $store->slug,
                'tag_ar' => 'عرض '.$pct.'%',
                'tag_en' => $pct.'% OFF',
                'tag' => $isAr ? ('عرض '.$pct.'%') : ($pct.'% OFF'),
            ];
        }

        if ($topMarket = $marketModels->first()) {
            $banners[] = [
                'id' => 1,
                'title_ar' => $topMarket->name_ar,
                'title_en' => $topMarket->name_en,
                'subtitle_ar' => ($topMarket->city?->name_ar ?? '').' · '.$topMarket->stores_count.' متجر معتمد',
                'subtitle_en' => ($topMarket->city?->name_en ?? '').' · '.$topMarket->stores_count.' verified stores',
                'image_url' => ProductImageResolver::resolveDistrictImage($topMarket->banner_image_key, $topMarket->slug),
                'target_type' => 'market',
                'target_slug' => $topMarket->slug,
                'tag_ar' => $topMarket->city?->name_ar ?? 'أسواق',
                'tag_en' => $topMarket->city?->name_en ?? 'Markets',
                'tag' => $isAr ? ($topMarket->city?->name_ar ?? 'أسواق') : ($topMarket->city?->name_en ?? 'Markets'),
            ];
        }
        if ($topCategory = $categoryModels->first()) {
            $banners[] = [
                'id' => 2,
                'title_ar' => $topCategory->name_ar,
                'title_en' => $topCategory->name_en,
                'subtitle_ar' => 'قارن أسعار المحلات واشترِ بأفضل سعر وضمان محلي',
                'subtitle_en' => 'Compare store prices & buy with local warranty',
                'image_url' => ProductImageResolver::resolveCategoryImage($topCategory->image_key, $topCategory->slug),
                'target_type' => 'category',
                'target_slug' => $topCategory->slug,
                'tag_ar' => $topCategory->name_ar,
                'tag_en' => $topCategory->name_en ?? $topCategory->name_ar,
                'tag' => $isAr ? $topCategory->name_ar : ($topCategory->name_en ?? $topCategory->name_ar),
            ];
        }

        // 4. Featured Product Listings (prioritize active promo discounts, then latest)
        $featuredQuery = Listing::query()
            ->where('status', ListingStatus::Active)
            ->where('visibility', ListingVisibility::Public)
            ->whereHas('store', function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            })
            ->with([
                'variant.product.brand',
                'variant.product.primaryCategory',
                'store.market',
                'media',
                'discounts',
            ])
            ->withCount(['discounts as active_promo_count' => fn ($q) => $q->active()])
            ->orderByDesc('active_promo_count')
            ->latest('id')
            ->take(10)
            ->get();

        $featuredProducts = $featuredQuery->map(function ($listing) use ($isAr) {
            $product = $listing->variant?->product;
            $primaryMedia = $listing->media->firstWhere('is_primary', true) ?? $listing->media->first();
            $market = $listing->store?->market;

            return [
                'listing_id' => $listing->public_id,
                'product_id' => $product?->public_id,
                'slug' => $product?->slug ?: $product?->public_id,
                'name_ar' => $product?->name_ar ?? $listing->title,
                'name_en' => $product?->name_en ?? $listing->title,
                'model' => $product?->model,
                'brand' => $product?->brand?->name,
                'category_slug' => $product?->primaryCategory?->slug,
                'price' => (float) ($listing->effective_price ?? $listing->price),
                'original_price' => (float) $listing->price,
                'discount_percentage' => $listing->discount_percentage,
                'stock' => (int) $listing->stock_quantity,
                'store' => [
                    'id' => $listing->store?->public_id,
                    'name' => $isAr
                        ? ($listing->store?->name_ar ?: $listing->store?->name_en)
                        : ($listing->store?->name_en ?: $listing->store?->name_ar),
                    'name_ar' => $listing->store?->name_ar,
                    'name_en' => $listing->store?->name_en,
                    'slug' => $listing->store?->slug,
                    'district' => $isAr
                        ? ($market?->name_ar ?: $market?->name_en)
                        : ($market?->name_en ?: $market?->name_ar),
                    'district_ar' => $market?->name_ar,
                    'district_en' => $market?->name_en,
                ],
                'image_url' => ProductImageResolver::resolveVariant(
                    $primaryMedia?->media_path ?? $product?->primary_image_url,
                    'card',
                    $primaryMedia?->variants
                ),
                'thumbnail_url' => ProductImageResolver::resolveVariant(
                    $primaryMedia?->media_path ?? $product?->primary_image_url,
                    'thumbnail',
                    $primaryMedia?->variants
                ),
            ];
        });

        // 5. Featured Brands
        $brands = Brand::query()
            ->orderBy('name')
            ->take(10)
            ->get()
            ->map(fn ($brand) => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
                'logo_url' => ProductImageResolver::resolve($brand->logo_path),
            ]);

        return [
            'banners' => $banners,
            'districts' => $districts->values()->all(),
            'categories' => $categories->values()->all(),
            'featured_products' => $featuredProducts->values()->all(),
            'brands' => $brands->values()->all(),
        ];
    }
}
