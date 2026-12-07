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

        $hasReview = $this->relationLoaded('reviews') && $this->reviews->isNotEmpty();
        $firstReview = $hasReview ? $this->reviews->first() : null;
        $suborder = $this->relationLoaded('suborder') ? $this->suborder : null;
        $canReview = $suborder !== null && $suborder->isDelivered() && ! $hasReview;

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
            'pricing_source' => $this->pricing_source ?? 'catalog',
            'reviewed' => $hasReview,
            'can_review' => $canReview,
            'review' => $firstReview ? [
                'id' => $firstReview->public_id,
                'rating' => $firstReview->rating,
                'title' => $firstReview->title,
                'comment' => $firstReview->comment,
            ] : null,
        ];
    }
}
