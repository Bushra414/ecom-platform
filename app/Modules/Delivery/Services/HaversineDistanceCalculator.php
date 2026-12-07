<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Contracts\DistanceCalculator;

class HaversineDistanceCalculator implements DistanceCalculator
{
    public function __construct(
        private readonly RouteDistanceService $routeDistanceService,
    ) {}

    public function calculateDistanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        return $this->routeDistanceService->calculateDistanceKm($fromLat, $fromLng, $toLat, $toLng);
    }

    public function approximationLabel(): string
    {
        return 'haversine_straight_line_approximation';
    }
}
