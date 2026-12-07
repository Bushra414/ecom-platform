<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Listings\Models\Listing;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Listing
 */
class OfferResource extends JsonResource
{
    public function __construct(
        Listing $resource,
        private readonly ?int $lowestPriceListingId = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAr = app()->getLocale() === 'ar';
        $primaryMedia = $this->media->firstWhere('is_primary', true) ?? $this->media->first();
        $effectivePrice = (float) ($this->effective_price ?? $this->price);
        $originalPrice = (float) $this->price;

        $warrantyLabel = null;
        if ($this->warranty && $this->warranty->warranty_type !== 'none') {
            $warrantyLabel = $isAr
                ? ($this->warranty->terms_ar ?: $this->warranty->terms_en)
                : ($this->warranty->terms_en ?: $this->warranty->terms_ar);

            if (! $warrantyLabel) {
                $months = $this->warranty->months;
                $type = $this->warranty->warranty_type;
                $warrantyLabel = $isAr
                    ? ($months ? "ضمان {$months} شهر" : 'ضمان معتمد')
                    : ($months ? "{$months}-month {$type} warranty" : ucfirst((string) $type).' warranty');
            }
        }

        $market = $this->store?->market;
        $districtLabel = $market
            ? ($isAr ? ($market->name_ar ?: $market->name_en) : ($market->name_en ?: $market->name_ar))
            : null;

        return [
            'listing_id' => $this->public_id,
            'variant_id' => $this->variant?->public_id,
            'price' => $effectivePrice,
            'original_price' => $originalPrice,
            'discount_percentage' => $this->discount_percentage,
            'stock_quantity' => (int) $this->stock_quantity,
            'condition' => $this->condition?->value ?? 'new',
            'warranty' => $warrantyLabel,
            'warranty_ar' => $this->warranty?->terms_ar,
            'warranty_en' => $this->warranty?->terms_en,
            'is_buy_box' => $this->id === $this->lowestPriceListingId,
            'store' => [
                'id' => $this->store?->public_id,
                'name' => $this->store?->name,
                'name_ar' => $this->store?->name_ar,
                'name_en' => $this->store?->name_en,
                'slug' => $this->store?->slug,
                'logo_url' => ProductImageResolver::resolve($this->store?->logo_path),
                'district' => $districtLabel,
                'district_ar' => $market?->name_ar,
                'district_en' => $market?->name_en,
                'address' => $this->store?->location?->address_text,
                'is_verified' => $this->store?->verification_status?->value === 'verified',
            ],
            'image_url' => ProductImageResolver::resolveVariant(
                $primaryMedia?->media_path,
                'card',
                $primaryMedia?->variants
            ),
        ];
    }
}
