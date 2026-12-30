<?php

namespace App\Jobs;

use App\Modules\Catalog\Actions\DetectBrandFromTitle;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\BulkProductImportRow;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExecuteBulkProductImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    private const BATCH_SIZE = 25;

    public function __construct(
        public readonly int $importId,
    ) {}

    public function handle(
        CreateListing $createListing,
        ProposeProduct $proposeProduct,
        DetectBrandFromTitle $detectBrand,
    ): void {
        $import = BulkProductImport::query()->with(['merchant', 'store', 'user'])->find($this->importId);
        if (! $import || ! $import->merchant || ! $import->store || ! $import->user) {
            return;
        }

        if (in_array($import->status, ['completed', 'completed_with_errors'], true)) {
            return;
        }

        $import->update([
            'status' => 'processing',
            'started_at' => $import->started_at ?? now(),
        ]);

        $import->rows()
            ->where('result_status', 'pending')
            ->chunkById(self::BATCH_SIZE, function ($rows) use ($import, $createListing, $proposeProduct, $detectBrand): void {
                foreach ($rows as $row) {
                    $this->processRow($import, $row, $createListing, $proposeProduct, $detectBrand);
                }
            });

        $import->recalculateCounts();

        $finalStatus = $import->failed_rows > 0 ? 'completed_with_errors' : 'completed';
        $import->update([
            'status' => $finalStatus,
            'completed_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        // Clean up original uploaded spreadsheet after successful completion
        if ($import->stored_path && Storage::disk('local')->exists($import->stored_path)) {
            Storage::disk('local')->delete($import->stored_path);
            $import->update(['stored_path' => null]);
        }
    }

    private function processRow(
        BulkProductImport $import,
        BulkProductImportRow $row,
        CreateListing $createListing,
        ProposeProduct $proposeProduct,
        DetectBrandFromTitle $detectBrand,
    ): void {
        if ($row->hasErrors() || $row->decision === 'skip') {
            $row->update([
                'result_status' => 'skipped',
                'result_message' => $row->hasErrors()
                    ? implode(' ', (array) $row->validation_errors)
                    : 'Skipped by merchant.',
            ]);

            return;
        }

        $normalized = (array) ($row->normalized_payload ?? []);

        try {
            DB::transaction(function () use ($import, $row, $normalized, $createListing, $proposeProduct, $detectBrand): void {
                $lockedRow = BulkProductImportRow::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
                if ($lockedRow->result_status === 'imported') {
                    return;
                }

                $condition = ProductCondition::tryFrom((string) ($normalized['condition'] ?? 'new')) ?? ProductCondition::New;
                $price = (float) ($normalized['price'] ?? 0);
                $stock = (int) ($normalized['stock_quantity'] ?? 0);
                $sellerSku = $normalized['seller_sku'] ?? null;

                if ($lockedRow->decision === 'use_existing') {
                    $variantId = $lockedRow->selected_variant_id;
                    $variant = $variantId ? ProductVariant::query()->with('product')->find($variantId) : null;

                    if (! $variant) {
                        throw new \RuntimeException('The selected catalog product is no longer available. Please re-select a product or submit this row as a new product.');
                    }

                    // Idempotency: avoid duplicate listings for the same store + variant
                    $existingListing = Listing::query()
                        ->where('store_id', $import->store_id)
                        ->where('product_variant_id', $variant->id)
                        ->first();

                    if ($existingListing) {
                        $lockedRow->update([
                            'result_status' => 'skipped',
                            'result_message' => 'This product is already listed in your store.',
                            'result_product_id' => $variant->product_id,
                            'result_listing_id' => $existingListing->id,
                        ]);

                        return;
                    }

                    $listing = $createListing->execute($import->store, $import->user, new CreateListingData(
                        productVariantId: $variant->id,
                        price: $price,
                        compareAtPrice: null,
                        costPrice: null,
                        condition: $condition,
                        stockQuantity: $stock,
                        sellerSku: $sellerSku,
                        submitForReview: true,
                    ));

                    $lockedRow->update([
                        'result_status' => 'imported',
                        'result_message' => 'Offer linked to existing catalog product.',
                        'result_product_id' => $variant->product_id,
                        'result_listing_id' => $listing->id,
                    ]);

                    return;
                }

                if ($lockedRow->decision === 'create_new') {
                    $brandId = $detectBrand->resolveOrCreate(null, $normalized['brand'] ?? null);
                    if (! $brandId) {
                        $brandId = $detectBrand->execute(($normalized['name_en'] ?? '').' '.($normalized['name_ar'] ?? ''));
                    }

                    $product = $proposeProduct->execute($import->merchant, $import->user, [
                        'primary_category_id' => (int) ($normalized['category_id'] ?? 0),
                        'brand_id' => $brandId,
                        'name_ar' => (string) ($normalized['name_ar'] ?? $normalized['name_en']),
                        'name_en' => $normalized['name_en'] ?? null,
                        'model' => $normalized['model'] ?? null,
                        'description_ar' => $normalized['description_ar'] ?? null,
                        'description_en' => $normalized['description_en'] ?? null,
                        'gtin' => $normalized['gtin'] ?? null,
                        'sku' => $sellerSku,
                        'attributes' => $normalized['specifications'] ?? [],
                    ]);

                    $variant = $product->variants->first();
                    $listing = $createListing->execute($import->store, $import->user, new CreateListingData(
                        productVariantId: $variant->id,
                        price: $price,
                        compareAtPrice: null,
                        costPrice: null,
                        condition: $condition,
                        stockQuantity: $stock,
                        sellerSku: $sellerSku,
                        submitForReview: true,
                    ));

                    $lockedRow->update([
                        'result_status' => 'imported',
                        'result_message' => 'New product submitted for approval and offer created.',
                        'result_product_id' => $product->id,
                        'result_listing_id' => $listing->id,
                    ]);

                    return;
                }

                $lockedRow->update([
                    'result_status' => 'skipped',
                    'result_message' => 'Row was left pending confirmation.',
                ]);
            });
        } catch (Throwable $e) {
            $row->update([
                'result_status' => 'failed',
                'result_message' => $e->getMessage(),
            ]);
        }
    }
}
