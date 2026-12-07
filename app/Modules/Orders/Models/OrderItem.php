<?php

namespace App\Modules\Orders\Models;

use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Models\Listing;
use App\Modules\Negotiations\Models\Negotiation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'suborder_id',
        'listing_id',
        'product_variant_id',
        'product_name_ar',
        'product_name_en',
        'unit_price',
        'quantity',
        'total_price',
        'selected_color',
        'negotiation_id',
        'pricing_source',
    ];

    protected $casts = [
        'unit_price' => 'decimal:4',
        'total_price' => 'decimal:4',
        'quantity' => 'integer',
        'selected_color' => 'array',
    ];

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

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(Negotiation::class);
    }
}
