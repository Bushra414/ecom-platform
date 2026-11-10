<?php

namespace App\Services\Delivery;

use App\Modules\Delivery\Models\DeliveryPriceEstimate;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\VehicleType;

class PricingCalculatorService
{
    /**
     * Compute delivery pricing breakdown and suggested price based on vehicle profile and pricing config.
     *
     * @param  array<string, float|null>  $coordinates  ['merchant_lat', 'merchant_lng', 'customer_lat', 'customer_lng']
     */
    public function calculate(
        VehicleType $vehicleType,
        DeliveryPricingConfig $pricingConfig,
        float $distanceKm,
        float $durationMinutes,
        array $coordinates = [],
        bool $persist = false
    ): DeliveryPriceEstimate {
        // 1. Fuel cost per km = (fuel price per liter * consumption per 100km) / 100
        $fuelPricePerLiter = (float) $pricingConfig->fuel_price_per_liter;
        $avgConsumption = (float) $vehicleType->avg_consumption_per_100km;
        $fuelCostPerKm = ($fuelPricePerLiter * $avgConsumption) / 100.0;
        $totalFuelCost = round($distanceKm * $fuelCostPerKm, 2);

        // 2. Vehicle maintenance cost per km
        $maintenanceCostPerKm = (float) $vehicleType->maintenance_cost_per_km;
        $totalMaintenanceCost = round($distanceKm * $maintenanceCostPerKm, 2);

        // 3. Other vehicle operating costs per km
        $otherOperatingCostPerKm = (float) $vehicleType->other_operating_cost_per_km;
        $totalOperatingCost = round($distanceKm * $otherOperatingCostPerKm, 2);

        // 4. Time compensation
        $timeCompensationPerMinute = (float) $pricingConfig->time_compensation_per_minute;
        $totalTimeCompensation = round($durationMinutes * $timeCompensationPerMinute, 2);

        // 5. Base charge (higher of config base charge or vehicle type minimum compensation)
        $configBaseCharge = (float) $pricingConfig->base_charge;
        $vehicleBaseCompensation = (float) $vehicleType->base_compensation;
        $baseCharge = round(max($configBaseCharge, $vehicleBaseCompensation), 2);

        // 6. Handling charge
        $handlingCharge = round((float) $pricingConfig->handling_charge, 2);

        // 7. Subtotal / Raw suggested price
        $rawSuggestedPrice = $baseCharge + $totalFuelCost + $totalMaintenanceCost + $totalOperatingCost + $totalTimeCompensation + $handlingCharge;

        // 8. Clamping with min / max thresholds
        $minPrice = (float) $pricingConfig->min_suggested_price;
        $maxPrice = $pricingConfig->max_suggested_price !== null ? (float) $pricingConfig->max_suggested_price : null;

        $suggestedPrice = max($rawSuggestedPrice, $minPrice);
        if ($maxPrice !== null) {
            $suggestedPrice = min($suggestedPrice, $maxPrice);
        }
        $suggestedPrice = round($suggestedPrice, 2);

        $breakdown = [
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'rates' => [
                'fuel_price_per_liter' => $fuelPricePerLiter,
                'avg_consumption_per_100km' => $avgConsumption,
                'fuel_cost_per_km' => round($fuelCostPerKm, 4),
                'maintenance_cost_per_km' => $maintenanceCostPerKm,
                'other_operating_cost_per_km' => $otherOperatingCostPerKm,
                'time_compensation_per_minute' => $timeCompensationPerMinute,
            ],
            'costs' => [
                'fuel_cost' => $totalFuelCost,
                'maintenance_cost' => $totalMaintenanceCost,
                'operating_cost' => $totalOperatingCost,
                'time_compensation' => $totalTimeCompensation,
                'base_charge' => $baseCharge,
                'handling_charge' => $handlingCharge,
            ],
            'raw_calculated_price' => round($rawSuggestedPrice, 2),
            'clamping' => [
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'applied_clamping' => $rawSuggestedPrice < $minPrice ? 'min' : ($maxPrice && $rawSuggestedPrice > $maxPrice ? 'max' : 'none'),
            ],
            'final_suggested_price' => $suggestedPrice,
        ];

        $attributes = [
            'pricing_config_id' => $pricingConfig->id,
            'vehicle_type_id' => $vehicleType->id,
            'merchant_lat' => $coordinates['merchant_lat'] ?? null,
            'merchant_lng' => $coordinates['merchant_lng'] ?? null,
            'customer_lat' => $coordinates['customer_lat'] ?? null,
            'customer_lng' => $coordinates['customer_lng'] ?? null,
            'route_distance_km' => $distanceKm,
            'route_duration_minutes' => $durationMinutes,
            'fuel_cost' => $totalFuelCost,
            'maintenance_cost' => $totalMaintenanceCost,
            'operating_cost' => $totalOperatingCost,
            'time_compensation' => $totalTimeCompensation,
            'base_charge' => $baseCharge,
            'handling_charge' => $handlingCharge,
            'suggested_price' => $suggestedPrice,
            'breakdown_json' => $breakdown,
        ];

        if ($persist) {
            return DeliveryPriceEstimate::create($attributes);
        }

        return new DeliveryPriceEstimate($attributes);
    }
}

