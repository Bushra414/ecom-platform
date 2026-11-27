<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Stores\Models\StoreType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'slug',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'icon',
        'image_key',
        'is_active',
        'is_assignable',
        'is_nav_visible',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_assignable' => 'boolean',
        'is_nav_visible' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Category $category): void {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name_en ?? $category->name_ar);
            }
        });

        static::saved(function (): void {
            try {
                app(CategoryHierarchyService::class)->clearCache();
            } catch (\Throwable) {
                // Ignore if container is bootstrapping
            }
        });

        static::deleted(function (): void {
            try {
                app(CategoryHierarchyService::class)->clearCache();
            } catch (\Throwable) {
                // Ignore if container is bootstrapping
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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'primary_category_id');
    }

    public function customAttributes(): HasMany
    {
        return $this->hasMany(CategoryAttribute::class)->orderBy('sort_order');
    }

    public function storeTypes(): BelongsToMany
    {
        return $this->belongsToMany(StoreType::class, 'store_type_categories')
            ->withPivot('include_descendants')
            ->withTimestamps();
    }

    public function scopeRoot(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_assignable', true);
    }

    public function scopeNavVisible(Builder $query): Builder
    {
        return $query->where('is_nav_visible', true);
    }

    /**
     * Get all effective attributes for this category, including inherited attributes
     * from ancestors with child overrides applied.
     *
     * @return Collection<int, CategoryAttribute>
     */
    public function allCustomAttributes(): Collection
    {
        return $this->effectiveAttributes();
    }

    /**
     * Resolve effective attributes via hierarchy service.
     *
     * @return Collection<int, CategoryAttribute>
     */
    public function effectiveAttributes(): Collection
    {
        return app(CategoryHierarchyService::class)->getEffectiveAttributes($this);
    }

    /**
     * Get ancestor categories ordered from root down to parent.
     *
     * @return Collection<int, Category>
     */
    public function getAncestors(): Collection
    {
        return app(CategoryHierarchyService::class)->getAncestorCategories($this);
    }

    /**
     * Get all descendant category IDs (recursive).
     *
     * @return array<int>
     */
    public function getDescendantIds(bool $includeSelf = true): array
    {
        return app(CategoryHierarchyService::class)->getDescendantCategoryIds($this, $includeSelf);
    }

    /**
     * Get breadcrumbs from root down to this category.
     *
     * @return array<array{id: int, name: string, name_en: string, name_ar: string, slug: string}>
     */
    public function getBreadcrumbs(): array
    {
        return app(CategoryHierarchyService::class)->getBreadcrumbs($this);
    }

    /**
     * Check if category is a leaf (has no children).
     */
    public function isLeaf(): bool
    {
        if ($this->relationLoaded('children')) {
            return $this->children->isEmpty();
        }

        return ! $this->children()->exists();
    }
}
