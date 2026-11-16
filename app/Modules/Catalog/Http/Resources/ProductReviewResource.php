<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProductReview
 */
class ProductReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'product_id' => $this->whenLoaded('product', fn () => $this->product?->public_id),
            'product_name_ar' => $this->whenLoaded('product', fn () => $this->product?->name_ar),
            'product_name_en' => $this->whenLoaded('product', fn () => $this->product?->name_en),
            'store' => $this->whenLoaded('store', fn () => $this->store ? [
                'id' => $this->store->public_id,
                'name_ar' => $this->store->name_ar,
                'name_en' => $this->store->name_en,
            ] : null),
            'author' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->public_id,
                'name' => $this->user->name,
            ] : null),
            'rating' => $this->rating,
            'title' => $this->title,
            'comment' => $this->comment,
            'is_verified_purchase' => (bool) $this->is_verified_purchase,
            'status' => $this->status?->value ?? $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
