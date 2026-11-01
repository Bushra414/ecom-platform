<?php

namespace App\Modules\Merchants\Data;

use App\Modules\Merchants\Enums\BusinessType;
use Illuminate\Http\Request;

readonly class CreateMerchantData
{
    /**
     * @param  array<int>  $categoryIds
     */
    public function __construct(
        public string $displayName,
        public ?string $legalName = null,
        public BusinessType $businessType = BusinessType::Retail,
        public ?string $description = null,
        public ?string $logoKey = null,
        public array $categoryIds = [],
        public ?int $primaryCategoryId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $businessType = BusinessType::tryFrom($request->input('business_type', 'retail')) ?? BusinessType::Retail;

        return new self(
            displayName: trim($request->input('display_name', '')),
            legalName: $request->filled('legal_name') ? trim($request->input('legal_name')) : null,
            businessType: $businessType,
            description: $request->input('description'),
            logoKey: $request->input('logo_key'),
            categoryIds: (array) $request->input('category_ids', []),
            primaryCategoryId: $request->filled('primary_category_id') ? (int) $request->input('primary_category_id') : null,
        );
    }
}
