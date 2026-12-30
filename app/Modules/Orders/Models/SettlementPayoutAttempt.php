<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SettlementPayoutAttempt extends Model
{
    protected $fillable = [
        'public_id',
        'settlement_id',
        'attempt_number',
        'payout_method',
        'amount_piasters',
        'status',
        'payout_reference',
        'failure_reason',
        'attempted_by',
        'attempted_at',
    ];

    protected $casts = [
        'attempt_number' => 'integer',
        'amount_piasters' => 'integer',
        'attempted_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (SettlementPayoutAttempt $attempt): void {
            if (empty($attempt->public_id)) {
                $attempt->public_id = (string) Str::ulid();
            }
            if ($attempt->attempted_at === null) {
                $attempt->attempted_at = now();
            }
        });
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attempted_by');
    }
}
