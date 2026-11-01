<?php

namespace App\Modules\Listings\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingWarranty extends Model
{
    protected $fillable = [
        'listing_id',
        'warranty_type',
        'months',
        'terms_ar',
        'terms_en',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
