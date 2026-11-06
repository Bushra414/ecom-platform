<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformCommissionConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'scope_type',
        'scope_id',
        'percentage_rate',
        'fixed_fee',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'percentage_rate' => 'decimal:2',
        'fixed_fee' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
