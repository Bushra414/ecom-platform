<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class DeliveryAssignment extends Model
{
    protected $fillable = [
        'public_id',
        'order_id',
        'suborder_id',
        'driver_id',
        'driver_vehicle_id',
        'status',
        'ring',
        'distance_to_pickup_km',
        'estimated_compensation',
        'cash_to_collect',
        'idempotency_key',
        'expires_at',
        'offered_at',
        'responded_at',
        'arrived_pickup_at',
        'collected_at',
        'started_at',
        'arrived_destination_at',
        'completed_at',
        'rejection_reason',
        'collection_notes',
        'pickup_code_hash',
        'pickup_code_encrypted',
        'pickup_code_verified_at',
    ];

    protected $hidden = [
        'pickup_code_hash',
        'pickup_code_encrypted',
    ];

    protected $casts = [
        'distance_to_pickup_km' => 'float',
        'estimated_compensation' => 'decimal:2',
        'cash_to_collect' => 'decimal:2',
        'expires_at' => 'datetime',
        'offered_at' => 'datetime',
        'responded_at' => 'datetime',
        'arrived_pickup_at' => 'datetime',
        'collected_at' => 'datetime',
        'started_at' => 'datetime',
        'arrived_destination_at' => 'datetime',
        'completed_at' => 'datetime',
        'pickup_code_verified_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DeliveryAssignment $assignment): void {
            if (empty($assignment->public_id)) {
                $assignment->public_id = (string) Str::ulid();
            }
            if (empty($assignment->offered_at)) {
                $assignment->offered_at = now();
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

    public function stops(): HasMany
    {
        return $this->hasMany(DeliveryAssignmentStop::class)->orderBy('stop_sequence');
    }

    public function allStopsCollected(): bool
    {
        $activeStops = $this->stops()->where('status', '!=', 'cancelled')->get(['status']);
        if ($activeStops->isEmpty()) {
            return $this->status === 'collected';
        }

        return $activeStops->every(fn (DeliveryAssignmentStop $stop): bool => $stop->status === 'collected');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(DriverVehicle::class, 'driver_vehicle_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isActiveDelivery(): bool
    {
        return in_array($this->status, [
            'accepted',
            'arrived_pickup',
            'collected',
            'in_transit',
            'arrived_destination',
        ], true);
    }

    public function generatePickupCode(): string
    {
        $code = (string) random_int(100000, 999999);
        $this->update([
            'pickup_code_hash' => Hash::make($code),
            'pickup_code_encrypted' => Crypt::encryptString($code),
            'pickup_code_verified_at' => null,
        ]);

        return $code;
    }

    public function revealPickupCode(): ?string
    {
        if ($this->pickup_code_verified_at !== null
            || ! in_array($this->status, ['accepted', 'arrived_pickup'], true)) {
            return null;
        }

        if (empty($this->pickup_code_encrypted)) {
            return $this->generatePickupCode();
        }

        try {
            return Crypt::decryptString($this->pickup_code_encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    public function verifyPickupCode(string $code): bool
    {
        $trimmed = trim($code);
        if ($trimmed === '' || empty($this->pickup_code_hash)) {
            return false;
        }

        if (Hash::check($trimmed, $this->pickup_code_hash)) {
            $this->update(['pickup_code_verified_at' => now()]);

            return true;
        }

        return false;
    }
}
