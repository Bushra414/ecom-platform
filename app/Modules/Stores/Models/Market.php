<?php

namespace App\Modules\Stores\Models;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Market extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'city_id',
        'name_ar',
        'name_en',
        'slug',
        'description_ar',
        'description_en',
        'status',
        'latitude',
        'longitude',
        'boundary_coordinates',
        'banner_image_key',
        'opening_hours_note',
    ];

    protected $casts = [
        'boundary_coordinates' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Market $market): void {
            if (empty($market->public_id)) {
                $market->public_id = (string) Str::ulid();
            }
            if (empty($market->slug)) {
                $market->slug = Str::slug($market->name_en ?? $market->name_ar);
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

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'market_categories')->withTimestamps();
    }

    public function marketAdditionRequests(): HasMany
    {
        return $this->hasMany(MarketAdditionRequest::class, 'requested_market_name', 'name_ar');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
