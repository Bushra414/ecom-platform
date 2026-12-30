<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Contracts\DistanceCalculator;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Services\Settings\PlatformSettingsService;

class CustomerDeliveryPricingService
{
    public function __construct(
        private readonly DistanceCalculator $distanceCalculator,
        private readonly PlatformSettingsService $settings,
        private readonly DeliverySubsidyTierValidator $tierValidator,
    ) {}

    public function currentConfigVersion(): string
    {
        $ratePerKm = $this->settings->getFloat('delivery.rate_per_km', 11.00);
        $maxWeightKg = $this->settings->getFloat('delivery.max_weight_kg', 20.00);
        $subsidiesEnabled = $this->settings->getBool('delivery.subsidies_enabled', true);

        $tiers = DeliverySubsidyRule::query()
            ->eligiblePercentageTiers()
            ->where('is_active', true)
            ->orderBy('min_order_value')
            ->orderBy('id')
            ->get(['id', 'min_order_value', 'max_order_value', 'subsidy_percentage', 'max_platform_subsidy', 'updated_at'])
            ->toArray();

        return sha1((string) json_encode([
            'rate_per_km' => round($ratePerKm, 2),
            'max_weight_kg' => round($maxWeightKg, 2),
            'subsidies_enabled' => $subsidiesEnabled,
            'tiers' => $tiers,
        ]));
    }

    /**
     * Apply configured percentage-based subsidy tier to a precomputed gross delivery cost.
     *
     * @return array<string, mixed>
     */
    public function applyTierToGrossCost(
        float $grossDeliveryCost,
        float $merchandiseSubtotal,
        ?DeliverySubsidyRule $overrideRule = null,
    ): array {
        $subsidiesEnabled = $this->settings->getBool('delivery.subsidies_enabled', true);
        $gross = round(max(0.0, $grossDeliveryCost), 2);
        $subtotal = round(max(0.0, $merchandiseSubtotal), 2);

        $appliedRule = null;

        if ($overrideRule !== null) {
            if (! $overrideRule->is_legacy_fixed && $overrideRule->appliesTo($subtotal)) {
                $appliedRule = $overrideRule;
            }
        } elseif ($subsidiesEnabled) {
            $rules = DeliverySubsidyRule::query()
                ->eligiblePercentageTiers()
                ->where('is_active', true)
                ->orderBy('min_order_value')
                ->orderBy('id')
                ->get();

            foreach ($rules as $rule) {
                if ($rule->appliesTo($subtotal)) {
                    $appliedRule = $rule;
                    break;
                }
            }
        }

        $percentage = 0.0;
        $rawPercentageSubsidy = 0.0;
        $cap = null;
        $subsidyAmount = 0.0;
        $capApplied = false;

        if ($appliedRule !== null) {
            $percentage = $appliedRule->effectivePercentage();
            $rawPercentageSubsidy = $appliedRule->computePercentageSubsidy($gross);
            $cap = $appliedRule->max_platform_subsidy !== null
                ? round(max(0.0, (float) $appliedRule->max_platform_subsidy), 2)
                : null;
            $subsidyAmount = $appliedRule->computeSubsidy($gross);
            $capApplied = $cap !== null && $rawPercentageSubsidy > $cap;
        }

        $customerContribution = round(max(0.0, $gross - $subsidyAmount), 2);
        $missingTier = $subsidiesEnabled && $appliedRule === null;

        $tierPayload = $appliedRule ? [
            'id' => $appliedRule->id,
            'public_id' => $appliedRule->public_id,
            'name_en' => $appliedRule->name_en,
            'name_ar' => $appliedRule->name_ar,
            'min_order_value' => round((float) $appliedRule->min_order_value, 2),
            'max_order_value' => $appliedRule->max_order_value !== null ? round((float) $appliedRule->max_order_value, 2) : null,
            'subsidy_type' => 'percentage',
            'subsidy_value' => $percentage,
            'subsidy_percentage' => $percentage,
            'max_platform_subsidy' => $cap,
        ] : null;

        return [
            'subsidies_enabled' => $subsidiesEnabled,
            'gross_delivery_cost' => $gross,
            'subsidy_applied' => $subsidyAmount > 0,
            'subsidy_tier' => $tierPayload,
            'applied_subsidy_rule_id' => $appliedRule?->id,
            'subsidy_percentage' => $percentage,
            'raw_percentage_subsidy' => $rawPercentageSubsidy,
            'subsidy_cap' => $cap,
            'cap_applied' => $capApplied,
            'subsidy_amount' => $subsidyAmount,
            'platform_subsidy' => $subsidyAmount,
            'customer_delivery_contribution' => $customerContribution,
            'customer_contribution' => $customerContribution,
            'missing_tier' => $missingTier,
            'applied_rule' => $tierPayload,
        ];
    }

    /**
     * Calculate customer delivery cost (11 EGP/km default), weight eligibility (20 kg max),
     * and platform-funded subsidy split across one or more merchant pickup locations.
     *
     * Note: Driver-to-merchant dispatch distance is NEVER added to customer delivery cost.
     *
     * @param  array<int, array{lat: float, lng: float, label?: string}>  $pickupLocations
     * @return array<string, mixed>
     */
    public function calculate(
        array $pickupLocations,
        float $customerLat,
        float $customerLng,
        float $merchandiseSubtotal,
        float $totalWeightKg = 0.0,
        ?DeliverySubsidyRule $overrideRule = null,
    ): array {
        $ratePerKm = $this->settings->getFloat('delivery.rate_per_km', 11.00);
        $maxWeightKg = $this->settings->getFloat('delivery.max_weight_kg', 20.00);
        $subsidiesEnabled = $this->settings->getBool('delivery.subsidies_enabled', true);

        $errors = [];

        if (empty($pickupLocations)) {
            $errors[] = 'At least one merchant pickup location with valid coordinates is required.';
        }

        if ($customerLat < -90 || $customerLat > 90 || $customerLng < -180 || $customerLng > 180) {
            $errors[] = 'Customer destination coordinates are out of valid geographic bounds.';
        }

        $weightEligible = $totalWeightKg <= $maxWeightKg;
        if (! $weightEligible) {
            $errors[] = "Total order weight ({$totalWeightKg} kg) exceeds maximum allowed delivery weight ({$maxWeightKg} kg).";
        }

        $storeDistances = [];
        $totalDistanceKm = 0.0;
        $prevLat = null;
        $prevLng = null;

        // Sequential route distance: pickup_1 -> pickup_2 -> ... -> pickup_n -> customer
        foreach ($pickupLocations as $index => $loc) {
            $lat = (float) ($loc['lat'] ?? 0);
            $lng = (float) ($loc['lng'] ?? 0);
            $legKm = ($prevLat !== null && $prevLng !== null)
                ? $this->distanceCalculator->calculateDistanceKm($prevLat, $prevLng, $lat, $lng)
                : 0.0;
            $directKm = $this->distanceCalculator->calculateDistanceKm($lat, $lng, $customerLat, $customerLng);
            $totalDistanceKm += $legKm;
            $prevLat = $lat;
            $prevLng = $lng;
            $storeDistances[] = [
                'label' => $loc['label'] ?? ('Store #'.($index + 1)),
                'lat' => $lat,
                'lng' => $lng,
                'distance_km' => round($directKm, 3),
            ];
        }

        if ($prevLat !== null && $prevLng !== null) {
            $totalDistanceKm += $this->distanceCalculator->calculateDistanceKm($prevLat, $prevLng, $customerLat, $customerLng);
        }

        $totalDistanceKm = round($totalDistanceKm, 3);
        $grossDeliveryCost = round($totalDistanceKm * $ratePerKm, 2);

        return $this->buildPricingResponse(
            errors: $errors,
            distanceSource: $this->distanceCalculator->approximationLabel(),
            storeDistances: $storeDistances,
            participatingStoresCount: count($pickupLocations),
            totalDistanceKm: $totalDistanceKm,
            ratePerKm: $ratePerKm,
            grossDeliveryCost: $grossDeliveryCost,
            merchandiseSubtotal: $merchandiseSubtotal,
            totalWeightKg: $totalWeightKg,
            maxWeightKg: $maxWeightKg,
            weightEligible: $weightEligible,
            overrideRule: $overrideRule,
        );
    }

    /**
     * Simulate or calculate delivery pricing directly from a known distance in km.
     *
     * @return array<string, mixed>
     */
    public function calculateForDistance(
        float $distanceKm,
        float $merchandiseSubtotal,
        float $totalWeightKg = 0.0,
        ?DeliverySubsidyRule $overrideRule = null,
        int $storesCount = 1,
    ): array {
        $ratePerKm = $this->settings->getFloat('delivery.rate_per_km', 11.00);
        $maxWeightKg = $this->settings->getFloat('delivery.max_weight_kg', 20.00);
        $errors = [];

        if ($distanceKm < 0) {
            $errors[] = 'Delivery distance cannot be negative.';
        }

        $weightEligible = $totalWeightKg <= $maxWeightKg;
        if (! $weightEligible) {
            $errors[] = "Total order weight ({$totalWeightKg} kg) exceeds maximum allowed delivery weight ({$maxWeightKg} kg).";
        }

        $totalDistanceKm = round(max(0.0, $distanceKm), 3);
        $grossDeliveryCost = round($totalDistanceKm * $ratePerKm, 2);

        return $this->buildPricingResponse(
            errors: $errors,
            distanceSource: 'manual_distance_input',
            storeDistances: [],
            participatingStoresCount: max(1, $storesCount),
            totalDistanceKm: $totalDistanceKm,
            ratePerKm: $ratePerKm,
            grossDeliveryCost: $grossDeliveryCost,
            merchandiseSubtotal: $merchandiseSubtotal,
            totalWeightKg: $totalWeightKg,
            maxWeightKg: $maxWeightKg,
            weightEligible: $weightEligible,
            overrideRule: $overrideRule,
        );
    }

    /**
     * @param  array<int, string>  $errors
     * @param  array<int, array<string, mixed>>  $storeDistances
     * @return array<string, mixed>
     */
    private function buildPricingResponse(
        array $errors,
        string $distanceSource,
        array $storeDistances,
        int $participatingStoresCount,
        float $totalDistanceKm,
        float $ratePerKm,
        float $grossDeliveryCost,
        float $merchandiseSubtotal,
        float $totalWeightKg,
        float $maxWeightKg,
        bool $weightEligible,
        ?DeliverySubsidyRule $overrideRule = null,
    ): array {
        $tierResult = $this->applyTierToGrossCost($grossDeliveryCost, $merchandiseSubtotal, $overrideRule);
        $customerContribution = (float) $tierResult['customer_delivery_contribution'];
        $subtotal = round(max(0.0, $merchandiseSubtotal), 2);
        $finalPayable = round($subtotal + $customerContribution, 2);
        $warnings = $this->tierValidator->detectActiveRangeGaps();

        return array_merge([
            'valid' => empty($errors),
            'errors' => $errors,
            'currency' => 'EGP',
            'distance_source' => $distanceSource,
            'merchandise_subtotal' => $subtotal,
            'total_weight' => round($totalWeightKg, 2),
            'total_weight_kg' => round($totalWeightKg, 2),
            'max_weight_kg' => round($maxWeightKg, 2),
            'weight_eligible' => $weightEligible,
            'participating_stores_count' => $participatingStoresCount,
            'store_distances' => $storeDistances,
            'delivery_distance_km' => $totalDistanceKm,
            'delivery_rate_per_km' => round($ratePerKm, 2),
            'rate_per_km' => round($ratePerKm, 2),
            'total_payable' => $finalPayable,
            'final_payable' => $finalPayable,
            'config_version' => $this->currentConfigVersion(),
            'config_warnings' => $warnings,
        ], $tierResult);
    }
}
