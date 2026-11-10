<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Delivery\Enums\FuelType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class VehicleType extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'name_ar',
        'name_en',
        'description',
        'fuel_type',
        'avg_consumption_per_100km',
        'fuel_price_reference',
        'maintenance_cost_per_km',
        'other_operating_cost_per_km',
        'max_weight_kg',
        'max_length_cm',
        'max_width_cm',
        'max_height_cm',
        'base_compensation',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'fuel_type' => FuelType::class,
        'avg_consumption_per_100km' => 'decimal:3',
        'fuel_price_reference' => 'decimal:2',
        'maintenance_cost_per_km' => 'decimal:4',
        'other_operating_cost_per_km' => 'decimal:4',
        'max_weight_kg' => 'decimal:2',
        'base_compensation' => 'decimal:2',
        'max_length_cm' => 'integer',
        'max_width_cm' => 'integer',
        'max_height_cm' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (VehicleType $type): void {
            if (empty($type->public_id)) {
                $type->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getNameAttribute(): string
    {
        return app()->getLocale() === 'ar'
            ? ($this->name_ar ?: ($this->name_en ?? ''))
            : ($this->name_en ?: ($this->name_ar ?? ''));
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(DriverVehicle::class);
    }
}

