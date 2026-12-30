<?php

namespace Database\Seeders;

use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Models\VehicleType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VehicleTypeSeeder extends Seeder
{
    /**
     * Seed default active vehicle types for driver onboarding and dispatch.
     */
    public function run(): void
    {
        $types = [
            [
                'name_en' => 'Motorcycle',
                'name_ar' => 'دراجة نارية (موتوسيكل)',
                'description' => 'Fast urban parcel delivery up to 25 kg',
                'fuel_type' => FuelType::Petrol,
                'avg_consumption_per_100km' => 3.500,
                'fuel_price_reference' => 15.25,
                'maintenance_cost_per_km' => 0.3500,
                'other_operating_cost_per_km' => 0.1500,
                'max_weight_kg' => 25.00,
                'max_length_cm' => 50,
                'max_width_cm' => 40,
                'max_height_cm' => 40,
                'base_compensation' => 25.00,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name_en' => 'Tricycle',
                'name_ar' => 'تروسيكل / توك توك بضائع',
                'description' => 'Local market and heavy parcel delivery up to 150 kg',
                'fuel_type' => FuelType::Petrol,
                'avg_consumption_per_100km' => 5.500,
                'fuel_price_reference' => 15.25,
                'maintenance_cost_per_km' => 0.5500,
                'other_operating_cost_per_km' => 0.2500,
                'max_weight_kg' => 150.00,
                'max_length_cm' => 120,
                'max_width_cm' => 90,
                'max_height_cm' => 90,
                'base_compensation' => 35.00,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name_en' => 'Sedan Car',
                'name_ar' => 'سيارة ملاكي',
                'description' => 'Standard car delivery for medium parcels up to 100 kg',
                'fuel_type' => FuelType::Petrol,
                'avg_consumption_per_100km' => 8.500,
                'fuel_price_reference' => 15.25,
                'maintenance_cost_per_km' => 0.8500,
                'other_operating_cost_per_km' => 0.3500,
                'max_weight_kg' => 100.00,
                'max_length_cm' => 100,
                'max_width_cm' => 80,
                'max_height_cm' => 60,
                'base_compensation' => 45.00,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name_en' => 'Pickup / Van',
                'name_ar' => 'فان / ربع نقل',
                'description' => 'Large commercial and bulk cargo up to 500 kg',
                'fuel_type' => FuelType::Diesel,
                'avg_consumption_per_100km' => 11.000,
                'fuel_price_reference' => 13.50,
                'maintenance_cost_per_km' => 1.2500,
                'other_operating_cost_per_km' => 0.5000,
                'max_weight_kg' => 500.00,
                'max_length_cm' => 220,
                'max_width_cm' => 150,
                'max_height_cm' => 140,
                'base_compensation' => 75.00,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($types as $attributes) {
            $existing = VehicleType::where('name_en', $attributes['name_en'])->first();
            VehicleType::updateOrCreate(
                ['name_en' => $attributes['name_en']],
                array_merge(
                    ['public_id' => $existing?->public_id ?? (string) Str::ulid()],
                    $attributes
                )
            );
        }
    }
}
