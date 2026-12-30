<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Settlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'merchant_id',
        'batch_number',
        'period_key',
        'period_start',
        'period_end',
        'scheduled_for',
        'gross_sales',
        'commission_fee',
        'gateway_fee',
        'refund_adjustments',
        'manual_adjustments',
        'adjustment_notes',
        'net_payout',
        'status',
        'payout_reference',
        'payout_method',
        'payout_destination_snapshot',
        'bank_details',
        'processed_by',
        'processed_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'failure_reason',
        'attempt_count',
        'held_reason',
        'held_by',
        'held_at',
        'reconciled_by',
        'reconciled_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'scheduled_for' => 'date',
        'gross_sales' => 'decimal:4',
        'commission_fee' => 'decimal:4',
        'gateway_fee' => 'decimal:4',
        'refund_adjustments' => 'decimal:4',
        'manual_adjustments' => 'decimal:4',
        'net_payout' => 'decimal:4',
        'bank_details' => 'array',
        'attempt_count' => 'integer',
        'processed_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'held_at' => 'datetime',
        'reconciled_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Settlement $settlement): void {
            if (empty($settlement->public_id)) {
                $settlement->public_id = (string) Str::ulid();
            }
            if (empty($settlement->batch_number)) {
                $settlement->batch_number = 'SET-'.strtoupper(Str::random(8));
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'held_by');
    }

    public function payoutAttempts(): HasMany
    {
        return $this->hasMany(SettlementPayoutAttempt::class)->orderBy('attempt_number');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(MerchantFinancialLedger::class);
    }
}
