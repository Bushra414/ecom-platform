<?php

namespace App\Modules\Stores\Data;

use Illuminate\Http\Request;

readonly class CreateStoreData
{
    /**
     * @param  array<int>  $categoryIds
     */
    public function __construct(
        public int $marketId,
        public string $nameAr,
        public ?string $nameEn = null,
        public ?string $description = null,
        public ?string $contactPhone = null,
        public ?string $whatsappPhone = null,
        public ?string $addressText = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public array $categoryIds = [],
        public ?int $primaryCategoryId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            marketId: (int) $request->input('market_id'),
            nameAr: trim($request->input('name_ar', '')),
            nameEn: $request->filled('name_en') ? trim($request->input('name_en')) : null,
            description: $request->input('description'),
            contactPhone: $request->input('contact_phone'),
            whatsappPhone: $request->input('whatsapp_phone'),
            addressText: $request->input('address_text'),
            latitude: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            longitude: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            categoryIds: (array) $request->input('category_ids', []),
            primaryCategoryId: $request->filled('primary_category_id') ? (int) $request->input('primary_category_id') : null,
        );
    }
}
