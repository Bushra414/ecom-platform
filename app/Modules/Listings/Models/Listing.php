<?php

namespace App\Modules\Listings\Models;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Marketing\Models\MerchantDiscount;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Listing extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'merchant_id',
        'store_id',
        'product_variant_id',
        'seller_sku',
        'price',
        'compare_at_price',
        'cost_price',
        'currency',
        'condition',
        'status',
        'visibility',
        'rejection_reason',
        'stock_quantity',
    ];

    protected $casts = [
        'price' => 'decimal:4',
        'compare_at_price' => 'decimal:4',
        'cost_price' => 'decimal:4',
        'condition' => ProductCondition::class,
        'status' => ListingStatus::class,
        'visibility' => ListingVisibility::class,
        'stock_quantity' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Listing $listing): void {
            if (empty($listing->public_id)) {
                $listing->public_id = (string) Str::ulid();
            }
            if (empty($listing->status)) {
                $listing->status = ListingStatus::Draft;
            }
            if (empty($listing->visibility)) {
                $listing->visibility = ListingVisibility::Hidden;
            }
            if (empty($listing->currency)) {
                $listing->currency = (string) config('storefront.currency', 'EGP');
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function estimatedUnitProfit(): ?float
    {
        if ($this->cost_price === null) {
            return null;
        }

        return round((float) $this->price - (float) $this->cost_price, 2);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ListingMedia::class)->orderBy('sort_order');
    }

    public function warranty(): HasOne
    {
        return $this->hasOne(ListingWarranty::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ListingStatusHistory::class)->latest('created_at');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('created_at');
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(MerchantDiscount::class, 'merchant_discount_listings')
            ->withTimestamps();
    }

    public function getActiveDiscount(): ?MerchantDiscount
    {
        if ($this->relationLoaded('discounts')) {
            return $this->discounts->first(fn ($d) => $d->isCurrentlyActive());
        }

        return $this->discounts()->active()->latest('id')->first();
    }

    public function getEffectivePriceAttribute(): float
    {
        $discount = $this->getActiveDiscount();
        if ($discount) {
            $factor = (100 - (float) $discount->discount_percentage) / 100;

            return round((float) $this->price * $factor, 2);
        }

        return (float) $this->price;
    }

    public function getDiscountPercentageAttribute(): ?float
    {
        return $this->getActiveDiscount()?->discount_percentage;
    }
}
