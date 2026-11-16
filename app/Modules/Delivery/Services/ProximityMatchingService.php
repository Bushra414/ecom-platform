<?php

declare(strict_types=1);

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\DeliveryMatchingConfig;
use App\Modules\Delivery\Models\Driver;
use Illuminate\Support\Collection;

class ProximityMatchingService
{
    public function __construct(
        protected RouteDistanceService $distanceService
    ) {}

    /**
     * Find and rank eligible drivers by proximity to a merchant pickup location.
     *
     * @param  array<int, array{lat: float, lng: float}>  $driverCoordinatesOverride  Optional synthetic coordinates for testing/preview
     * @return Collection<int, array<string, mixed>>
     */
    public function findEligibleDrivers(
        float $merchantLat,
        float $merchantLng,
        ?DeliveryMatchingConfig $config = null,
        ?float $requiredWeightKg = null,
        array $driverCoordinatesOverride = []
    ): Collection {
        $config = $config ?? DeliveryMatchingConfig::where('is_active', true)->first() ?? $this->getDefaultConfig();

        $initialRadius = (float) $config->initial_radius_km;
        $expansion = (float) $config->radius_expansion_km;
        $maxRadius = (float) $config->max_radius_km;
        $maxBatch = (int) $config->max_drivers_per_batch;

        // Query eligible drivers: verified status + active account + has verified active vehicle
        $drivers = Driver::query()
            ->where('verification_status', DriverVerificationStatus::Verified)
            ->where('account_status', DriverAccountStatus::Active)
            ->with(['vehicles' => function ($vq) use ($requiredWeightKg) {
                $vq->where('verification_status', VehicleVerificationStatus::Verified)
                    ->whereHas('vehicleType', function ($tq) use ($requiredWeightKg) {
                        $tq->where('is_active', true);
                        if ($requiredWeightKg !== null) {
                            $tq->where('max_weight_kg', '>=', $requiredWeightKg);
                        }
                    })
                    ->with('vehicleType');
            }])
            ->get()
            ->filter(fn (Driver $d) => $d->vehicles->isNotEmpty());

        $candidates = collect();

        foreach ($drivers as $driver) {
            // Determine driver location: from override map, or mock coordinates near Cairo if preview
            if (isset($driverCoordinatesOverride[$driver->id])) {
                $driverLat = $driverCoordinatesOverride[$driver->id]['lat'];
                $driverLng = $driverCoordinatesOverride[$driver->id]['lng'];
            } else {
                // Deterministic synthetic offset based on driver ID for preview/testing when driver app is not yet live
                $offsetLat = (($driver->id * 17) % 50 - 25) * 0.003;
                $offsetLng = (($driver->id * 23) % 50 - 25) * 0.003;
                $driverLat = $merchantLat + $offsetLat;
                $driverLng = $merchantLng + $offsetLng;
            }

            $distanceKm = $this->distanceService->calculateDistanceKm($merchantLat, $merchantLng, $driverLat, $driverLng);

            if ($distanceKm > $maxRadius) {
                continue;
            }

            // Determine expansion ring
            $ring = 1;
            $currentLimit = $initialRadius;
            while ($distanceKm > $currentLimit && $currentLimit < $maxRadius) {
                $ring++;
                $currentLimit += $expansion;
            }

            $bestVehicle = $driver->vehicles->first();

            $candidates->push([
                'driver' => $driver,
                'vehicle' => $bestVehicle,
                'driver_lat' => $driverLat,
                'driver_lng' => $driverLng,
                'distance_km' => $distanceKm,
                'estimated_duration_minutes' => $this->distanceService->estimateDurationMinutes($distanceKm),
                'ring' => $ring,
            ]);
        }

        return $candidates
            ->sortBy('distance_km')
            ->take($maxBatch)
            ->values();
    }

    private function getDefaultConfig(): DeliveryMatchingConfig
    {
        return new DeliveryMatchingConfig([
            'name' => 'Default Matching Profile',
            'initial_radius_km' => 3.00,
            'radius_expansion_km' => 2.00,
            'max_radius_km' => 15.00,
            'max_drivers_per_batch' => 10,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);
    }
}
