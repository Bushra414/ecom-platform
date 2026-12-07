<?php

namespace App\Modules\Listings\Data;

use App\Modules\Listings\Enums\ProductCondition;
use Illuminate\Http\Request;

readonly class UpdateListingData
{
    /**
     * @param  array<string>|null  $mediaKeys
     */
    public function __construct(
        public ?float $price = null,
        public ?float $compareAtPrice = null,
        public ?float $costPrice = null,
        public ?ProductCondition $condition = null,
        public ?int $stockQuantity = null,
        public ?string $sellerSku = null,
        public ?string $warrantyType = null,
        public ?int $warrantyMonths = null,
        public ?string $warrantyTermsAr = null,
        public ?string $warrantyTermsEn = null,
        public ?array $mediaKeys = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $condition = $request->filled('condition')
            ? ProductCondition::tryFrom($request->input('condition'))
            : null;

        return new self(
            price: $request->filled('price') ? (float) $request->input('price') : null,
            compareAtPrice: $request->has('compare_at_price') ? ($request->filled('compare_at_price') ? (float) $request->input('compare_at_price') : null) : null,
            costPrice: $request->has('cost_price') ? ($request->filled('cost_price') ? (float) $request->input('cost_price') : null) : null,
            condition: $condition,
            stockQuantity: $request->filled('stock_quantity') ? (int) $request->input('stock_quantity') : null,
            sellerSku: $request->has('seller_sku') ? $request->input('seller_sku') : null,
            warrantyType: $request->has('warranty_type') ? $request->input('warranty_type') : null,
            warrantyMonths: $request->has('warranty_months') ? ($request->filled('warranty_months') ? (int) $request->input('warranty_months') : null) : null,
            warrantyTermsAr: $request->has('warranty_terms_ar') ? $request->input('warranty_terms_ar') : null,
            warrantyTermsEn: $request->has('warranty_terms_en') ? $request->input('warranty_terms_en') : null,
            mediaKeys: $request->has('media_keys') ? (array) $request->input('media_keys') : null,
        );
    }
}
