<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Settlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'merchant_id',
        'batch_number',
        'period_start',
        'period_end',
        'gross_sales',
        'commission_fee',
        'gateway_fee',
        'net_payout',
        'status',
        'payout_reference',
        'bank_details',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'gross_sales' => 'decimal:4',
        'commission_fee' => 'decimal:4',
        'gateway_fee' => 'decimal:4',
        'net_payout' => 'decimal:4',
        'bank_details' => 'array',
        'processed_at' => 'datetime',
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
}
