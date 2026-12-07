<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\CatalogMergeHistory;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Listings\Models\Listing;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MergeCanonicalProducts
{
    /**
     * Safely merge one or more duplicate products into a primary canonical product.
     * Preserves all historical order snapshots and merchant-specific listing fields.
     *
     * @param  array<int, int>  $duplicateProductIds
     * @param  array<string, mixed>  $resolvedSpecs
     * @return array<int, CatalogMergeHistory>
     */
    public function execute(
        Product $primaryProduct,
        array $duplicateProductIds,
        User $admin,
        string $reason,
        array $resolvedSpecs = []
    ): array {
        $cleanIds = collect($duplicateProductIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0 && $id !== $primaryProduct->id)
            ->unique()
            ->values()
            ->all();

        if (empty($cleanIds)) {
            throw ValidationException::withMessages([
                'duplicate_ids' => ['Select at least one duplicate product different from the primary product.'],
            ]);
        }

        return DB::transaction(function () use ($primaryProduct, $cleanIds, $admin, $reason, $resolvedSpecs): array {
            $primary = Product::query()->whereKey($primaryProduct->id)->lockForUpdate()->firstOrFail();
            $duplicates = Product::query()
                ->whereIn('id', $cleanIds)
                ->with(['categories', 'variants.listings', 'attributeValues'])
                ->lockForUpdate()
                ->get();

            if ($duplicates->isEmpty()) {
                throw ValidationException::withMessages([
                    'duplicate_ids' => ['No valid duplicate products found to merge.'],
                ]);
            }

            // Apply any explicitly resolved specification overrides on primary product
            foreach ($resolvedSpecs as $attrId => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $existing = ProductAttributeValue::query()
                    ->where('product_id', $primary->id)
                    ->where('category_attribute_id', (int) $attrId)
                    ->first();

                if ($existing && $existing->attribute) {
                    $existing->update($existing->attribute->formatValuePayload($val));
                }
            }

            $histories = [];

            foreach ($duplicates as $duplicate) {
                if ($duplicate->catalog_status === CatalogStatus::Merged) {
                    continue;
                }

                // 1. Transfer valid product categories
                $catIds = $duplicate->categories->pluck('id')->all();
                if (! empty($catIds)) {
                    $primary->categories()->syncWithoutDetaching($catIds);
                }

                // 2. Reassign variants & listings safely (preserving merchant price/stock/warranty)
                $variantCount = 0;
                $listingCount = 0;

                foreach ($duplicate->variants as $variant) {
                    $variant->update(['product_id' => $primary->id]);
                    $variantCount++;
                    $listingCount += Listing::query()->where('product_variant_id', $variant->id)->count();
                }

                // 3. Mark duplicate as Merged instead of deleting (protects historical order_items snapshots)
                $oldStatus = $duplicate->catalog_status?->value;
                $duplicate->update([
                    'catalog_status' => CatalogStatus::Merged,
                ]);

                $history = CatalogMergeHistory::create([
                    'primary_product_id' => $primary->id,
                    'merged_product_id' => $duplicate->id,
                    'resolved_specs_json' => $resolvedSpecs ?: null,
                    'reassigned_variants_count' => $variantCount,
                    'reassigned_listings_count' => $listingCount,
                    'reason' => $reason,
                    'merged_by' => $admin->id,
                ]);

                AdminAuditService::log(
                    admin: $admin,
                    action: 'catalog.products_merged',
                    auditable: $primary,
                    oldValues: ['duplicate_id' => $duplicate->public_id, 'status' => $oldStatus],
                    newValues: [
                        'primary_id' => $primary->public_id,
                        'status' => CatalogStatus::Merged->value,
                        'reassigned_variants' => $variantCount,
                        'reassigned_listings' => $listingCount,
                    ],
                    reason: $reason,
                    referenceId: $history->public_id,
                );

                $histories[] = $history;
            }

            return $histories;
        });
    }
}
