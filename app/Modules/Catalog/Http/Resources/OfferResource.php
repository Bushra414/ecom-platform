<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Listings\Models\Listing;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class OfferResource extends JsonResource
{
    public function __construct(
        Listing $resource,
        private readonly ?int $lowestPriceListingId = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $primaryMedia = $this->media->firstWhere('is_primary', true) ?? $this->media->first();
        $effectivePrice = (float) ($this->effective_price ?? $this->price);
        $originalPrice = (float) $this->price;

        return [
            'listing_id' => $this->public_id,
            'variant_id' => $this->variant?->public_id,
            'price' => $effectivePrice,
            'original_price' => $originalPrice,
            'discount_percentage' => $this->discount_percentage,
            'stock_quantity' => (int) $this->stock_quantity,
            'condition' => $this->condition?->value ?? 'new',
            'warranty' => $this->warranty?->title_ar ?? $this->warranty?->title_en,
            'is_buy_box' => $this->id === $this->lowestPriceListingId,
            'store' => [
                'id' => $this->store?->public_id,
                'name' => $this->store?->name,
                'slug' => $this->store?->slug,
                'logo_url' => ProductImageResolver::resolve($this->store?->logo_path),
                'district' => $this->store?->market?->name_ar ?? $this->store?->market?->name_en,
                'address' => $this->store?->location?->address_text,
                'is_verified' => $this->store?->verification_status?->value === 'verified',
            ],
            'image_url' => ProductImageResolver::resolveVariant(
                $primaryMedia?->media_path,
                'card',
                $primaryMedia?->variants
            ),
        ];
    }
}
