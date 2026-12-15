<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Driver extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'user_id',
        'name_ar',
        'name_en',
        'national_id',
        'phone',
        'email',
        'photo_key',
        'license_number',
        'license_expiry',
        'national_id_front_key',
        'national_id_back_key',
        'license_front_key',
        'license_back_key',
        'verification_status',
        'account_status',
        'availability_status',
        'current_lat',
        'current_lng',
        'location_accuracy_m',
        'last_location_at',
        'active_vehicle_id',
        'created_by_admin',
        'admin_notes',
        'rejection_reason',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'verification_status' => DriverVerificationStatus::class,
        'account_status' => DriverAccountStatus::class,
        'created_by_admin' => 'boolean',
        'license_expiry' => 'date',
        'verified_at' => 'datetime',
        'last_location_at' => 'datetime',
        'current_lat' => 'float',
        'current_lng' => 'float',
        'location_accuracy_m' => 'float',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Driver $driver): void {
            if (empty($driver->public_id)) {
                $driver->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(DriverVehicle::class);
    }

    public function activeVehicle(): BelongsTo
    {
        return $this->belongsTo(DriverVehicle::class, 'active_vehicle_id');
    }

    public function isVerified(): bool
    {
        return $this->verification_status === DriverVerificationStatus::Verified;
    }

    public function isActive(): bool
    {
        return $this->account_status === DriverAccountStatus::Active;
    }
}
