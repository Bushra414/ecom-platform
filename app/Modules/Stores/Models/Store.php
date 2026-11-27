<?php

namespace App\Modules\Stores\Models;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryHierarchyService;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Services\StoreCategoryEligibilityService;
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
        'store_type_id',
        'governorate_id',
        'city_id',
        'district',
        'name_ar',
        'name_en',
        'slug',
        'description',
        'contact_phone',
        'logo_key',
        'storefront_photo_key',
        'interior_photo_key',
        'license_document_key',
        'rejection_reason',
        'status',
        'verification_status',
        'visibility',
        'category_scope',
    ];

    protected $casts = [
        'status' => StoreStatus::class,
        'verification_status' => StoreVerificationStatus::class,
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
            if (empty($store->verification_status)) {
                $store->verification_status = StoreVerificationStatus::Draft;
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

    public function storeType(): BelongsTo
    {
        return $this->belongsTo(StoreType::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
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

    public function suborders(): HasMany
    {
        return $this->hasMany(Suborder::class);
    }

    public function verificationReviews(): HasMany
    {
        return $this->hasMany(StoreVerificationReview::class)->latest('created_at');
    }

    public function financialLedgers(): HasMany
    {
        return $this->hasMany(MerchantFinancialLedger::class);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === StoreVerificationStatus::Verified;
    }

    public function canAcceptOrders(): bool
    {
        return $this->isVerified() && $this->status === StoreStatus::Active && $this->visibility !== 'hidden';
    }

    /**
     * Get all allowed category IDs (including all descendant subcategories) for this store.
     * Strictly bounded by the store type's permitted preset when a store type is assigned.
     *
     * @return array<int>
     */
    public function getAllowedCategoryIds(): array
    {
        return app(StoreCategoryEligibilityService::class)->getAllowedCategoryIdsForStore($this);
    }

    /**
     * Resolve all descendant subcategory IDs for a given set of category IDs.
     *
     * @param  array<int>  $baseIds
     * @return array<int>
     */
    public function resolveCategoryDescendants(array $baseIds): array
    {
        $hierarchy = app(CategoryHierarchyService::class);
        $all = [];
        foreach ($baseIds as $id) {
            $all = array_merge($all, $hierarchy->getDescendantCategoryIds((int) $id, true));
        }

        return array_values(array_unique($all));
    }

    /**
     * Check if a category is allowed for this store.
     */
    public function isCategoryAllowed(int|Category|null $category): bool
    {
        return app(StoreCategoryEligibilityService::class)->isCategoryAllowedForStore($this, $category);
    }
}
