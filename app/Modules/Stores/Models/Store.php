<?php

namespace App\Modules\Stores\Models;

use App\Modules\Catalog\Models\Category;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Store extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'merchant_id',
        'market_id',
        'name_ar',
        'name_en',
        'slug',
        'description',
        'contact_phone',
        'whatsapp_phone',
        'status',
        'visibility',
    ];

    protected $casts = [
        'status' => StoreStatus::class,
        'visibility' => StoreVisibility::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Store $store): void {
            if (empty($store->public_id)) {
                $store->public_id = (string) Str::ulid();
            }
            if (empty($store->status)) {
                $store->status = StoreStatus::Draft;
            }
            if (empty($store->visibility)) {
                $store->visibility = StoreVisibility::Hidden;
            }
            if (empty($store->slug)) {
                $baseSlug = Str::slug($store->name_en ?? $store->name_ar);
                if (empty($baseSlug)) {
                    $baseSlug = 'store-'.Str::random(6);
                }
                $store->slug = $baseSlug.'-'.Str::random(4);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: ($this->name_en ?? '')) : ($this->name_en ?: ($this->name_ar ?? ''));
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function market(): BelongsTo
    {
        return $this->belongsTo(Market::class);
    }

    public function location(): HasOne
    {
        return $this->hasOne(StoreLocation::class);
    }

    public function hours(): HasMany
    {
        return $this->hasMany(StoreHours::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'store_categories')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function media(): HasMany
    {
        return $this->hasMany(StoreMedia::class)->orderBy('sort_order');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }
}
