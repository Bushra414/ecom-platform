<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DriverReconciliation extends Model
{
    protected $fillable = [
        'public_id',
        'driver_id',
        'period_start',
        'period_end',
        'total_compensation',
        'total_cash_collected',
        'total_cash_handed_over',
        'net_balance',
        'expected_amount_piasters',
        'actual_received_piasters',
        'difference_piasters',
        'status',
        'handoff_type',
        'handoff_code',
        'receipt_reference',
        'meeting_location',
        'denomination_json',
        'notes',
        'reconciled_by',
        'reconciled_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_compensation' => 'decimal:4',
        'total_cash_collected' => 'decimal:4',
        'total_cash_handed_over' => 'decimal:4',
        'net_balance' => 'decimal:4',
        'expected_amount_piasters' => 'integer',
        'actual_received_piasters' => 'integer',
        'difference_piasters' => 'integer',
        'denomination_json' => 'array',
        'reconciled_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DriverReconciliation $rec): void {
            if (empty($rec->public_id)) {
                $rec->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(DriverHandoffAllocation::class);
    }
}
