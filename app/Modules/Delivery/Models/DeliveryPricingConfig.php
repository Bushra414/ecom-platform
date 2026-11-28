<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use App\Modules\Delivery\Enums\FuelType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class DeliveryPricingConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'fuel_type',
        'fuel_price_per_liter',
        'base_charge',
        'time_compensation_per_minute',
        'handling_charge',
        'min_suggested_price',
        'max_suggested_price',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'fuel_type' => FuelType::class,
        'fuel_price_per_liter' => 'decimal:2',
        'base_charge' => 'decimal:2',
        'time_compensation_per_minute' => 'decimal:4',
        'handling_charge' => 'decimal:2',
        'min_suggested_price' => 'decimal:2',
        'max_suggested_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function estimates(): HasMany
    {
        return $this->hasMany(DeliveryPriceEstimate::class, 'pricing_config_id');
    }

    /**
     * Mark this configuration as active and deactivate all other configs with the same fuel type.
     */
    public function markAsActive(): void
    {
        DB::transaction(function (): void {
            static::query()->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });
    }
}
