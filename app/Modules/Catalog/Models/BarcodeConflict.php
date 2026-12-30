<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BarcodeConflict extends Model
{
    protected $fillable = [
        'public_id',
        'merchant_id',
        'store_id',
        'user_id',
        'attempted_gtin',
        'existing_variant_id',
        'attempted_product_name',
        'source',
        'status',
        'reviewed_by',
        'reviewed_at',
        'resolution_notes',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (BarcodeConflict $conflict): void {
            if (empty($conflict->public_id)) {
                $conflict->public_id = (string) Str::ulid();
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

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function existingVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'existing_variant_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
