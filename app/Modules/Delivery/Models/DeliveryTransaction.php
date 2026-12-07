<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DeliveryTransaction extends Model
{
    protected $fillable = [
        'public_id',
        'order_id',
        'suborder_id',
        'driver_id',
        'gross_delivery_cost',
        'platform_subsidy',
        'customer_contribution',
        'driver_compensation',
        'cash_collected',
        'cash_handed_over',
        'adjustment_amount',
        'adjustment_reason',
        'reconciliation_status',
        'reconciled_by',
        'reconciled_at',
    ];

    protected $casts = [
        'gross_delivery_cost' => 'decimal:4',
        'platform_subsidy' => 'decimal:4',
        'customer_contribution' => 'decimal:4',
        'driver_compensation' => 'decimal:4',
        'cash_collected' => 'decimal:4',
        'cash_handed_over' => 'decimal:4',
        'adjustment_amount' => 'decimal:4',
        'reconciled_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DeliveryTransaction $tx): void {
            if (empty($tx->public_id)) {
                $tx->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
