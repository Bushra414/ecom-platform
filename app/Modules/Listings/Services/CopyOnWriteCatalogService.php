<?php

namespace App\Modules\Listings\Services;

use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Support\Str;

class CopyOnWriteCatalogService
{
    /**
     * Perform a Copy-on-Write fork of a shared product for the editing merchant's store.
     *
     * @param  array<string, mixed>  $validated
     */
    public function forkSharedProduct(
        Product $currentProduct,
        ProductVariant $currentVariant,
        Listing $listing,
        Store $targetStore,
        Merchant $merchant,
        array $validated,
        int $finalStock,
        int $userId
    ): Product {
        $targetProduct = $currentProduct->duplicateForMerchant($userId);
        $this->applyProductDetails($targetProduct, $validated);
        $this->saveCategoryAttributes($targetProduct, (array) ($validated['attributes'] ?? []));

        $targetProduct->update([
            'colors' => $validated['parsed_colors'] ?? null,
            'color_variant_state' => ! empty($validated['parsed_colors']) ? 'normalized' : 'none',
        ]);

        if (! empty($validated['parsed_colors'])) {
            foreach ($validated['parsed_colors'] as $idx => $c) {
                $optionSig = Str::slug($c['name'].'-'.$c['hex']);
                $forkedGtin = ($idx === 0 && ! empty($validated['gtin']) && $validated['gtin'] !== $currentVariant->gtin)
                    ? (! ProductVariant::where('gtin', $validated['gtin'])->exists() ? $validated['gtin'] : null)
                    : null;

                $newVariant = ProductVariant::create([
                    'product_id' => $targetProduct->id,
                    'color_name_ar' => $c['name_ar'] ?? $c['name'],
                    'color_name_en' => $c['name_en'] ?? $c['name'],
                    'color_hex' => $c['hex'],
                    'option_signature' => $optionSig,
                    'canonical_sku' => ! empty($validated['seller_sku']) ? ($validated['seller_sku'].'-'.($idx + 1)) : $currentVariant->canonical_sku,
                    'gtin' => $forkedGtin,
                    'status' => 'active',
                ]);

                if ($idx === 0) {
                    $resolvedStatus = $validated['status'] ?? $listing->status;
                    $resolvedVisibility = ($resolvedStatus === ListingStatus::Active || $resolvedStatus === ListingStatus::Active->value)
                        ? ListingVisibility::Public
                        : ListingVisibility::Hidden;

                    $listing->update([
                        'store_id' => $targetStore->id,
                        'product_variant_id' => $newVariant->id,
                        'seller_sku' => ! empty($validated['seller_sku']) ? ($validated['seller_sku'].'-1') : $listing->seller_sku,
                        'price' => $validated['price'],
                        'compare_at_price' => $validated['compare_at_price'] ?? null,
                        'currency' => 'EGP',
                        'condition' => $validated['condition'],
                        'status' => $resolvedStatus,
                        'visibility' => $resolvedVisibility,
                        'stock_quantity' => $c['stock'],
                    ]);
                } else {
                    $resolvedStatus = $validated['status'] ?? $listing->status;
                    $resolvedVisibility = ($resolvedStatus === ListingStatus::Active || $resolvedStatus === ListingStatus::Active->value)
                        ? ListingVisibility::Public
                        : ListingVisibility::Hidden;

                    Listing::create([
                        'merchant_id' => $merchant->id,
                        'store_id' => $targetStore->id,
                        'product_variant_id' => $newVariant->id,
                        'seller_sku' => ! empty($validated['seller_sku']) ? ($validated['seller_sku'].'-'.($idx + 1)) : null,
                        'price' => $validated['price'],
                        'compare_at_price' => $validated['compare_at_price'] ?? null,
                        'currency' => 'EGP',
                        'condition' => $validated['condition'],
                        'status' => $resolvedStatus,
                        'visibility' => $resolvedVisibility,
                        'stock_quantity' => $c['stock'],
                    ]);
                }
            }
        } else {
            $newVariant = ProductVariant::create([
                'product_id' => $targetProduct->id,
                'color_name_ar' => null,
                'color_name_en' => null,
                'color_hex' => null,
                'option_signature' => $currentVariant->option_signature ?? 'standard',
                'canonical_sku' => $validated['seller_sku'] ?? $currentVariant->canonical_sku,
                'gtin' => null,
                'status' => 'active',
            ]);

            $resolvedStatus = $validated['status'] ?? $listing->status;
            $resolvedVisibility = ($resolvedStatus === ListingStatus::Active || $resolvedStatus === ListingStatus::Active->value)
                ? ListingVisibility::Public
                : ListingVisibility::Hidden;

            $listing->update([
                'store_id' => $targetStore->id,
                'product_variant_id' => $newVariant->id,
                'seller_sku' => $validated['seller_sku'] ?? $listing->seller_sku,
                'price' => $validated['price'],
                'compare_at_price' => $validated['compare_at_price'] ?? null,
                'currency' => 'EGP',
                'condition' => $validated['condition'],
                'status' => $resolvedStatus,
                'visibility' => $resolvedVisibility,
                'stock_quantity' => $finalStock,
            ]);
        }

        return $targetProduct;
    }

    /**
     * Apply validated product details to model.
     *
     * @param  array<string, mixed>  $validated
     */
    public function applyProductDetails(Product $product, array $validated): void
    {
        if (! empty($validated['name_ar'])) {
            $product->name_ar = trim($validated['name_ar']);
        }
        if (array_key_exists('name_en', $validated)) {
            $product->name_en = ! empty($validated['name_en']) ? trim($validated['name_en']) : null;
        }
        if (array_key_exists('brand_id', $validated)) {
            $product->brand_id = ! empty($validated['brand_id']) ? (int) $validated['brand_id'] : null;
        }
        if (array_key_exists('primary_category_id', $validated) && ! empty($validated['primary_category_id'])) {
            $catId = (int) $validated['primary_category_id'];
            $product->primary_category_id = $catId;
            $product->categories()->sync([$catId]);
        }
        if (array_key_exists('model', $validated)) {
            $product->model = ! empty($validated['model']) ? trim($validated['model']) : null;
        }
        if (isset($validated['parsed_colors'])) {
            $product->colors = $validated['parsed_colors'];
        }
        if (array_key_exists('description_ar', $validated)) {
            $product->description_ar = $validated['description_ar'];
        }
        if (array_key_exists('description_en', $validated)) {
            $product->description_en = $validated['description_en'];
        }
        $product->save();
    }

    /**
     * Helper to save dynamic category attributes.
     *
     * @param  array<int, mixed>  $attributes
     */
    public function saveCategoryAttributes(Product $product, array $attributes): void
    {
        foreach ($attributes as $attrId => $attrValue) {
            if ($attrValue === null || $attrValue === '') {
                continue;
            }

            $attr = CategoryAttribute::find($attrId);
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

            ProductAttributeValue::updateOrCreate(
                ['product_id' => $product->id, 'category_attribute_id' => $attr->id],
                $attrPayload
            );
        }
    }
}
