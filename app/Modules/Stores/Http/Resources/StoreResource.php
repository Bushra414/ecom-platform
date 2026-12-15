<?php

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Store
 */
class StoreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'merchant_id' => $this->merchant?->public_id,
            'store_type_id' => $this->store_type_id,
            'governorate_id' => $this->governorate_id,
            'city_id' => $this->city_id,
            'district' => $this->district,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'slug' => $this->slug,
            'description' => $this->description,
            'contact_phone' => $this->contact_phone,
            'status' => $this->status?->value,
            'verification_status' => $this->verification_status?->value,
            'rejection_reason' => $this->rejection_reason,
            'visibility' => $this->visibility?->value,
            'market' => $this->whenLoaded('market', fn () => new MarketResource($this->market)),
            'location' => $this->whenLoaded('location', fn () => $this->location ? [
                'address_text' => $this->location->address_text,
                'plus_code' => $this->location->plus_code,
                'latitude' => $this->location->latitude,
                'longitude' => $this->location->longitude,
            ] : null),
            'hours' => $this->whenLoaded('hours', fn () => $this->hours->map(fn ($h) => [
                'weekday' => $h->weekday,
                'opens_at' => $h->opens_at,
                'closes_at' => $h->closes_at,
                'is_closed' => (bool) $h->is_closed,
            ])),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($c) => [
                'id' => $c->id,
                'name_ar' => $c->name_ar,
                'name_en' => $c->name_en,
                'slug' => $c->slug,
                'is_primary' => (bool) ($c->pivot->is_primary ?? false),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
