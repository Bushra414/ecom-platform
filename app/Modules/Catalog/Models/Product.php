<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Listings\Models\ProductMatchRequest;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'brand_id',
        'primary_category_id',
        'name_ar',
        'name_en',
        'model',
        'description_ar',
        'description_en',
        'catalog_status',
        'created_by',
    ];

    protected $casts = [
        'catalog_status' => CatalogStatus::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Product $product): void {
            if (empty($product->public_id)) {
                $product->public_id = (string) Str::ulid();
            }
            if (empty($product->catalog_status)) {
                $product->catalog_status = CatalogStatus::Active;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories')
            ->withTimestamps();
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function matchRequests(): HasMany
    {
        return $this->hasMany(ProductMatchRequest::class, 'source_product_id');
    }

    public function isProvisional(): bool
    {
        return $this->catalog_status === CatalogStatus::Provisional;
    }
}
