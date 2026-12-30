<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductIdentifierHistory extends Model
{
    public $timestamps = false;

    protected $table = 'product_identifier_history';

    protected $fillable = [
        'product_variant_id',
        'identifier_type',
        'old_value',
        'new_value',
        'is_verified_gtin',
        'actor_id',
        'reason',
        'created_at',
    ];

    protected $casts = [
        'is_verified_gtin' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
