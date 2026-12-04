<?php

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Models\Market;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Market
 */
class MarketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'public_id' => $this->public_id,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'slug' => $this->slug,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'status' => $this->status,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'boundary_coordinates' => $this->boundary_coordinates,
            'banner_image_key' => $this->banner_image_key,
            'image_url' => ProductImageResolver::resolveDistrictImage($this->banner_image_key, $this->slug),
            'city_ar' => $this->whenLoaded('city', fn () => $this->city?->name_ar, 'القاهرة'),
            'city_en' => $this->whenLoaded('city', fn () => $this->city?->name_en ?? $this->city?->name_ar, 'Cairo'),
            'stores_count' => $this->whenCounted('stores'),
            'opening_hours_note' => $this->opening_hours_note,
        ];
    }
}
