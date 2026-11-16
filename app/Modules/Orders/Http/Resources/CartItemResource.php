<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $listing = $this->listing;
        $product = $listing?->variant?->product;
        $livePrice = $listing !== null ? (float) $listing->price : (float) $this->unit_price_snapshot;

        return [
            'id' => $this->id,
            'listing_id' => $listing?->public_id,
            'store_id' => $this->store?->public_id,
            'quantity' => $this->quantity,
            'unit_price' => $livePrice,
            'unit_price_snapshot' => (float) $this->unit_price_snapshot,
            'line_total' => round($livePrice * $this->quantity, 2),
            'stock_available' => $listing?->stock_quantity ?? 0,
            'product' => $product ? [
                'id' => $product->public_id,
                'name_ar' => $product->name_ar,
                'name_en' => $product->name_en,
                'brand' => $product->brand?->name,
            ] : null,
        ];
    }
}
