<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RefundRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'order_id',
        'suborder_id',
        'customer_id',
        'merchant_id',
        'reason',
        'description',
        'amount',
        'status',
        'merchant_response',
        'merchant_notes',
        'merchant_evidence_media',
        'contested_at',
        'evidence_media',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'evidence_media' => 'array',
        'merchant_evidence_media' => 'array',
        'contested_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (RefundRequest $refund): void {
            if (empty($refund->public_id)) {
                $refund->public_id = (string) Str::ulid();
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
