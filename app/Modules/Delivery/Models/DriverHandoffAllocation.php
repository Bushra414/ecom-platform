<?php

namespace App\Modules\Delivery\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverHandoffAllocation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'driver_reconciliation_id',
        'delivery_transaction_id',
        'allocated_piasters',
    ];

    protected $casts = [
        'allocated_piasters' => 'integer',
        'created_at' => 'datetime',
    ];

    public function reconciliation(): BelongsTo
    {
        return $this->belongsTo(DriverReconciliation::class, 'driver_reconciliation_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(DeliveryTransaction::class, 'delivery_transaction_id');
    }
}
