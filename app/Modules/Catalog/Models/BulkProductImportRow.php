<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Listings\Models\Listing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkProductImportRow extends Model
{
    protected $fillable = [
        'bulk_product_import_id',
        'row_number',
        'idempotency_key',
        'raw_payload',
        'normalized_payload',
        'validation_errors',
        'match_status',
        'match_candidates',
        'decision',
        'selected_product_id',
        'selected_variant_id',
        'result_status',
        'result_message',
        'result_product_id',
        'result_listing_id',
    ];

    protected $casts = [
        'row_number' => 'integer',
        'raw_payload' => 'array',
        'normalized_payload' => 'array',
        'validation_errors' => 'array',
        'match_candidates' => 'array',
    ];

    public function import(): BelongsTo
    {
        return $this->belongsTo(BulkProductImport::class, 'bulk_product_import_id');
    }

    public function selectedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'selected_product_id');
    }

    public function selectedVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'selected_variant_id');
    }

    public function resultProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'result_product_id');
    }

    public function resultListing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'result_listing_id');
    }

    public function hasErrors(): bool
    {
        return ! empty($this->validation_errors);
    }
}
