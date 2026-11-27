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
        'sort_order',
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
}
