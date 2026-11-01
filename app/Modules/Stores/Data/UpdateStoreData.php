<?php

namespace App\Modules\Stores\Data;

use Illuminate\Http\Request;

readonly class UpdateStoreData
{
    /**
     * @param  array<int>|null  $categoryIds
     */
    public function __construct(
        public ?string $nameAr = null,
        public ?string $nameEn = null,
        public ?string $description = null,
        public ?string $contactPhone = null,
        public ?string $whatsappPhone = null,
        public ?array $categoryIds = null,
        public ?int $primaryCategoryId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            nameAr: $request->filled('name_ar') ? trim($request->input('name_ar')) : null,
            nameEn: $request->filled('name_en') ? trim($request->input('name_en')) : null,
            description: $request->has('description') ? $request->input('description') : null,
            contactPhone: $request->has('contact_phone') ? $request->input('contact_phone') : null,
            whatsappPhone: $request->has('whatsapp_phone') ? $request->input('whatsapp_phone') : null,
            categoryIds: $request->has('category_ids') ? (array) $request->input('category_ids') : null,
            primaryCategoryId: $request->filled('primary_category_id') ? (int) $request->input('primary_category_id') : null,
        );
    }
}
