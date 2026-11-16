<?php

namespace App\Modules\Orders\Http\Resources;

use App\Modules\Orders\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustomerAddress
 */
class CustomerAddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'governorate_id' => $this->governorate_id,
            'governorate' => $this->whenLoaded('governorate', fn () => $this->governorate ? [
                'id' => $this->governorate->id,
                'name_ar' => $this->governorate->name_ar,
                'name_en' => $this->governorate->name_en,
            ] : null),
            'city_id' => $this->city_id,
            'city' => $this->whenLoaded('city', fn () => $this->city ? [
                'id' => $this->city->id,
                'name_ar' => $this->city->name_ar,
                'name_en' => $this->city->name_en,
            ] : null),
            'street_address' => $this->street_address,
            'building_no' => $this->building_no,
            'floor_no' => $this->floor_no,
            'apartment_no' => $this->apartment_no,
            'landmark' => $this->landmark,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'is_default' => (bool) $this->is_default,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
