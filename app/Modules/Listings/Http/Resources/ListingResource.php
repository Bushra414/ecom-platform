<?php

namespace App\Modules\Listings\Http\Resources;

use App\Modules\Catalog\Http\Resources\ProductVariantResource;
use App\Modules\Listings\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'store_id' => $this->store?->public_id,
            'merchant_id' => $this->merchant?->public_id,
            'price' => (string) $this->price,
            'compare_at_price' => $this->compare_at_price ? (string) $this->compare_at_price : null,
            'currency' => $this->currency,
            'condition' => $this->condition?->value,
            'condition_label' => $this->condition?->label(),
            'status' => $this->status?->value,
            'visibility' => $this->visibility?->value,
            'stock_quantity' => $this->stock_quantity,
            'seller_sku' => $this->seller_sku,
            'rejection_reason' => $this->rejection_reason,
            'variant' => $this->whenLoaded('variant', fn () => new ProductVariantResource($this->variant)),
            'product' => $this->when(
                $this->relationLoaded('variant') && $this->variant->relationLoaded('product'),
                fn () => [
                    'id' => $this->variant->product->public_id,
                    'name_ar' => $this->variant->product->name_ar,
                    'name_en' => $this->variant->product->name_en,
                    'model' => $this->variant->product->model,
                    'brand' => $this->variant->product->brand?->name,
                ]
            ),
            'warranty' => $this->whenLoaded('warranty', fn () => $this->warranty ? [
                'type' => $this->warranty->warranty_type,
                'months' => $this->warranty->months,
                'terms_ar' => $this->warranty->terms_ar,
                'terms_en' => $this->warranty->terms_en,
            ] : null),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'key' => $m->object_key,
                'url' => $m->url,
                'sort_order' => $m->sort_order,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
