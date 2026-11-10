<?php

namespace App\Modules\Delivery\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DeliveryPriceEstimate extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'pricing_config_id',
        'vehicle_type_id',
        'merchant_lat',
        'merchant_lng',
        'customer_lat',
        'customer_lng',
        'route_distance_km',
        'route_duration_minutes',
        'fuel_cost',
        'maintenance_cost',
        'operating_cost',
        'time_compensation',
        'base_charge',
        'handling_charge',
        'suggested_price',
        'breakdown_json',
    ];

    protected $casts = [
        'route_distance_km' => 'decimal:3',
        'route_duration_minutes' => 'decimal:2',
        'fuel_cost' => 'decimal:2',
        'maintenance_cost' => 'decimal:2',
        'operating_cost' => 'decimal:2',
        'time_compensation' => 'decimal:2',
        'base_charge' => 'decimal:2',
        'handling_charge' => 'decimal:2',
        'suggested_price' => 'decimal:2',
        'breakdown_json' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DeliveryPriceEstimate $estimate): void {
            if (empty($estimate->public_id)) {
                $estimate->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function pricingConfig(): BelongsTo
    {
        return $this->belongsTo(DeliveryPricingConfig::class, 'pricing_config_id');
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class, 'vehicle_type_id');
    }
}

