<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Models\Listing;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $bestListing = null;
        $totalStock = 0;

        if ($this->relationLoaded('variants')) {
            $listings = $this->variants
                ->flatMap(fn ($variant) => $variant->relationLoaded('listings') ? $variant->listings : collect())
                ->filter(fn ($listing): bool => $listing instanceof Listing);

            $totalStock = (int) $listings->sum('stock_quantity');

            $bestListing = $listings
                ->sortBy(function (Listing $listing): array {
                    $effectivePrice = (float) ($listing->effective_price ?? $listing->price);

                    return [$listing->stock_quantity > 0 ? 0 : 1, $effectivePrice];
                })
                ->first();
        }

        $primaryMedia = $bestListing?->relationLoaded('media')
            ? ($bestListing->media->firstWhere('is_primary', true) ?? $bestListing->media->first())
            : null;

        $category = $this->relationLoaded('primaryCategory') ? $this->primaryCategory : null;
        $parentCategory = $category && $category->relationLoaded('parent') ? $category->parent : null;

        $isAr = app()->getLocale() === 'ar';
        $market = $bestListing?->relationLoaded('store') ? $bestListing->store?->market : null;

        return [
            'id' => $this->public_id,
            'slug' => $this->slug ?: $this->public_id,
            'listing_id' => $bestListing?->public_id,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'model' => $this->model,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'catalog_status' => $this->catalog_status?->value,
            'price' => $bestListing ? (float) ($bestListing->effective_price ?? $bestListing->price) : 0.0,
            'original_price' => $bestListing ? (float) $bestListing->price : null,
            'discount_percentage' => $bestListing?->discount_percentage,
            'stock' => $totalStock,
            'stock_quantity' => $totalStock,
            'category_slug' => $parentCategory?->slug ?? $category?->slug,
            'subcategory_slug' => $parentCategory ? $category?->slug : null,
            'image_url' => ProductImageResolver::resolveVariant(
                $primaryMedia?->media_path ?? $this->primary_image_url,
                'card',
                $primaryMedia?->variants
            ),
            'store' => $bestListing?->relationLoaded('store') && $bestListing->store ? [
                'id' => $bestListing->store->public_id,
                'name' => $bestListing->store->name,
                'name_ar' => $bestListing->store->name_ar,
                'name_en' => $bestListing->store->name_en,
                'slug' => $bestListing->store->slug,
                'district' => $market ? ($isAr ? ($market->name_ar ?: $market->name_en) : ($market->name_en ?: $market->name_ar)) : null,
                'district_ar' => $market?->name_ar,
                'district_en' => $market?->name_en,
            ] : null,
            'brand' => $this->whenLoaded('brand', fn () => new BrandResource($this->brand)),
            'category' => $this->whenLoaded('primaryCategory', fn () => new CategoryResource($this->primaryCategory)),
            'variants' => $this->whenLoaded('variants', fn () => ProductVariantResource::collection($this->variants)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
