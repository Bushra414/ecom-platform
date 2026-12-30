<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Orders\Models\Suborder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class DeliveryAssignmentStop extends Model
{
    protected $fillable = [
        'public_id',
        'delivery_assignment_id',
        'suborder_id',
        'stop_sequence',
        'status',
        'pickup_code_hash',
        'pickup_code_encrypted',
        'pickup_code_verified_at',
        'collected_at',
        'notes',
    ];

    protected $hidden = [
        'pickup_code_hash',
        'pickup_code_encrypted',
    ];

    protected $casts = [
        'stop_sequence' => 'integer',
        'pickup_code_verified_at' => 'datetime',
        'collected_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DeliveryAssignmentStop $stop): void {
            if (empty($stop->public_id)) {
                $stop->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(DeliveryAssignment::class, 'delivery_assignment_id');
    }

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class);
    }

    public function generatePickupCode(): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->update([
            'pickup_code_hash' => Hash::make($code),
            'pickup_code_encrypted' => Crypt::encryptString($code),
        ]);

        return $code;
    }

    public function verifyPickupCode(string $code): bool
    {
        if (empty($this->pickup_code_hash) || ! Hash::check(trim($code), $this->pickup_code_hash)) {
            return false;
        }

        $this->update(['pickup_code_verified_at' => now()]);

        return true;
    }

    public function revealPickupCode(): ?string
    {
        if ($this->pickup_code_verified_at !== null || $this->status !== 'pending') {
            return null;
        }

        if (empty($this->pickup_code_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->pickup_code_encrypted);
        } catch (Throwable) {
            return null;
        }
    }
}
