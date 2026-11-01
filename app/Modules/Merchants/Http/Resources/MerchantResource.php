<?php

namespace App\Modules\Merchants\Http\Resources;

use App\Modules\Merchants\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Merchant
 */
class MerchantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'display_name' => $this->display_name,
            'legal_name' => $this->legal_name,
            'business_type' => $this->business_type?->value,
            'description' => $this->description,
            'logo_key' => $this->logo_key,
            'verification_status' => $this->verification_status?->value,
            'status' => $this->status?->value,
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($c) => [
                'id' => $c->id,
                'name_ar' => $c->name_ar,
                'name_en' => $c->name_en,
                'slug' => $c->slug,
                'is_primary' => (bool) ($c->pivot->is_primary ?? false),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
