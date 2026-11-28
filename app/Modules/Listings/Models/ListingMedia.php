<?php

namespace App\Modules\Listings\Models;

use App\Services\ProductImageResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingMedia extends Model
{
    protected $fillable = [
        'listing_id',
        'object_key',
        'variants',
        'format',
        'width',
        'height',
        'file_size_bytes',
        'original_key',
        'sort_order',
    ];

    protected $casts = [
        'variants' => 'array',
        'width' => 'integer',
        'height' => 'integer',
        'file_size_bytes' => 'integer',
    ];

    protected $appends = [
        'url',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function getUrlAttribute(): string
    {
        return ProductImageResolver::resolve($this->object_key);
    }

    public function variantUrl(string $variant = 'card', ?string $fallback = null): string
    {
        return ProductImageResolver::resolveVariant($this->object_key, $variant, $this->variants, $fallback);
    }

    public function srcset(): string
    {
        return ProductImageResolver::resolveSrcset($this->object_key, $this->variants);
    }
}
