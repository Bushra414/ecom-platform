<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Wishlist;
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
        $bestListing = $this->getAttribute('best_active_listing');

        return [
            'id' => $this->id,
            'product_id' => $this->product?->public_id,
            'product_name_ar' => $this->product?->name_ar,
            'product_name_en' => $this->product?->name_en,
            'brand' => $this->product?->brand?->name,
            'active_offers_count' => (int) ($this->getAttribute('active_offers_count') ?? 0),
            'lowest_price' => $bestListing ? (float) $bestListing->price : null,
            'best_listing_id' => $bestListing?->public_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
