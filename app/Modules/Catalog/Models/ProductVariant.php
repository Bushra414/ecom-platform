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
        'weight_kg',
        'color_name_ar',
        'color_name_en',
        'color_hex',
        'status',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:3',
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

    public function getColorNameAttribute(): ?string
    {
        return app()->getLocale() === 'ar'
            ? ($this->color_name_ar ?: $this->color_name_en)
            : ($this->color_name_en ?: $this->color_name_ar);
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
