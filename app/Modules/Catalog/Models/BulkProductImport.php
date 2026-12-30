<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BulkProductImport extends Model
{
    protected $fillable = [
        'public_id',
        'merchant_id',
        'store_id',
        'user_id',
        'original_filename',
        'stored_path',
        'file_format',
        'file_hash',
        'status',
        'total_rows',
        'ready_rows',
        'matched_rows',
        'review_rows',
        'new_product_rows',
        'error_rows',
        'imported_rows',
        'failed_rows',
        'error_summary',
        'started_at',
        'completed_at',
        'expires_at',
    ];

    protected $casts = [
        'total_rows' => 'integer',
        'ready_rows' => 'integer',
        'matched_rows' => 'integer',
        'review_rows' => 'integer',
        'new_product_rows' => 'integer',
        'error_rows' => 'integer',
        'imported_rows' => 'integer',
        'failed_rows' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (BulkProductImport $import): void {
            if (empty($import->public_id)) {
                $import->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(BulkProductImportRow::class)->orderBy('row_number');
    }

    public function recalculateCounts(): void
    {
        $rows = $this->rows()->get(['validation_errors', 'match_status', 'decision', 'result_status']);

        $total = $rows->count();
        $errorRows = $rows->filter(fn (BulkProductImportRow $r): bool => ! empty($r->validation_errors))->count();
        $matchedRows = $rows->where('match_status', 'strong')->count();
        $reviewRows = $rows->filter(
            fn (BulkProductImportRow $r): bool => empty($r->validation_errors) && $r->match_status === 'possible' && $r->decision === 'pending'
        )->count();
        $newProductRows = $rows->filter(
            fn (BulkProductImportRow $r): bool => empty($r->validation_errors) && ($r->decision === 'create_new' || ($r->match_status === 'none' && $r->decision === 'pending'))
        )->count();
        $readyRows = $rows->filter(
            fn (BulkProductImportRow $r): bool => empty($r->validation_errors) && in_array($r->decision, ['use_existing', 'create_new'], true)
        )->count();
        $importedRows = $rows->where('result_status', 'imported')->count();
        $failedRows = $rows->where('result_status', 'failed')->count();

        $this->forceFill([
            'total_rows' => $total,
            'error_rows' => $errorRows,
            'matched_rows' => $matchedRows,
            'review_rows' => $reviewRows,
            'new_product_rows' => $newProductRows,
            'ready_rows' => $readyRows,
            'imported_rows' => $importedRows,
            'failed_rows' => $failedRows,
        ])->save();
    }

    /**
     * Delete this bulk import, its stored file, its rows, the merchant's imported listings,
     * and any orphaned provisional products created by this import.
     * Never deletes shared/active canonical catalog products or another merchant's offers.
     *
     * @return array{deleted_listings: int, deleted_products: int}
     */
    public function deleteWithImportedData(): array
    {
        $storedPath = $this->stored_path;

        $stats = DB::transaction(function (): array {
            $rows = $this->rows()->get(['result_listing_id', 'result_product_id']);
            $listingIds = $rows->pluck('result_listing_id')->filter()->unique()->values()->all();
            $productIds = $rows->pluck('result_product_id')->filter()->unique()->values()->all();

            $deletedListings = 0;
            if (! empty($listingIds)) {
                $deletedListings = Listing::query()
                    ->whereIn('id', $listingIds)
                    ->where('merchant_id', $this->merchant_id)
                    ->where('store_id', $this->store_id)
                    ->forceDelete();
            }

            $deletedProducts = 0;
            if (! empty($productIds)) {
                $candidates = Product::query()
                    ->whereIn('id', $productIds)
                    ->where('catalog_status', CatalogStatus::Provisional)
                    ->get();

                foreach ($candidates as $product) {
                    $variantIds = $product->variants()->pluck('id');
                    $hasOtherListings = Listing::query()->whereIn('product_variant_id', $variantIds)->exists();
                    if (! $hasOtherListings) {
                        $product->forceDelete();
                        $deletedProducts++;
                    }
                }
            }

            $this->delete();

            return [
                'deleted_listings' => $deletedListings,
                'deleted_products' => $deletedProducts,
            ];
        });

        if ($storedPath && Storage::disk('local')->exists($storedPath)) {
            Storage::disk('local')->delete($storedPath);
        }

        return $stats;
    }
}
