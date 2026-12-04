<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\RefundRequest;
use App\Services\ProductImageResolver;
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
        $evidenceUrls = collect($this->evidence_media ?? [])
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->map(fn (string $path): string => ProductImageResolver::resolve($path))
            ->values()
            ->all();

        $merchantEvidenceUrls = collect($this->merchant_evidence_media ?? [])
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->map(fn (string $path): string => ProductImageResolver::resolve($path))
            ->values()
            ->all();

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
            'admin_notes' => $this->admin_notes,
            'evidence_media' => $evidenceUrls,
            'merchant_evidence_media' => $merchantEvidenceUrls,
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
