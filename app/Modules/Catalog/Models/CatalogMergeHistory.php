<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CatalogMergeHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'public_id',
        'primary_product_id',
        'merged_product_id',
        'resolved_specs_json',
        'reassigned_variants_count',
        'reassigned_listings_count',
        'reason',
        'merged_by',
    ];

    protected $casts = [
        'resolved_specs_json' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (CatalogMergeHistory $history): void {
            if (empty($history->public_id)) {
                $history->public_id = (string) Str::ulid();
            }
        });
    }

    public function primaryProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'primary_product_id');
    }

    public function mergedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'merged_product_id');
    }

    public function merger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by');
    }
}
