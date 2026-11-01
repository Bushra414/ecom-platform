<?php

namespace App\Modules\Merchants\Http\Resources;

use App\Modules\Merchants\Models\MerchantDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MerchantDocument
 */
class MerchantDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'document_type' => $this->document_type,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'file_size_bytes' => $this->file_size_bytes,
            'status' => $this->status,
            'uploaded_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
