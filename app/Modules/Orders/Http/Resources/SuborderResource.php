<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\Suborder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Suborder
 */
class SuborderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'suborder_number' => $this->suborder_number,
            'status' => $this->status,
            'status_label' => app()->getLocale() === 'ar' ? $this->statusLabelAr() : $this->statusLabelEn(),
            'fulfillment_type' => $this->fulfillment_type,
            'pickup_code' => $this->pickup_code,
            'delivery_otp' => $this->revealCustomerHandoverOtp(),
            'delivery_otp_active' => $this->isHandoverOtpWindowActive(),
            'delivery_otp_verified_at' => $this->delivery_otp_verified_at?->toIso8601String(),
            'estimated_weight_kg' => (float) ($this->estimated_weight_kg ?? 0),
            'weight_range' => $this->weight_range,
            'can_cancel' => $this->canBeCancelledByCustomer(),
            'can_request_return' => $this->canRequestReturn() && ! $this->hasOpenRefundClaim(),
            'has_open_refund' => $this->hasOpenRefundClaim(),
            'remaining_refundable_amount' => $this->remainingRefundableAmount(),
            'subtotal' => (float) $this->subtotal,
            'shipping_fee' => (float) $this->shipping_fee,
            'total_amount' => (float) $this->total_amount,
            'store' => $this->whenLoaded('store', fn () => $this->store ? [
                'id' => $this->store->public_id,
                'name_ar' => $this->store->name_ar,
                'name_en' => $this->store->name_en,
                'slug' => $this->store->slug,
                'market' => $this->store->relationLoaded('market') && $this->store->market ? [
                    'name_ar' => $this->store->market->name_ar,
                    'name_en' => $this->store->market->name_en,
                ] : null,
            ] : null),
            'delivery_estimate' => $this->whenLoaded('deliveryPriceEstimate', fn () => $this->deliveryPriceEstimate ? [
                'id' => $this->deliveryPriceEstimate->public_id,
                'distance_km' => (float) $this->deliveryPriceEstimate->route_distance_km,
                'duration_minutes' => (float) $this->deliveryPriceEstimate->route_duration_minutes,
                'suggested_price' => (float) $this->deliveryPriceEstimate->suggested_price,
            ] : null),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'active_negotiation' => $this->whenLoaded('negotiations', function () {
                $neg = $this->negotiations->first(fn ($n) => ! in_array($n->status?->value ?? (string) $n->status, ['cancelled'], true))
                    ?? $this->negotiations->first();

                if ($neg === null) {
                    return null;
                }

                $locale = app()->getLocale();

                return [
                    'id' => $neg->public_id,
                    'status' => $neg->status?->value ?? (string) $neg->status,
                    'status_label' => $neg->status?->label($locale) ?? (string) $neg->status,
                    'last_offer_by' => $neg->last_offer_by,
                    'original_total' => $neg->original_unit_price !== null ? (float) $neg->original_unit_price : null,
                    'proposed_total' => $neg->proposed_unit_price !== null ? (float) $neg->proposed_unit_price : null,
                    'accepted_total' => $neg->accepted_unit_price !== null ? (float) $neg->accepted_unit_price : null,
                ];
            }),
            'status_history' => SuborderStatusHistoryResource::collection($this->whenLoaded('statusHistory')),
            'refund_requests' => RefundRequestResource::collection($this->whenLoaded('refundRequests')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
