<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Listings\Models\Listing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'product_id',
        'gtin',
        'option_signature',
        'canonical_sku',
        'status',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (ProductVariant $variant): void {
            if (empty($variant->public_id)) {
                $variant->public_id = (string) Str::ulid();
            }
            if (empty($variant->status)) {
                $variant->status = 'active';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}
