<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CatalogProposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'merchant_id',
        'store_id',
        'user_id',
        'brand_id',
        'brand_name',
        'category_id',
        'name_ar',
        'name_en',
        'model',
        'suggested_gtin',
        'specifications',
        'sample_images',
        'status',
        'rejection_reason',
        'admin_notes',
        'canonical_product_id',
        'listing_id',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'specifications' => 'array',
        'sample_images' => 'array',
        'reviewed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (CatalogProposal $proposal): void {
            if (empty($proposal->public_id)) {
                $proposal->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function canonicalProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'canonical_product_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
