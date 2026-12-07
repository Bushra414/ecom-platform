<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Http\Resources\ProductDetailResource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CategorySpecificationService;
use App\Modules\Catalog\Services\ProductReviewService;
use App\Modules\Catalog\Services\RelatedProductsService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Services\ProductImageResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MobileProductDetailController extends Controller
{
    public function __construct(
        protected ProductReviewService $reviewService,
        protected CategorySpecificationService $specificationService,
        protected RelatedProductsService $relatedProductsService,
    ) {}

    /**
     * Get comprehensive product details and multi-store offers comparison for mobile.
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $product = Product::query()
            ->where('catalog_status', CatalogStatus::Active)
            ->where(function ($q) use ($slug): void {
                $q->where('slug', $slug)
                    ->orWhere('public_id', $slug)
                    ->orWhere('id', is_numeric($slug) ? $slug : 0);
            })
            ->with(['brand', 'primaryCategory.parent', 'variants', 'attributeValues.attribute'])
            ->first();

        if (! $product) {
            return response()->json([
                'message' => 'Product not found or currently unavailable in catalog.',
            ], 404);
        }

        $variantIds = $product->variants->pluck('id');

        $offers = Listing::query()
            ->whereIn('product_variant_id', $variantIds)
            ->where('status', ListingStatus::Active)
            ->where('visibility', ListingVisibility::Public)
            ->whereHas('store', function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            })
            ->with(['store.market', 'store.location', 'warranty', 'variant', 'media', 'discounts'])
            ->orderBy('price', 'asc')
            ->get();

        $lowestPriceOffer = $offers->sortBy(fn ($o) => (float) ($o->effective_price ?? $o->price))->first();

        $gallery = $this->buildGallery($product, $offers);
        $reviewSummary = $this->reviewService->summarizeForProduct($product, 5);
        $groupedSpecs = $this->specificationService->getProductDisplaySpecifications($product);
        $relatedProducts = $this->relatedProductsService->getSimilarProducts($product, 4);

        return response()->json([
            'data' => new ProductDetailResource([
                'product' => $product,
                'offers' => $offers,
                'lowest_offer' => $lowestPriceOffer,
                'gallery' => $gallery,
                'review_summary' => $reviewSummary,
                'specifications' => $groupedSpecs->map(fn ($items, $group): array => [
                    'group' => (string) $group,
                    'items' => $items->values()->all(),
                ])->values()->all(),
                'related_products' => $relatedProducts,
            ]),
            'message' => 'Product details retrieved successfully.',
        ]);
    }

    /**
     * Build responsive image gallery from listing media or product fallback.
     *
     * @param  Collection<int, Listing>  $offers
     * @return Collection<int, array<string, string>>
     */
    private function buildGallery(Product $product, Collection $offers): Collection
    {
        $gallery = collect();
        $listingMediaItems = $offers->pluck('media')->flatten()->unique('media_path');

        if ($listingMediaItems->isNotEmpty()) {
            foreach ($listingMediaItems as $m) {
                $gallery->push([
                    'thumbnail' => ProductImageResolver::resolveVariant($m->media_path, 'thumbnail', $m->variants),
                    'card' => ProductImageResolver::resolveVariant($m->media_path, 'card', $m->variants),
                    'detail' => ProductImageResolver::resolveVariant($m->media_path, 'detail', $m->variants),
                    'zoom' => ProductImageResolver::resolveVariant($m->media_path, 'zoom', $m->variants),
                ]);
            }

            return $gallery;
        }

        if ($product->primary_image_url) {
            $gallery->push([
                'thumbnail' => ProductImageResolver::resolveVariant($product->primary_image_url, 'thumbnail'),
                'card' => ProductImageResolver::resolveVariant($product->primary_image_url, 'card'),
                'detail' => ProductImageResolver::resolveVariant($product->primary_image_url, 'detail'),
                'zoom' => ProductImageResolver::resolveVariant($product->primary_image_url, 'zoom'),
            ]);

            return $gallery;
        }

        $logo = ProductImageResolver::defaultPlaceholder();
        $gallery->push([
            'thumbnail' => $logo,
            'card' => $logo,
            'detail' => $logo,
            'zoom' => $logo,
        ]);

        return $gallery;
    }
}
