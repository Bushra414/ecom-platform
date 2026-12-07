<?php

namespace App\Modules\Negotiations\Http\Resources;

use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Negotiations\Models\NegotiationMessage;
use App\Modules\Negotiations\Models\NegotiationOffer;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Negotiation
 */
class NegotiationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();
        $listing = $this->relationLoaded('listing') ? $this->listing : null;
        $product = $listing?->variant?->product ?? ($this->relationLoaded('product') ? $this->product : null);
        $media = $listing !== null && $listing->relationLoaded('media') ? $listing->media->first() : null;
        $viewer = $request->user();
        $isMerchantViewer = $viewer !== null && $viewer->merchantMemberships()
            ->where('merchant_id', $this->merchant_id)
            ->where('status', 'active')
            ->exists();

        $commissionPreview = null;
        if ($isMerchantViewer && $this->relationLoaded('suborder') && $this->suborder !== null) {
            $suborder = $this->suborder;
            $rate = app(OrderFulfillmentService::class)->resolveCommissionRate($suborder);
            $orig = (float) ($this->original_unit_price ?? $suborder->subtotal);
            $origComm = round($orig * ($rate / 100), 2);
            $origNet = round($orig - $origComm, 2);
            $prop = $this->accepted_unit_price ?? $this->proposed_unit_price;
            $propFloat = $prop !== null ? (float) $prop : null;
            $propComm = $propFloat !== null ? round($propFloat * ($rate / 100), 2) : null;
            $propNet = $propFloat !== null ? round($propFloat - $propComm, 2) : null;

            $suborder->loadMissing('items.listing');
            $hasAllCosts = $suborder->items->isNotEmpty()
                && $suborder->items->every(fn ($item): bool => $item->listing?->cost_price !== null);
            $costBasis = $hasAllCosts
                ? round((float) $suborder->items->sum(fn ($item): float => (float) $item->listing->cost_price * (int) $item->quantity), 2)
                : null;

            $commissionPreview = [
                'commission_rate' => $rate,
                'original_subtotal' => $orig,
                'original_commission' => $origComm,
                'original_net' => $origNet,
                'proposed_total' => $propFloat,
                'proposed_commission' => $propComm,
                'proposed_net' => $propNet,
                'cost_basis' => $costBasis,
                'original_net_profit' => $costBasis !== null ? round($origNet - $costBasis, 2) : null,
                'proposed_net_profit' => ($costBasis !== null && $propNet !== null) ? round($propNet - $costBasis, 2) : null,
            ];
        }

        return [
            'id' => $this->public_id,
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->status?->label($locale) ?? (string) $this->status,
            'is_interactable' => $this->isInteractable(),
            'locked_at' => $this->locked_at?->toIso8601String(),
            'commission_preview' => $this->when($isMerchantViewer && $commissionPreview !== null, $commissionPreview),
            'last_offer_by' => $this->last_offer_by,
            'quantity' => $this->quantity,
            'selected_color' => $this->selected_color,
            'original_unit_price' => $this->original_unit_price !== null ? (float) $this->original_unit_price : null,
            'proposed_unit_price' => $this->proposed_unit_price !== null ? (float) $this->proposed_unit_price : null,
            'accepted_unit_price' => $this->accepted_unit_price !== null ? (float) $this->accepted_unit_price : null,
            'original_total' => $this->original_unit_price !== null ? (float) $this->original_unit_price : null,
            'proposed_total' => $this->proposed_unit_price !== null ? (float) $this->proposed_unit_price : null,
            'accepted_total' => $this->accepted_unit_price !== null ? (float) $this->accepted_unit_price : null,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? [
                'id' => $this->customer->public_id,
                'name' => $this->customer->name,
            ] : null),
            'store' => $this->whenLoaded('store', fn () => $this->store ? [
                'id' => $this->store->public_id,
                'name_ar' => $this->store->name_ar,
                'name_en' => $this->store->name_en,
                'slug' => $this->store->slug,
                'market_name' => $locale === 'ar'
                    ? $this->store->market?->name_ar
                    : ($this->store->market?->name_en ?? $this->store->market?->name_ar),
            ] : null),
            'order' => $this->whenLoaded('order', fn () => $this->order ? [
                'id' => $this->order->public_id,
                'order_number' => $this->order->order_number,
                'total_amount' => (float) $this->order->total_amount,
                'status' => $this->order->status?->value ?? (string) $this->order->status,
            ] : null),
            'suborder' => $this->whenLoaded('suborder', fn () => $this->suborder ? [
                'id' => $this->suborder->public_id,
                'suborder_number' => $this->suborder->suborder_number,
                'status' => $this->suborder->status,
                'total_amount' => (float) $this->suborder->total_amount,
            ] : null),
            'listing' => $listing ? [
                'id' => $listing->public_id,
                'product_id' => $product?->public_id,
                'product_slug' => $product?->slug,
                'product_name_ar' => $product?->name_ar,
                'product_name_en' => $product?->name_en,
                'effective_price' => (float) $listing->effective_price,
                'stock_quantity' => $listing->stock_quantity,
                'image_url' => $media !== null
                    ? ProductImageResolver::resolveVariant($media->object_key, 'thumbnail', $media->variants)
                    : ProductImageResolver::resolve($product?->primary_image_key),
            ] : null,
            'converted_order' => $this->whenLoaded('convertedOrder', fn () => $this->convertedOrder ? [
                'id' => $this->convertedOrder->public_id,
                'order_number' => $this->convertedOrder->order_number,
            ] : null),
            'offers' => $this->whenLoaded('offers', fn () => $this->offers->map(fn (NegotiationOffer $offer): array => [
                'id' => $offer->public_id,
                'sender_role' => $offer->sender_role,
                'sender_name' => $offer->sender?->name,
                'listing_id' => $offer->listing?->public_id,
                'offered_unit_price' => (float) $offer->offered_unit_price,
                'quantity' => $offer->quantity,
                'status' => $offer->status,
                'note' => $offer->note,
                'created_at' => $offer->created_at?->toIso8601String(),
            ])->values()->all()),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn (NegotiationMessage $message): array => [
                'id' => $message->public_id,
                'sender_role' => $message->sender_role,
                'sender_name' => $message->sender?->name,
                'body' => $message->body,
                'read_at' => $message->read_at?->toIso8601String(),
                'attached_order' => $message->attachedOrder ? [
                    'id' => $message->attachedOrder->public_id,
                    'order_number' => $message->attachedOrder->order_number,
                    'total_amount' => (float) $message->attachedOrder->total_amount,
                ] : null,
                'attached_suborder' => $message->attachedSuborder ? [
                    'id' => $message->attachedSuborder->public_id,
                    'suborder_number' => $message->attachedSuborder->suborder_number,
                    'total_amount' => (float) $message->attachedSuborder->total_amount,
                ] : null,
                'attached_listing' => $message->attachedListing ? [
                    'id' => $message->attachedListing->public_id,
                    'product_name_ar' => $message->attachedListing->variant?->product?->name_ar,
                    'product_name_en' => $message->attachedListing->variant?->product?->name_en,
                    'effective_price' => (float) $message->attachedListing->effective_price,
                    'image_url' => ProductImageResolver::resolve(
                        $message->attachedListing->media?->first()?->object_key
                        ?? $message->attachedListing->variant?->product?->primary_image_key
                    ),
                ] : null,
                'created_at' => $message->created_at?->toIso8601String(),
            ])->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
