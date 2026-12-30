<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductIdentifierHistory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\GtinValidator;
use App\Modules\Listings\Models\ProductMatchRequest;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProposeProduct
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function execute(Merchant $merchant, User $creator, array $data): Product
    {
        $category = Category::find($data['primary_category_id'] ?? null);

        if (! $category) {
            throw ValidationException::withMessages([
                'primary_category_id' => [__('يرجى اختيار تصنيف صالح للمنتج.')],
            ]);
        }

        if (! $category->is_assignable) {
            throw ValidationException::withMessages([
                'primary_category_id' => [__('لا يمكن إضافة منتجات مباشرة إلى قسم رئيسي أو تصنيف تجميعي، يرجى اختيار تصنيف فرعي محدد.')],
            ]);
        }

        // Validate mandatory attributes when attributes payload is explicitly submitted
        $effectiveAttrs = $category->effectiveAttributes();
        $hasAttributesPayload = array_key_exists('attributes', $data) && $data['attributes'] !== null;
        $submittedAttrs = (array) ($data['attributes'] ?? []);
        $attrErrors = [];

        if ($hasAttributesPayload) {
            foreach ($effectiveAttrs as $attr) {
                $val = $submittedAttrs[$attr->id] ?? $submittedAttrs[$attr->code] ?? null;

                if ($attr->is_required) {
                    if ($val === null || $val === '' || (is_array($val) && empty($val))) {
                        $attrErrors["attributes.{$attr->id}"] = [
                            __('حقل :name مطلوب.', ['name' => $attr->name]),
                        ];

                        continue;
                    }
                }

                // Validate select options consistency if value provided
                if ($val !== null && $val !== '' && $attr->type === AttributeInputType::Select && ! empty($attr->options_json)) {
                    $allowedVals = collect($attr->options_json)->map(function ($opt) {
                        return is_array($opt) ? ($opt['value'] ?? '') : (string) $opt;
                    })->all();

                    if (! in_array((string) $val, $allowedVals, true)) {
                        $attrErrors["attributes.{$attr->id}"] = [
                            __('القيمة المختارة للخاصية :name غير صحيحة.', ['name' => $attr->name]),
                        ];
                    }
                }
            }

            if (! empty($attrErrors)) {
                throw ValidationException::withMessages($attrErrors);
            }
        }

        $validatedGtin = null;
        if (! empty($data['gtin'])) {
            $gtinCheck = app(GtinValidator::class)->validate((string) $data['gtin']);
            if (! $gtinCheck['valid']) {
                throw ValidationException::withMessages([
                    'gtin' => [$gtinCheck['error']],
                ]);
            }
            $validatedGtin = $gtinCheck['normalized'];
            if (ProductVariant::query()->where('gtin', $validatedGtin)->exists()) {
                throw ValidationException::withMessages([
                    'gtin' => [__('هذا الباركود الدولي (GTIN) مسجل بالفعل لمنتج موجود في الكتالوج. يرجى البحث عنه وربطه بمتجرك مباشرة.')],
                ]);
            }
        }

        return DB::transaction(function () use ($merchant, $creator, $data, $category, $validatedGtin): Product {
            $product = Product::create([
                'brand_id' => $data['brand_id'] ?? null,
                'primary_category_id' => $category->id,
                'name_ar' => trim($data['name_ar']),
                'name_en' => ! empty($data['name_en']) ? trim($data['name_en']) : null,
                'model' => ! empty($data['model']) ? trim($data['model']) : null,
                'colors' => $data['colors'] ?? null,
                'description_ar' => $data['description_ar'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'catalog_status' => CatalogStatus::Provisional,
                'created_by' => $creator->id,
            ]);

            // Sync category
            $product->categories()->attach($category->id);

            // Save dynamic category attributes if provided
            if (! empty($data['attributes']) && is_array($data['attributes'])) {
                foreach ($data['attributes'] as $attrKey => $attrValue) {
                    if ($attrValue === null || $attrValue === '') {
                        continue;
                    }

                    $attr = is_numeric($attrKey)
                        ? CategoryAttribute::find($attrKey)
                        : CategoryAttribute::where('code', $attrKey)->where('category_id', $category->id)->first();

                    if (! $attr) {
                        continue;
                    }

                    $attrPayload = array_merge(
                        [
                            'product_id' => $product->id,
                            'category_attribute_id' => $attr->id,
                        ],
                        $attr->formatValuePayload($attrValue)
                    );

                    ProductAttributeValue::create($attrPayload);
                }
            }

            // Create product variants (one per color, or single default variant)
            $colors = (! empty($data['colors']) && is_array($data['colors'])) ? $data['colors'] : [];
            if (! empty($colors)) {
                foreach ($colors as $idx => $color) {
                    $colorHex = ! empty($color['hex']) ? strtoupper(trim($color['hex'])) : null;
                    $colorName = $color['name'] ?? ('Color '.($idx + 1));
                    $optionSig = $colorHex ? Str::slug($colorName.'-'.$colorHex) : 'color-'.$idx;

                    $gtin = ($idx === 0) ? $validatedGtin : null;
                    $sku = ! empty($data['sku']) ? (trim($data['sku']).($idx > 0 ? '-'.($idx + 1) : '')) : null;

                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'color_name_ar' => $color['name_ar'] ?? $colorName,
                        'color_name_en' => $color['name_en'] ?? $colorName,
                        'color_hex' => $colorHex,
                        'gtin' => $gtin,
                        'option_signature' => $optionSig,
                        'canonical_sku' => $sku,
                        'status' => 'active',
                    ]);
                    if ($gtin !== null) {
                        ProductIdentifierHistory::create([
                            'product_variant_id' => $variant->id,
                            'identifier_type' => 'gtin',
                            'old_value' => null,
                            'new_value' => $gtin,
                            'is_verified_gtin' => true,
                            'actor_id' => $creator->id,
                            'reason' => 'Initial product proposal',
                            'created_at' => now(),
                        ]);
                    }
                }
                $product->update(['color_variant_state' => 'normalized']);
            } else {
                $optionSig = ! empty($data['option_signature']) ? trim($data['option_signature']) : 'standard';
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'color_name_ar' => null,
                    'color_name_en' => null,
                    'color_hex' => null,
                    'gtin' => $validatedGtin,
                    'option_signature' => $optionSig,
                    'canonical_sku' => ! empty($data['sku']) ? trim($data['sku']) : null,
                    'status' => 'active',
                ]);
                if ($validatedGtin !== null) {
                    ProductIdentifierHistory::create([
                        'product_variant_id' => $variant->id,
                        'identifier_type' => 'gtin',
                        'old_value' => null,
                        'new_value' => $validatedGtin,
                        'is_verified_gtin' => true,
                        'actor_id' => $creator->id,
                        'reason' => 'Initial product proposal',
                        'created_at' => now(),
                    ]);
                }
                $product->update(['color_variant_state' => 'none']);
            }

            // Create match request for admin catalog moderation
            ProductMatchRequest::create([
                'merchant_id' => $merchant->id,
                'source_product_id' => $product->id,
                'target_product_id' => null,
                'status' => 'pending',
                'review_notes' => $data['notes'] ?? null,
            ]);

            return $product->load(['variants', 'brand', 'primaryCategory', 'matchRequests', 'attributeValues.attribute']);
        });
    }
}
