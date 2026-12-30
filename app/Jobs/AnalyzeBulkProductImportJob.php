<?php

namespace App\Jobs;

use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\BulkProductImportRow;
use App\Modules\Catalog\Services\BarcodeLookupService;
use App\Modules\Catalog\Services\BulkImport\BulkRowValidator;
use App\Modules\Catalog\Services\BulkImport\SpreadsheetReader;
use App\Modules\Catalog\Services\RelevantProductsMatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AnalyzeBulkProductImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(
        public readonly int $importId,
    ) {}

    public function handle(
        SpreadsheetReader $reader,
        BulkRowValidator $validator,
        RelevantProductsMatcher $matcher,
        BarcodeLookupService $barcodeLookup,
    ): void {
        $import = BulkProductImport::query()->with(['store', 'merchant', 'user'])->find($this->importId);
        if (! $import || ! $import->store || ! $import->merchant) {
            return;
        }

        $import->update([
            'status' => 'validating',
            'started_at' => now(),
            'error_summary' => null,
        ]);

        $fullPath = $import->stored_path ? Storage::disk('local')->path($import->stored_path) : '';

        try {
            $seenFingerprints = [];

            foreach ($reader->readRows($fullPath, $import->file_format) as $entry) {
                $rowNumber = $entry['row_number'];
                $raw = $entry['data'];

                $validation = $validator->validate($raw, $import->store, $seenFingerprints);
                $seenFingerprints[$validation['duplicate_key']] = true;

                $normalized = $validation['normalized'];
                $errors = $validation['errors'];
                $matchStatus = null;
                $candidates = [];
                $decision = 'pending';
                $selectedProductId = null;
                $selectedVariantId = null;

                if (empty($errors)) {
                    $matchResult = $matcher->match($normalized, $validation['category']);
                    $matchStatus = $matchResult['status'];
                    $candidates = $matchResult['candidates'];

                    // Record barcode conflict if valid GTIN matches a product with conflicting identity specs
                    if (! empty($normalized['gtin']) && ! empty($candidates)) {
                        $firstCandidate = $candidates[0];
                        if (! empty($firstCandidate['gtin_matches']) && ! empty($firstCandidate['has_critical_conflict'])) {
                            $barcodeLookup->recordConflict(
                                merchant: $import->merchant,
                                rawGtin: (string) $normalized['gtin'],
                                existingVariant: null,
                                store: $import->store,
                                actor: $import->user,
                                attemptedProductName: (string) ($normalized['name_en'] ?: $normalized['name_ar']),
                                source: 'bulk_import',
                            );
                        }
                    }

                    // Default safe suggestions (never auto-attach ambiguous rows)
                    if ($matchStatus === 'none') {
                        $decision = 'create_new';
                    } elseif ($matchStatus === 'strong' && ! empty($candidates)) {
                        $decision = 'use_existing';
                        $selectedProductId = $candidates[0]['product_id'] ?? null;
                        $selectedVariantId = $candidates[0]['variant_id'] ?? null;
                    }
                } else {
                    $decision = 'skip';
                }

                $idempotencyKey = hash('sha256', $import->id.':'.$rowNumber.':'.json_encode($raw));

                BulkProductImportRow::updateOrCreate(
                    [
                        'bulk_product_import_id' => $import->id,
                        'idempotency_key' => $idempotencyKey,
                    ],
                    [
                        'row_number' => $rowNumber,
                        'raw_payload' => $raw,
                        'normalized_payload' => $normalized,
                        'validation_errors' => $errors ?: null,
                        'match_status' => $matchStatus,
                        'match_candidates' => $candidates ?: null,
                        'decision' => $decision,
                        'selected_product_id' => $selectedProductId,
                        'selected_variant_id' => $selectedVariantId,
                    ]
                );
            }

            $import->recalculateCounts();
            $import->update([
                'status' => 'ready_for_review',
            ]);
        } catch (Throwable $e) {
            $import->update([
                'status' => 'failed',
                'error_summary' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }
}
