<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\OrderItem;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $listing = $this->relationLoaded('listing') ? $this->listing : null;
        $media = $listing !== null && $listing->relationLoaded('media')
            ? $listing->media->first()
            : null;
        $fallbackUrl = $listing !== null && $listing->relationLoaded('variant')
            ? $listing->variant?->product?->primary_image_url
            : null;

        return [
            'id' => $this->id,
            'listing_id' => $this->whenLoaded('listing', fn () => $this->listing?->public_id),
            'product_id' => $this->whenLoaded('listing', fn () => $this->listing?->variant?->product?->public_id),
            'product_name_ar' => $this->product_name_ar,
            'product_name_en' => $this->product_name_en,
            'selected_color' => $this->selected_color,
            'image_url' => $media !== null
                ? ProductImageResolver::resolveVariant($media->object_key, 'thumbnail', $media->variants)
                : ($fallbackUrl ? ProductImageResolver::resolve($fallbackUrl) : ProductImageResolver::defaultPlaceholder()),
            'unit_price' => (float) $this->unit_price,
            'quantity' => $this->quantity,
            'total_price' => (float) $this->total_price,
        ];
    }
}
