<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InventoryMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'listing_id',
        'store_id',
        'merchant_id',
        'user_id',
        'change_type',
        'quantity_before',
        'quantity_delta',
        'quantity_after',
        'reason',
        'reference_id',
        'reference_type',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (InventoryMovement $movement): void {
            if (empty($movement->public_id)) {
                $movement->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
