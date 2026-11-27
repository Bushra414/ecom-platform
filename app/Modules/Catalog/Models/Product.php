<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ProductMatchRequest;
use App\Services\ProductImageResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'slug',
        'brand_id',
        'primary_category_id',
        'name_ar',
        'name_en',
        'model',
        'colors',
        'color_variant_state',
        'description_ar',
        'description_en',
        'catalog_status',
        'created_by',
    ];

    protected $casts = [
        'catalog_status' => CatalogStatus::class,
        'colors' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Product $product): void {
            if (empty($product->public_id)) {
                $product->public_id = (string) Str::ulid();
            }
            if (empty($product->slug)) {
                $product->slug = static::generateUniqueSlug(
                    (string) ($product->name_en ?: $product->name_ar ?: 'product'),
                    $product->public_id
                );
            }
            if (empty($product->catalog_status)) {
                $product->catalog_status = CatalogStatus::Active;
            }
        });
    }

    public static function generateUniqueSlug(string $source, ?string $fallbackId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'product-'.strtolower((string) ($fallbackId ?: Str::random(8)));
        }

        $candidate = $base;
        $suffix = 2;
        while (static::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function getUrlSlugAttribute(): string
    {
        return $this->slug ?: $this->public_id;
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: ($this->name_en ?? '')) : ($this->name_en ?: ($this->name_ar ?? ''));
    }

    public function getDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'ar' ? ($this->description_ar ?: $this->description_en) : ($this->description_en ?: $this->description_ar);
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        if ($this->relationLoaded('variants')) {
            foreach ($this->variants as $variant) {
                if ($variant->relationLoaded('listings')) {
                    foreach ($variant->listings as $listing) {
                        $media = $listing->relationLoaded('media') ? $listing->media->first() : $listing->media()->first();
                        if ($media && ! empty($media->object_key)) {
                            return ProductImageResolver::resolve($media->object_key);
                        }
                    }
                }
            }
        }

        return null;
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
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

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)->published()->latest();
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function isProvisional(): bool
    {
        return $this->catalog_status === CatalogStatus::Provisional;
    }

    public function isSharedAcrossStores(?int $excludeStoreId = null): bool
    {
        $variantIds = $this->variants()->pluck('id');

        $query = Listing::whereIn('product_variant_id', $variantIds)
            ->where('status', '!=', ListingStatus::Rejected);

        if ($excludeStoreId) {
            $query->where('store_id', '!=', $excludeStoreId);
        }

        return $query->exists() || ($this->catalog_status === CatalogStatus::Active && $this->created_by === null);
    }

    public function duplicateForMerchant(int $userId): self
    {
        return DB::transaction(function () use ($userId) {
            $clone = self::create([
                'brand_id' => $this->brand_id,
                'primary_category_id' => $this->primary_category_id,
                'name_ar' => $this->name_ar,
                'name_en' => $this->name_en,
                'model' => $this->model,
                'colors' => $this->colors,
                'color_variant_state' => $this->color_variant_state,
                'description_ar' => $this->description_ar,
                'description_en' => $this->description_en,
                'catalog_status' => CatalogStatus::Provisional,
                'created_by' => $userId,
            ]);

            // Sync categories
            $categoryIds = $this->categories()->pluck('categories.id')->all();
            if (! empty($categoryIds)) {
                $clone->categories()->sync($categoryIds);
            }

            // Copy attribute values
            foreach ($this->attributeValues as $val) {
                ProductAttributeValue::create([
                    'product_id' => $clone->id,
                    'category_attribute_id' => $val->category_attribute_id,
                    'value_text_ar' => $val->value_text_ar,
                    'value_text_en' => $val->value_text_en,
                    'value_number' => $val->value_number,
                    'value_boolean' => $val->value_boolean,
                    'value_json' => $val->value_json,
                    'value_date' => $val->value_date,
                ]);
            }

            return $clone;
        });
    }
}
