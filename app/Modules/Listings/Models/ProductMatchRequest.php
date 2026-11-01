<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ProductMatchRequest extends Model
{
    protected $fillable = [
        'public_id',
        'merchant_id',
        'source_product_id',
        'target_product_id',
        'status',
        'reviewed_by',
        'review_notes',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (ProductMatchRequest $req): void {
            if (empty($req->public_id)) {
                $req->public_id = (string) Str::ulid();
            }
            if (empty($req->status)) {
                $req->status = 'pending';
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

    public function sourceProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'source_product_id');
    }

    public function targetProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'target_product_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
