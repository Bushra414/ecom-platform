<?php

namespace App\Modules\Catalog\Services;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\BarcodeConflict;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductIdentifierHistory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use App\Services\ProductImageResolver;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BarcodeLookupService
{
    public function __construct(
        private readonly GtinValidator $gtinValidator,
    ) {}

    /**
     * Look up an internal catalog product by GTIN barcode.
     *
     * @return array<string, mixed>
     */
    public function lookup(string $rawCode, ?Store $store = null): array
    {
        $validation = $this->gtinValidator->validate($rawCode);

        if (! $validation['valid']) {
            return [
                'scenario' => 'invalid',
                'validation' => $validation,
                'product' => null,
                'variant' => null,
                'is_claimed_in_store' => false,
                'message' => $validation['error'],
            ];
        }

        $gtin = (string) $validation['normalized'];

        $variant = ProductVariant::query()
            ->where('gtin', $gtin)
            ->whereHas('product', fn ($q) => $q->where('catalog_status', '!=', CatalogStatus::Merged))
            ->with([
                'product.brand',
                'product.primaryCategory',
                'product.attributeValues.attribute',
                'listings.media',
            ])
            ->first();

        if (! $variant || ! $variant->product) {
            return [
                'scenario' => 'not_found',
                'validation' => $validation,
                'product' => null,
                'variant' => null,
                'is_claimed_in_store' => false,
                'message' => 'No product found in Shaabyati catalog with this barcode.',
            ];
        }

        $product = $variant->product;
        $isClaimedInStore = $store
            ? Listing::query()
                ->where('store_id', $store->id)
                ->where('product_variant_id', $variant->id)
                ->exists()
            : false;

        $firstMedia = $variant->listings->flatMap->media->first();

        return [
            'scenario' => 'found',
            'validation' => $validation,
            'is_claimed_in_store' => $isClaimedInStore,
            'product' => [
                'id' => $product->id,
                'public_id' => $product->public_id,
                'name_ar' => $product->name_ar,
                'name_en' => $product->name_en,
                'name' => $product->name_en ?: $product->name_ar,
                'model' => $product->model,
                'catalog_status' => $product->catalog_status?->value,
                'brand' => $product->brand?->name,
                'brand_id' => $product->brand_id,
                'category' => $product->primaryCategory?->name,
                'primary_category_id' => $product->primary_category_id,
                'image_url' => $firstMedia
                    ? ProductImageResolver::resolveVariant($firstMedia->object_key, 'card', $firstMedia->variants)
                    : $product->primary_image_url,
                'specifications' => $product->attributeValues->map(fn ($av): array => [
                    'code' => $av->attribute?->code,
                    'name' => $av->attribute?->name,
                    'value' => $av->display_value,
                ])->filter(fn (array $s): bool => $s['value'] !== '')->values()->all(),
            ],
            'variant' => [
                'id' => $variant->id,
                'public_id' => $variant->public_id,
                'gtin' => $variant->gtin,
                'option_signature' => $variant->option_signature,
                'canonical_sku' => $variant->canonical_sku,
                'color_name' => $variant->color_name_ar ?: $variant->color_name_en,
                'color_hex' => $variant->color_hex,
            ],
            'message' => 'Existing product found in Shaabyati catalog.',
        ];
    }

    /**
     * Record a barcode conflict without overwriting any existing association.
     */
    public function recordConflict(
        Merchant $merchant,
        string $rawGtin,
        ?ProductVariant $existingVariant = null,
        ?Store $store = null,
        ?User $actor = null,
        ?string $attemptedProductName = null,
        string $source = 'manual',
    ): BarcodeConflict {
        $normalized = $this->gtinValidator->normalize($rawGtin) ?? substr(preg_replace('/\D+/', '', $rawGtin) ?? '', 0, 14);

        if ($existingVariant === null && $normalized !== '') {
            $existingVariant = ProductVariant::query()->where('gtin', $normalized)->first();
        }

        return BarcodeConflict::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store?->id,
            'user_id' => $actor?->id,
            'attempted_gtin' => $normalized,
            'existing_variant_id' => $existingVariant?->id,
            'attempted_product_name' => $attemptedProductName,
            'source' => $source,
            'status' => 'open',
        ]);
    }

    /**
     * Assign or update a validated GTIN on a product variant with conflict protection and audit trail.
     *
     * @throws ValidationException
     */
    public function assignGtin(
        ProductVariant $variant,
        string $rawGtin,
        User $actor,
        string $reason = 'Barcode association',
    ): ProductVariant {
        $validation = $this->gtinValidator->validate($rawGtin);
        if (! $validation['valid']) {
            throw ValidationException::withMessages([
                'gtin' => [$validation['error']],
            ]);
        }

        $gtin = (string) $validation['normalized'];

        return DB::transaction(function () use ($variant, $gtin, $actor, $reason): ProductVariant {
            $lockedVariant = ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->firstOrFail();

            $existing = ProductVariant::query()
                ->where('gtin', $gtin)
                ->where('id', '!=', $lockedVariant->id)
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'gtin' => ['This barcode is already assigned to another product in the catalog.'],
                ]);
            }

            $oldGtin = $lockedVariant->gtin;
            if ($oldGtin === $gtin) {
                return $lockedVariant;
            }

            $lockedVariant->update(['gtin' => $gtin]);

            ProductIdentifierHistory::create([
                'product_variant_id' => $lockedVariant->id,
                'identifier_type' => 'gtin',
                'old_value' => $oldGtin,
                'new_value' => $gtin,
                'is_verified_gtin' => true,
                'actor_id' => $actor->id,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            if ($actor->hasRole(['admin', 'super_admin'])) {
                AdminAuditService::log(
                    admin: $actor,
                    action: 'catalog.variant_gtin_updated',
                    auditable: $lockedVariant,
                    oldValues: ['gtin' => $oldGtin],
                    newValues: ['gtin' => $gtin],
                    reason: $reason,
                );
            }

            return $lockedVariant->fresh();
        });
    }
}
