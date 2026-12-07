<?php

namespace App\Modules\Orders\Http\Resources;

use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Expects structured array output from CartService::summarize().
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summary = $this->resource;

        return [
            'id' => $summary['cart_id'],
            'currency' => $summary['currency'],
            'item_count' => $summary['item_count'],
            'unique_count' => $summary['unique_count'],
            'subtotal' => $summary['subtotal'],
            'has_blocking_issues' => $summary['has_blocking_issues'],
            'stores' => $summary['stores']->map(fn (array $group): array => [
                'store_id' => $group['store_id'],
                'store_name_ar' => $group['store_name_ar'],
                'store_name_en' => $group['store_name_en'],
                'market_name_ar' => $group['market_name_ar'],
                'market_name_en' => $group['market_name_en'],
                'subtotal' => $group['subtotal'],
                'items' => collect($group['items'])->map(fn (array $line): array => [
                    'id' => $line['cart_item']->id,
                    'listing_id' => $line['listing']?->public_id,
                    'product_id' => $line['product']?->public_id,
                    'product_slug' => $line['product']?->slug,
                    'product_name_ar' => $line['product']?->name_ar,
                    'product_name_en' => $line['product']?->name_en,
                    'brand' => $line['product']?->brand?->name,
                    'image_url' => ProductImageResolver::resolve(
                        $line['listing']?->media?->first()?->object_key ?? $line['product']?->primary_image_key
                    ),
                    'selected_color' => $line['selected_color'],
                    'negotiation_id' => $line['negotiation_public_id'] ?? null,
                    'pricing_source' => $line['pricing_source'] ?? 'catalog',
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                    'stock_available' => $line['stock_available'],
                    'price_changed' => $line['price_changed'],
                    'has_issue' => $line['has_issue'],
                    'issue_message' => $line['issue_message'],
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
