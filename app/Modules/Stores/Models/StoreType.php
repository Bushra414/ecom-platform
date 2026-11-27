<?php

namespace App\Modules\Stores\Models;

use App\Modules\Catalog\Models\Category;
use App\Modules\Stores\Services\StoreCategoryEligibilityService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StoreType extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'slug',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'icon',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (StoreType $type): void {
            if (empty($type->public_id)) {
                $type->public_id = (string) Str::ulid();
            }
            if (empty($type->slug)) {
                $type->slug = Str::slug($type->name_en ?: $type->name_ar);
            }
        });
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar' ? ($this->name_ar ?: ($this->name_en ?? '')) : ($this->name_en ?: ($this->name_ar ?? ''));
    }

    public function getDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'ar' ? ($this->description_ar ?: $this->description_en) : ($this->description_en ?: $this->description_ar);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'store_type_categories')
            ->withPivot('include_descendants')
            ->withTimestamps();
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    /**
     * Get all permitted preset category IDs (including all descendant subcategories when enabled).
     *
     * @return array<int>
     */
    public function getPresetCategoryIds(): array
    {
        return app(StoreCategoryEligibilityService::class)->getPermittedCategoryIdsForStoreType($this);
    }
}
