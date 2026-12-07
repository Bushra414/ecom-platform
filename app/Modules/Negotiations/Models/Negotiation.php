<?php

namespace App\Modules\Negotiations\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Enums\NegotiationStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Negotiation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_id',
        'customer_id',
        'merchant_id',
        'store_id',
        'order_id',
        'suborder_id',
        'listing_id',
        'product_id',
        'product_variant_id',
        'selected_color',
        'quantity',
        'original_unit_price',
        'proposed_unit_price',
        'accepted_unit_price',
        'status',
        'last_offer_by',
        'expires_at',
        'accepted_at',
        'locked_at',
        'converted_order_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selected_color' => 'array',
            'quantity' => 'integer',
            'original_unit_price' => 'decimal:4',
            'proposed_unit_price' => 'decimal:4',
            'accepted_unit_price' => 'decimal:4',
            'status' => NegotiationStatus::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Negotiation $negotiation): void {
            if (empty($negotiation->public_id)) {
                $negotiation->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function scopeForCustomer(Builder $query, User $customer): Builder
    {
        return $query->where('customer_id', $customer->id);
    }

    public function scopeForMerchant(Builder $query, Merchant $merchant): Builder
    {
        return $query->where('merchant_id', $merchant->id);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isInteractable(): bool
    {
        if ($this->trashed() || $this->locked_at !== null || ! $this->status->isOpen()) {
            return false;
        }

        $suborder = $this->relationLoaded('suborder') ? $this->suborder : $this->suborder()->first();

        return $suborder === null || $suborder->status === 'pending';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(NegotiationOffer::class)->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(NegotiationMessage::class)->orderBy('id');
    }
}
