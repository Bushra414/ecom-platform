<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinancialDiscrepancy extends Model
{
    protected $fillable = [
        'public_id',
        'type',
        'source_type',
        'source_id',
        'amount_piasters',
        'currency',
        'status',
        'reason',
        'resolution_notes',
        'reported_by',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'amount_piasters' => 'integer',
        'resolved_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (FinancialDiscrepancy $discrepancy): void {
            if (empty($discrepancy->public_id)) {
                $discrepancy->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
