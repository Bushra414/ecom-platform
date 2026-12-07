<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Listings\Models\Listing;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Wishlist
 */
class WishlistItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Listing|null $bestListing */
        $bestListing = $this->getAttribute('best_active_listing');
        $product = $this->product;
        $isAr = app()->getLocale() === 'ar';
        $activeOffersCount = (int) ($this->getAttribute('active_offers_count') ?? 0);
        $isAvailable = $product !== null
            && $product->catalog_status === CatalogStatus::Active
            && $bestListing !== null
            && $bestListing->stock_quantity > 0;

        $primaryMedia = $bestListing?->relationLoaded('media')
            ? ($bestListing->media->firstWhere('is_primary', true) ?? $bestListing->media->first())
            : null;
        $market = $bestListing?->store?->market;

        return [
            'id' => $this->id,
            'product_id' => $product?->public_id,
            'slug' => $product?->slug ?: $product?->public_id,
            'listing_id' => $bestListing?->public_id,
            'name_ar' => $product?->name_ar ?? 'منتج غير متاح',
            'name_en' => $product?->name_en ?? $product?->name_ar ?? 'Unavailable Product',
            'product_name_ar' => $product?->name_ar,
            'product_name_en' => $product?->name_en,
            'brand' => $product?->brand?->name,
            'active_offers_count' => $activeOffersCount,
            'is_available' => $isAvailable,
            'price' => $bestListing ? (float) ($bestListing->effective_price ?? $bestListing->price) : 0.0,
            'original_price' => $bestListing ? (float) $bestListing->price : null,
            'discount_percentage' => $bestListing?->discount_percentage,
            'lowest_price' => $bestListing ? (float) ($bestListing->effective_price ?? $bestListing->price) : null,
            'stock' => $bestListing ? (int) $bestListing->stock_quantity : 0,
            'best_listing_id' => $bestListing?->public_id,
            'image_url' => ProductImageResolver::resolveVariant(
                $primaryMedia?->media_path ?? $product?->primary_image_url,
                'card',
                $primaryMedia?->variants
            ),
            'store' => $bestListing?->store ? [
                'id' => $bestListing->store->public_id,
                'name' => $bestListing->store->name,
                'slug' => $bestListing->store->slug,
                'district' => $market ? ($isAr ? ($market->name_ar ?: $market->name_en) : ($market->name_en ?: $market->name_ar)) : null,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
