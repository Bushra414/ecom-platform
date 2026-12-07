<?php

namespace App\Modules\Listings\Data;

use App\Modules\Listings\Enums\ProductCondition;
use Illuminate\Http\Request;

readonly class CreateListingData
{
    /**
     * @param  array<string>  $mediaKeys
     * @param  array<mixed>  $colorStocks
     */
    public function __construct(
        public int $productVariantId,
        public float $price,
        public ?float $compareAtPrice = null,
        public ?float $costPrice = null,
        public ProductCondition $condition = ProductCondition::New,
        public int $stockQuantity = 0,
        public ?string $sellerSku = null,
        public ?string $warrantyType = 'none',
        public ?int $warrantyMonths = null,
        public ?string $warrantyTermsAr = null,
        public ?string $warrantyTermsEn = null,
        public array $mediaKeys = [],
        public bool $submitForReview = true,
        public array $colorStocks = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        $condition = ProductCondition::tryFrom($request->input('condition', 'new')) ?? ProductCondition::New;

        return new self(
            productVariantId: (int) $request->input('product_variant_id'),
            price: (float) $request->input('price'),
            compareAtPrice: $request->filled('compare_at_price') ? (float) $request->input('compare_at_price') : null,
            costPrice: $request->filled('cost_price') ? (float) $request->input('cost_price') : null,
            condition: $condition,
            stockQuantity: (int) $request->input('stock_quantity', 0),
            sellerSku: $request->input('seller_sku'),
            warrantyType: $request->input('warranty_type', 'none'),
            warrantyMonths: $request->filled('warranty_months') ? (int) $request->input('warranty_months') : null,
            warrantyTermsAr: $request->input('warranty_terms_ar'),
            warrantyTermsEn: $request->input('warranty_terms_en'),
            mediaKeys: (array) $request->input('media_keys', []),
            submitForReview: $request->boolean('submit_for_review', true),
        );
    }
}
