<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Services\Finance\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DeliveryTransaction extends Model
{
    protected $fillable = [
        'public_id',
        'order_id',
        'suborder_id',
        'driver_id',
        'delivery_assignment_id',
        'gross_delivery_cost',
        'platform_subsidy',
        'customer_contribution',
        'driver_compensation',
        'cash_collected',
        'cash_handed_over',
        'expected_cod_piasters',
        'actual_cod_piasters',
        'base_pay_piasters',
        'distance_pay_piasters',
        'extra_pickup_pay_piasters',
        'route_distance_km',
        'pickup_count',
        'rate_snapshot_json',
        'adjustment_amount',
        'adjustment_reason',
        'reconciliation_status',
        'handoff_status',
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
        'expected_cod_piasters' => 'integer',
        'actual_cod_piasters' => 'integer',
        'base_pay_piasters' => 'integer',
        'distance_pay_piasters' => 'integer',
        'extra_pickup_pay_piasters' => 'integer',
        'route_distance_km' => 'float',
        'pickup_count' => 'integer',
        'rate_snapshot_json' => 'array',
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

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(DeliveryAssignment::class, 'delivery_assignment_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(DriverHandoffAllocation::class);
    }

    public function outstandingPiasters(): int
    {
        $expected = $this->expected_cod_piasters ?? Money::toPiasters($this->cash_collected);
        $handed = Money::toPiasters($this->cash_handed_over);

        return max(0, $expected - $handed);
    }
}
