<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\OrderItem;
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
        return [
            'id' => $this->id,
            'listing_id' => $this->whenLoaded('listing', fn () => $this->listing?->public_id),
            'product_id' => $this->whenLoaded('listing', fn () => $this->listing?->variant?->product?->public_id),
            'product_name_ar' => $this->product_name_ar,
            'product_name_en' => $this->product_name_en,
            'unit_price' => (float) $this->unit_price,
            'quantity' => $this->quantity,
            'total_price' => (float) $this->total_price,
        ];
    }
}
