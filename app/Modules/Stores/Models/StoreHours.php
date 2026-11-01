<?php

namespace App\Modules\Stores\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreHours extends Model
{
    protected $fillable = [
        'store_id',
        'weekday',
        'opens_at',
        'closes_at',
        'is_closed',
    ];

    protected $casts = [
        'weekday' => 'integer',
        'is_closed' => 'boolean',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
