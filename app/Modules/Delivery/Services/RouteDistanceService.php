<?php

declare(strict_types=1);

namespace App\Modules\Delivery\Services;

class RouteDistanceService
{
    private const EARTH_RADIUS_KM = 6371.0;

    private const AVERAGE_URBAN_SPEED_KMH = 25.0; // typical city traffic in Cairo / Giza

    private const PICKUP_BUFFER_MINUTES = 5.0;

    public function calculateDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $haversine = min(1.0, max(0.0, pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        $angle = 2 * asin(sqrt($haversine));

        return round($angle * self::EARTH_RADIUS_KM, 3);
    }

    public function estimateDurationMinutes(float $distanceKm): float
    {
        $travelMinutes = ($distanceKm / self::AVERAGE_URBAN_SPEED_KMH) * 60.0;

        return round($travelMinutes + self::PICKUP_BUFFER_MINUTES, 1);
    }
}
