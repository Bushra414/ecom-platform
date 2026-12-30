<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Support\Collection;

class DuplicateListing
{
    /**
     * Verify a listing belongs to the merchant and is eligible for duplication.
     */
    public function authorizeForMerchant(Merchant $merchant, Listing $listing): void
    {
        if ($listing->merchant_id !== $merchant->id || $listing->status === ListingStatus::Rejected) {
            abort(404, 'Product listing not found.');
        }
    }

    /**
     * Build pre-filled form state when duplicating an existing merchant listing.
     *
     * @return array{
     *     duplicateListing: Listing|null,
     *     duplicateProduct: Product|null,
     *     duplicateVariant: mixed,
     *     duplicateRootCategoryId: int|null,
     *     duplicateSubcategoryId: int|null,
     *     initialSubcategories: Collection<int, Category>,
     *     initialCategoryAttrs: Collection<int, array<string, mixed>>,
     *     savedAttributes: array<int, mixed>,
     *     duplicateColors: array<int, array<string, mixed>>
     * }
     */
    public function buildFormContext(Merchant $merchant, ?string $duplicatePublicId): array
    {
        $empty = [
            'duplicateListing' => null,
            'duplicateProduct' => null,
            'duplicateVariant' => null,
            'duplicateRootCategoryId' => null,
            'duplicateSubcategoryId' => null,
            'initialSubcategories' => collect(),
            'initialCategoryAttrs' => collect(),
            'savedAttributes' => [],
            'duplicateColors' => [],
        ];

        if (empty($duplicatePublicId)) {
            return $empty;
        }

        $duplicateListing = Listing::query()
            ->where('public_id', $duplicatePublicId)
            ->where('merchant_id', $merchant->id)
            ->with([
                'variant.product.brand',
                'variant.product.primaryCategory.parent',
                'variant.product.attributeValues.attribute',
                'warranty',
            ])
            ->first();

        if ($duplicateListing === null) {
            return $empty;
        }

        $duplicateProduct = $duplicateListing->variant?->product;
        $duplicateVariant = $duplicateListing->variant;
        $duplicateRootCategoryId = null;
        $duplicateSubcategoryId = null;
        $initialSubcategories = collect();
        $initialCategoryAttrs = collect();
        $savedAttributes = [];
        $duplicateColors = [];

        if ($duplicateProduct !== null) {
            $primaryCat = $duplicateProduct->primaryCategory;
            if ($primaryCat !== null) {
                if ($primaryCat->parent_id) {
                    $duplicateRootCategoryId = $primaryCat->parent_id;
                    $duplicateSubcategoryId = $primaryCat->id;
                    $initialSubcategories = Category::query()
                        ->where('parent_id', $primaryCat->parent_id)
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->get();
                } else {
                    $duplicateRootCategoryId = $primaryCat->id;
                    $initialSubcategories = $primaryCat->children()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->get();
                }

                $initialCategoryAttrs = $this->formatCategoryAttributes($primaryCat);
            }

            $savedAttributes = $this->mapSavedAttributes($duplicateProduct);

            $duplicateColors = $duplicateProduct->colors ?? [];
            if (empty($duplicateColors) && ($duplicateVariant?->color_hex || $duplicateVariant?->color_name_ar || $duplicateVariant?->color_name_en)) {
                $duplicateColors = [[
                    'name' => $duplicateVariant->color_name_ar ?: ($duplicateVariant->color_name_en ?: 'Standard Color'),
                    'hex' => $duplicateVariant->color_hex ?: '#1E293B',
                ]];
            }
        }

        return [
            'duplicateListing' => $duplicateListing,
            'duplicateProduct' => $duplicateProduct,
            'duplicateVariant' => $duplicateVariant,
            'duplicateRootCategoryId' => $duplicateRootCategoryId,
            'duplicateSubcategoryId' => $duplicateSubcategoryId,
            'initialSubcategories' => $initialSubcategories,
            'initialCategoryAttrs' => $initialCategoryAttrs,
            'savedAttributes' => $savedAttributes,
            'duplicateColors' => $duplicateColors,
        ];
    }

    /**
     * Format effective attributes for the product form UI.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function formatCategoryAttributes(Category $category): Collection
    {
        return $category->effectiveAttributes()->map(fn ($attr): array => [
            'id' => $attr->id,
            'name' => $attr->name,
            'type' => $attr->type->value,
            'unit' => $attr->unit,
            'is_required' => $attr->is_required,
            'default_value' => $attr->default_value,
            'options' => $attr->options_json,
            'is_inherited' => $attr->category_id !== $category->id,
            'category_id' => $attr->category_id,
        ]);
    }

    /**
     * Map persisted product attribute values keyed by category_attribute_id for form rendering.
     *
     * @return array<int, mixed>
     */
    public function mapSavedAttributes(Product $product): array
    {
        $savedAttributes = [];

        foreach ($product->attributeValues as $val) {
            $attr = $val->attribute;
            if (! $attr) {
                continue;
            }

            $savedAttributes[$attr->id] = match ($attr->type->value) {
                'boolean' => $val->value_boolean !== null ? (int) $val->value_boolean : null,
                'multi_select' => is_array($val->value_json) ? $val->value_json : [],
                'range' => is_array($val->value_json) ? $val->value_json : ['min' => '', 'max' => ''],
                'select' => $val->value_text_en ?: ($val->value_text_ar ?: ''),
                'measurement', 'number' => $val->value_number !== null
                    ? (float) $val->value_number
                    : (preg_match('/[-+]?\d+(?:\.\d+)?/', (string) ($val->value_text_en ?? $val->value_text_ar ?? ''), $m) ? (float) $m[0] : ''),
                'date' => $val->value_date ? $val->value_date->format('Y-m-d') : ($val->value_text_en ?: ''),
                default => $val->value_text_ar ?: ($val->value_text_en ?: ''),
            };
        }

        return $savedAttributes;
    }
}
