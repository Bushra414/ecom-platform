<?php

namespace App\Modules\Stores\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreMedia extends Model
{
    protected $fillable = [
        'store_id',
        'object_key',
        'kind',
        'sort_order',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
