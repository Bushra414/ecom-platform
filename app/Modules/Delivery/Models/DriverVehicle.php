<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DriverVehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'driver_id',
        'vehicle_type_id',
        'plate_number',
        'make',
        'model',
        'year',
        'color',
        'registration_doc_key',
        'insurance_doc_key',
        'vehicle_photo_key',
        'verification_status',
        'admin_notes',
        'rejection_reason',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'verification_status' => VehicleVerificationStatus::class,
        'year' => 'integer',
        'verified_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DriverVehicle $vehicle): void {
            if (empty($vehicle->public_id)) {
                $vehicle->public_id = (string) Str::ulid();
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

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VehicleVerificationStatus::Verified;
    }
}

