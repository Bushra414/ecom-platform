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
        public ?int $storeTypeId = null,
        public ?int $governorateId = null,
        public ?int $cityId = null,
        public ?string $district = null,
        public ?string $description = null,
        public ?string $contactPhone = null,
        public ?string $addressText = null,
        public ?string $plusCode = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?string $logoKey = null,
        public ?string $storefrontPhotoKey = null,
        public ?string $interiorPhotoKey = null,
        public ?string $licenseDocumentKey = null,
        public array $categoryIds = [],
        public ?int $primaryCategoryId = null,
        public string $categoryScope = 'preset',
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            marketId: (int) $request->input('market_id'),
            nameAr: trim($request->input('name_ar', '')),
            nameEn: $request->filled('name_en') ? trim($request->input('name_en')) : null,
            storeTypeId: $request->filled('store_type_id') ? (int) $request->input('store_type_id') : null,
            governorateId: $request->filled('governorate_id') ? (int) $request->input('governorate_id') : null,
            cityId: $request->filled('city_id') ? (int) $request->input('city_id') : null,
            district: $request->input('district'),
            description: $request->input('description'),
            contactPhone: $request->input('contact_phone'),
            addressText: $request->input('address_text'),
            plusCode: $request->filled('plus_code') ? trim((string) $request->input('plus_code')) : null,
            latitude: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            longitude: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            logoKey: $request->input('logo_key'),
            storefrontPhotoKey: $request->input('storefront_photo_key'),
            interiorPhotoKey: $request->input('interior_photo_key'),
            licenseDocumentKey: $request->input('license_document_key'),
            categoryIds: (array) $request->input('category_ids', []),
            primaryCategoryId: $request->filled('primary_category_id') ? (int) $request->input('primary_category_id') : null,
            categoryScope: $request->input('category_scope', 'preset'),
        );
    }
}
