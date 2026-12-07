<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Services\CopyOnWriteCatalogService;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateMerchantListing
{
    public function __construct(
        private readonly CopyOnWriteCatalogService $copyOnWriteCatalogService,
    ) {}

    /**
     * Atomically update a merchant listing and its exclusive product (or fork via Copy-on-Write if shared).
     *
     * @param  array<string, mixed>  $validated
     */
    public function execute(
        Listing $listing,
        Store $targetStore,
        Merchant $merchant,
        Product $currentProduct,
        ProductVariant $currentVariant,
        array $validated,
        int $finalStock,
        int $actorUserId
    ): void {
        DB::transaction(function () use (
            $validated,
            $listing,
            $targetStore,
            $currentProduct,
            $currentVariant,
            $merchant,
            $finalStock,
            $actorUserId
        ): void {
            $hasProductChanges = $this->hasProductChanges($currentProduct, $validated);
            $primaryColor = ! empty($validated['parsed_colors']) ? $validated['parsed_colors'][0] : null;
            $hasColorChanges = ! empty($validated['parsed_colors']) && (
                json_encode($validated['parsed_colors']) !== json_encode($currentProduct->colors ?? [])
                || ($primaryColor && $primaryColor['hex'] !== $currentVariant->color_hex)
            );

            $isShared = $currentProduct->isSharedAcrossStores($listing->store_id);

            if (($hasProductChanges || $hasColorChanges) && $isShared) {
                $this->copyOnWriteCatalogService->forkSharedProduct(
                    $currentProduct,
                    $currentVariant,
                    $listing,
                    $targetStore,
                    $merchant,
                    $validated,
                    $finalStock,
                    $actorUserId
                );

                return;
            }

            $this->applyProductDetails($currentProduct, $validated);

            if (! empty($validated['attributes'])) {
                $this->saveCategoryAttributes($currentProduct, (array) $validated['attributes']);
            }

            $currentProduct->update([
                'colors' => $validated['parsed_colors'],
                'color_variant_state' => ! empty($validated['parsed_colors']) ? 'normalized' : 'none',
            ]);

            if (! empty($validated['parsed_colors'])) {
                $this->syncColorVariantsAndListings(
                    $listing,
                    $targetStore,
                    $merchant,
                    $currentProduct,
                    $currentVariant,
                    $validated
                );

                return;
            }

            $currentVariant->update([
                'gtin' => ! empty($validated['gtin']) ? $validated['gtin'] : null,
            ]);

            $listing->update([
                'store_id' => $targetStore->id,
                'price' => $validated['price'],
                'compare_at_price' => $validated['compare_at_price'] ?? null,
                'cost_price' => $validated['cost_price'] ?? null,
                'stock_quantity' => $finalStock,
                'condition' => $validated['condition'],
                'seller_sku' => $validated['seller_sku'] ?? $listing->seller_sku,
                'status' => $validated['status'] ?? $listing->status,
            ]);
        });
    }

    /**
     * Synchronize per-color variants and store listings when color stock breakdown is supplied.
     *
     * @param  array<string, mixed>  $validated
     */
    private function syncColorVariantsAndListings(
        Listing $listing,
        Store $targetStore,
        Merchant $merchant,
        Product $currentProduct,
        ProductVariant $currentVariant,
        array $validated
    ): void {
        $activeHexes = [];
        $firstColorStock = 0;

        foreach ($validated['parsed_colors'] as $idx => $c) {
            $hex = $c['hex'];
            $activeHexes[] = $hex;
            if ($idx === 0) {
                $firstColorStock = $c['stock'];
            }

            $existingWithHex = ProductVariant::query()
                ->where('product_id', $currentProduct->id)
                ->where('color_hex', $hex)
                ->where('id', '!=', $currentVariant->id)
                ->first();

            if ($idx === 0 && ! $existingWithHex) {
                $variant = $currentVariant;
                $variant->update([
                    'color_hex' => $hex,
                    'color_name_ar' => $c['name_ar'] ?? $c['name'],
                    'color_name_en' => $c['name_en'] ?? $c['name'],
                    'status' => 'active',
                ]);
            } else {
                $variant = $existingWithHex ?? ProductVariant::firstOrCreate(
                    ['product_id' => $currentProduct->id, 'color_hex' => $hex],
                    [
                        'public_id' => (string) Str::ulid(),
                        'color_name_ar' => $c['name_ar'] ?? $c['name'],
                        'color_name_en' => $c['name_en'] ?? $c['name'],
                        'option_signature' => Str::slug($c['name'].'-'.$hex),
                        'status' => 'active',
                    ]
                );

                if (! $variant->wasRecentlyCreated) {
                    $variant->update([
                        'color_name_ar' => $c['name_ar'] ?? $c['name'],
                        'color_name_en' => $c['name_en'] ?? $c['name'],
                        'status' => 'active',
                    ]);
                }
            }

            $vListing = Listing::firstOrCreate(
                ['store_id' => $targetStore->id, 'product_variant_id' => $variant->id],
                [
                    'public_id' => (string) Str::ulid(),
                    'merchant_id' => $merchant->id,
                    'seller_sku' => ! empty($validated['seller_sku']) ? ($validated['seller_sku'].'-'.$variant->id) : null,
                    'price' => $validated['price'],
                    'compare_at_price' => $validated['compare_at_price'] ?? null,
                    'cost_price' => $validated['cost_price'] ?? null,
                    'currency' => (string) config('storefront.currency', 'EGP'),
                    'condition' => $validated['condition'],
                    'status' => $validated['status'] ?? $listing->status,
                    'visibility' => ListingVisibility::Public,
                    'stock_quantity' => $c['stock'],
                ]
            );

            $vListing->update([
                'price' => $validated['price'],
                'compare_at_price' => $validated['compare_at_price'] ?? null,
                'cost_price' => $validated['cost_price'] ?? null,
                'condition' => $validated['condition'],
                'stock_quantity' => $c['stock'],
                'status' => $validated['status'] ?? $vListing->status,
            ]);
        }

        $removedVariantIds = ProductVariant::query()
            ->where('product_id', $currentProduct->id)
            ->whereNotNull('color_hex')
            ->whereNotIn('color_hex', $activeHexes)
            ->pluck('id');

        if ($removedVariantIds->isNotEmpty()) {
            Listing::query()
                ->where('store_id', $targetStore->id)
                ->whereIn('product_variant_id', $removedVariantIds)
                ->update([
                    'stock_quantity' => 0,
                    'status' => ListingStatus::Paused,
                ]);
        }

        $currentVariantHex = $currentVariant->color_hex ? strtoupper($currentVariant->color_hex) : null;
        $matchingColor = $currentVariantHex
            ? collect($validated['parsed_colors'])->first(fn (array $c): bool => $c['hex'] === $currentVariantHex)
            : null;

        $listing->update([
            'store_id' => $targetStore->id,
            'price' => $validated['price'],
            'compare_at_price' => $validated['compare_at_price'] ?? null,
            'cost_price' => $validated['cost_price'] ?? null,
            'stock_quantity' => $matchingColor ? (int) $matchingColor['stock'] : $firstColorStock,
            'condition' => $validated['condition'],
            'seller_sku' => $validated['seller_sku'] ?? $listing->seller_sku,
            'status' => $validated['status'] ?? $listing->status,
        ]);
    }

    /**
     * Determine if product-level attributes differ from current values.
     *
     * @param  array<string, mixed>  $validated
     */
    private function hasProductChanges(Product $product, array $validated): bool
    {
        if (! empty($validated['name_ar']) && $validated['name_ar'] !== $product->name_ar) {
            return true;
        }
        if (isset($validated['name_en']) && $validated['name_en'] !== $product->name_en) {
            return true;
        }
        if (isset($validated['brand_id']) && (int) $validated['brand_id'] !== (int) $product->brand_id) {
            return true;
        }
        if (isset($validated['model']) && $validated['model'] !== $product->model) {
            return true;
        }
        if (isset($validated['primary_category_id']) && (int) $validated['primary_category_id'] !== (int) $product->primary_category_id) {
            return true;
        }
        if (isset($validated['description_ar']) && $validated['description_ar'] !== $product->description_ar) {
            return true;
        }
        if (isset($validated['parsed_colors']) && json_encode($validated['parsed_colors']) !== json_encode($product->colors ?? [])) {
            return true;
        }

        return ! empty($validated['attributes']);
    }

    /**
     * Apply validated product data to the model.
     *
     * @param  array<string, mixed>  $validated
     */
    private function applyProductDetails(Product $product, array $validated): void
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
     * Persist dynamic category attributes onto the product.
     *
     * @param  array<int, mixed>  $attributes
     */
    private function saveCategoryAttributes(Product $product, array $attributes): void
    {
        foreach ($attributes as $attrId => $attrValue) {
            if ($attrValue === null || $attrValue === '') {
                continue;
            }

            $attr = CategoryAttribute::find($attrId);
            if ($attr === null) {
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
