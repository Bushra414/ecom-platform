<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\RefundRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RefundRequest
 */
class RefundRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'order_id' => $this->whenLoaded('order', fn () => $this->order?->public_id),
            'suborder_id' => $this->whenLoaded('suborder', fn () => $this->suborder?->public_id),
            'reason' => $this->reason,
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'merchant_response' => $this->merchant_response,
            'merchant_notes' => $this->merchant_notes,
            'evidence_media' => $this->evidence_media,
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
