<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'order_number' => $this->order_number,
            'status' => $this->status?->value ?? $this->status,
            'status_label' => $this->statusLabel(),
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'subtotal' => (float) $this->subtotal,
            'merchandise_subtotal' => (float) $this->subtotal,
            'shipping_fee' => (float) $this->shipping_fee,
            'delivery_distance_km' => $this->delivery_distance_km !== null ? (float) $this->delivery_distance_km : null,
            'delivery_rate_per_km' => (float) ($this->delivery_pricing_snapshot_json['rate_per_km'] ?? 11.00),
            'gross_delivery_cost' => (float) ($this->gross_delivery_cost ?? $this->shipping_fee),
            'subsidy_applied' => (float) ($this->platform_delivery_subsidy ?? 0) > 0,
            'platform_delivery_subsidy' => (float) ($this->platform_delivery_subsidy ?? 0),
            'subsidy_amount' => (float) ($this->platform_delivery_subsidy ?? 0),
            'customer_delivery_contribution' => (float) ($this->customer_delivery_contribution ?? $this->shipping_fee),
            'subsidy_tier' => $this->delivery_pricing_snapshot_json['applied_subsidy_rule'] ?? null,
            'subsidy_percentage' => (float) ($this->delivery_pricing_snapshot_json['subsidy_percentage'] ?? 0),
            'subsidy_cap' => $this->delivery_pricing_snapshot_json['subsidy_cap'] ?? null,
            'delivery_pricing_breakdown' => $this->delivery_pricing_snapshot_json,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'total_payable' => (float) $this->total_amount,
            'shipping_address' => $this->shipping_address,
            'delivery_otp' => $this->revealCustomerHandoverOtp(),
            'customer_notes' => $this->customer_notes,
            'suborders' => SuborderResource::collection($this->whenLoaded('suborders')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
