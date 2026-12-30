<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Enums\WeightRange;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Models\SuborderStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Suborder
 */
class MerchantSuborderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $order = $this->relationLoaded('order') ? $this->order : null;
        $customer = $order && $order->relationLoaded('customer') ? $order->customer : null;
        $store = $this->relationLoaded('store') ? $this->store : null;

        $weightEnum = $this->weight_range ? WeightRange::tryFrom((string) $this->weight_range) : null;

        return [
            'id' => $this->public_id,
            'suborder_number' => $this->suborder_number,
            'order_number' => $order?->order_number,
            'status' => $this->status,
            'status_label_ar' => $this->statusLabelAr(),
            'status_label_en' => $this->statusLabelEn(),
            'fulfillment_type' => $this->fulfillment_type,
            'payment_method' => is_object($order?->payment_method) ? $order->payment_method->value : $order?->payment_method,
            'payment_status' => is_object($order?->payment_status) ? $order->payment_status->value : $order?->payment_status,
            'subtotal' => (string) $this->subtotal,
            'shipping_fee' => (string) $this->shipping_fee,
            'total_amount' => (string) $this->total_amount,
            'currency' => 'EGP',
            'weight_range' => $this->weight_range,
            'weight_range_label' => $weightEnum?->label(),
            'estimated_weight_kg' => $this->estimated_weight_kg !== null ? (float) $this->estimated_weight_kg : null,
            'tracking_number' => $this->tracking_number,
            'notes' => $this->notes,
            'customer_notes' => $order?->customer_notes,
            'cancellation_reason' => $this->cancellation_reason,
            'delivery_otp_verified_at' => $this->delivery_otp_verified_at?->toIso8601String(),
            'has_open_dispute' => $this->relationLoaded('refundRequests')
                ? $this->refundRequests->whereIn('status', ['pending', 'under_review'])->isNotEmpty()
                : false,
            'store' => $store ? [
                'id' => $store->public_id,
                'name_ar' => $store->name_ar,
                'name_en' => $store->name_en,
            ] : null,
            'customer' => $customer ? [
                'name' => trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')),
                'phone' => $customer->phone,
            ] : null,
            'driver' => $this->driver ? (function (): array {
                $assignment = $this->relationLoaded('deliveryAssignments')
                    ? $this->deliveryAssignments->firstWhere('driver_id', $this->driver_id)
                    : null;
                $stop = $assignment !== null && $assignment->relationLoaded('stops')
                    ? $assignment->stops->firstWhere('suborder_id', $this->id)
                    : null;
                $hasStops = $assignment !== null && $assignment->relationLoaded('stops') && $assignment->stops->isNotEmpty();
                $pickupCode = $hasStops
                    ? $stop?->revealPickupCode()
                    : $assignment?->revealPickupCode();

                return [
                    'id' => $this->driver->public_id,
                    'name_ar' => $this->driver->name_ar,
                    'name_en' => $this->driver->name_en,
                    'phone' => $this->driver->phone,
                    'vehicle_plate' => $this->driver->activeVehicle?->plate_number,
                    'assignment_status' => $assignment?->status,
                    'stop_status' => $stop?->status,
                    'pickup_handoff_code' => $pickupCode,
                ];
            })() : null,
            'delivery_address' => $this->fulfillment_type === 'courier_delivery'
                ? $order?->shipping_address
                : null,
            'items_count' => $this->relationLoaded('items') ? (int) $this->items->sum('quantity') : 0,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(function (OrderItem $item): array {
                return [
                    'id' => $item->id,
                    'product_name_ar' => $item->product_name_ar,
                    'product_name_en' => $item->product_name_en,
                    'seller_sku' => $item->relationLoaded('listing') ? $item->listing?->seller_sku : null,
                    'selected_color' => $item->selected_color,
                    'unit_price' => (string) $item->unit_price,
                    'quantity' => (int) $item->quantity,
                    'total_price' => (string) $item->total_price,
                    'pricing_source' => $item->pricing_source,
                    'is_negotiated' => $item->negotiation_id !== null,
                ];
            })->values()->all()),
            'allowed_transitions' => $this->allowedTransitions(),
            'can_verify_pickup_otp' => $this->fulfillment_type === 'store_pickup'
                && $this->status === 'ready_for_pickup'
                && empty($this->delivery_otp_verified_at),
            'active_negotiation' => $this->whenLoaded('negotiations', function () {
                $neg = $this->negotiations->first();
                if (! $neg) {
                    return null;
                }

                return [
                    'id' => $neg->public_id,
                    'status' => $neg->status?->value ?? (string) $neg->status,
                    'last_offer_by' => $neg->last_offer_by,
                    'original_unit_price' => $neg->original_unit_price !== null ? (float) $neg->original_unit_price : null,
                    'proposed_unit_price' => $neg->proposed_unit_price !== null ? (float) $neg->proposed_unit_price : null,
                    'accepted_unit_price' => $neg->accepted_unit_price !== null ? (float) $neg->accepted_unit_price : null,
                    'is_interactable' => $neg->isInteractable(),
                ];
            }),
            'status_history' => $this->whenLoaded('statusHistory', fn () => $this->statusHistory->map(function (SuborderStatusHistory $h): array {
                return [
                    'from_status' => $h->from_status,
                    'to_status' => $h->to_status,
                    'actor_type' => $h->actor_type,
                    'actor_name' => $h->relationLoaded('actor')
                        ? trim(($h->actor?->first_name ?? '').' '.($h->actor?->last_name ?? ''))
                        : null,
                    'notes' => $h->notes,
                    'created_at' => $h->created_at?->toIso8601String(),
                ];
            })->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Authoritative next status transitions exposed to the Merchant App.
     *
     * @return array<int, string>
     */
    private function allowedTransitions(): array
    {
        $isPickup = $this->fulfillment_type === 'store_pickup';

        return match ($this->status) {
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['in_preparation', 'cancelled'],
            'in_preparation', 'preparing' => [
                $isPickup ? 'ready_for_pickup' : 'handed_to_courier',
                'cancelled',
            ],
            default => [],
        };
    }
}
