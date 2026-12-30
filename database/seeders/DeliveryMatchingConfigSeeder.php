<?php

namespace Database\Seeders;

use App\Modules\Delivery\Models\DeliveryMatchingConfig;
use Illuminate\Database\Seeder;

class DeliveryMatchingConfigSeeder extends Seeder
{
    public function run(): void
    {
        $config = DeliveryMatchingConfig::query()->firstOrCreate(
            ['name' => 'Cairo Default Proximity Matching'],
            [
                'initial_radius_km' => 3.00,
                'radius_expansion_km' => 3.00,
                'max_radius_km' => 15.00,
                'max_drivers_per_batch' => 10,
                'max_location_age_minutes' => 30,
                'required_driver_verification_status' => 'verified',
                'required_vehicle_verification_status' => 'verified',
                'is_active' => true,
                'notes' => 'Default dispatch ring configuration for Greater Cairo pilot operations.',
            ]
        );

        // Ensure at least one config is active if table was empty or all inactive
        if (! DeliveryMatchingConfig::query()->where('is_active', true)->exists()) {
            $config->markAsActive();
        }
    }
}
