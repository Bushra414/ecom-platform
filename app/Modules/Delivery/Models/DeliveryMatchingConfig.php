<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class DeliveryMatchingConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'initial_radius_km',
        'radius_expansion_km',
        'max_radius_km',
        'max_drivers_per_batch',
        'max_location_age_minutes',
        'required_driver_verification_status',
        'required_vehicle_verification_status',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'initial_radius_km' => 'decimal:2',
        'radius_expansion_km' => 'decimal:2',
        'max_radius_km' => 'decimal:2',
        'max_drivers_per_batch' => 'integer',
        'max_location_age_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Mark this matching configuration as active and deactivate all others.
     */
    public function markAsActive(): void
    {
        DB::transaction(function (): void {
            static::query()->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });
    }
}
