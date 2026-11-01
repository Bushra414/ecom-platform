<?php

namespace App\Modules\Merchants\Data;

use App\Modules\Merchants\Enums\BusinessType;
use Illuminate\Http\Request;

readonly class UpdateMerchantData
{
    /**
     * @param  array<int>|null  $categoryIds
     */
    public function __construct(
        public ?string $displayName = null,
        public ?string $legalName = null,
        public ?BusinessType $businessType = null,
        public ?string $description = null,
        public ?string $logoKey = null,
        public ?array $categoryIds = null,
        public ?int $primaryCategoryId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $businessType = $request->filled('business_type')
            ? BusinessType::tryFrom($request->input('business_type'))
            : null;

        return new self(
            displayName: $request->filled('display_name') ? trim($request->input('display_name')) : null,
            legalName: $request->filled('legal_name') ? trim($request->input('legal_name')) : null,
            businessType: $businessType,
            description: $request->has('description') ? $request->input('description') : null,
            logoKey: $request->has('logo_key') ? $request->input('logo_key') : null,
            categoryIds: $request->has('category_ids') ? (array) $request->input('category_ids') : null,
            primaryCategoryId: $request->filled('primary_category_id') ? (int) $request->input('primary_category_id') : null,
        );
    }
}
