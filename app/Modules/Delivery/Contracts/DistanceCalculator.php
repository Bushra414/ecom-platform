<?php

namespace App\Modules\Delivery\Contracts;

interface DistanceCalculator
{
    public function calculateDistanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float;

    public function approximationLabel(): string;
}
