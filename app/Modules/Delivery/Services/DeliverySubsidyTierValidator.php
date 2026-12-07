<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Models\DeliverySubsidyRule;
use Illuminate\Validation\ValidationException;

class DeliverySubsidyTierValidator
{
    /**
     * Validate tier boundaries, percentage/cap constraints, and mutual exclusivity against active tiers.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function validateForSave(array $data, ?DeliverySubsidyRule $ignoreRule = null): void
    {
        $min = round((float) ($data['min_order_value'] ?? -1), 4);
        $max = isset($data['max_order_value']) && $data['max_order_value'] !== '' && $data['max_order_value'] !== null
            ? round((float) $data['max_order_value'], 4)
            : null;
        $pct = round((float) ($data['subsidy_percentage'] ?? -1), 2);
        $cap = isset($data['max_platform_subsidy']) && $data['max_platform_subsidy'] !== '' && $data['max_platform_subsidy'] !== null
            ? round((float) $data['max_platform_subsidy'], 4)
            : null;
        $isActive = (bool) ($data['is_active'] ?? false);

        if ($min < 0) {
            throw ValidationException::withMessages([
                'min_order_value' => ['Minimum order value cannot be negative.'],
            ]);
        }

        if ($max !== null && $max <= $min) {
            throw ValidationException::withMessages([
                'max_order_value' => ['Maximum order value must be strictly greater than minimum order value (half-open range min <= V < max).'],
            ]);
        }

        if ($pct < 0 || $pct > 100) {
            throw ValidationException::withMessages([
                'subsidy_percentage' => ['Subsidy percentage must be between 0% and 100%.'],
            ]);
        }

        if ($cap !== null && $cap < 0) {
            throw ValidationException::withMessages([
                'max_platform_subsidy' => ['Maximum platform subsidy cap cannot be negative.'],
            ]);
        }

        if (! $isActive) {
            return;
        }

        $activeTiers = DeliverySubsidyRule::query()
            ->eligiblePercentageTiers()
            ->where('is_active', true)
            ->when($ignoreRule !== null, fn ($q) => $q->where('id', '!=', $ignoreRule->id))
            ->orderBy('min_order_value')
            ->get();

        foreach ($activeTiers as $other) {
            $otherMin = round((float) $other->min_order_value, 4);
            $otherMax = $other->max_order_value !== null ? round((float) $other->max_order_value, 4) : null;

            if ($max === null && $otherMax === null) {
                throw ValidationException::withMessages([
                    'max_order_value' => ["An unlimited upper-bound active tier ({$other->name_en}) already exists."],
                ]);
            }

            if ($min === $otherMin && $max === $otherMax) {
                throw ValidationException::withMessages([
                    'min_order_value' => ["An active tier with range [{$min}, ".($max ?? '∞').") already exists ({$other->name_en})."],
                ]);
            }

            // Half-open [min, max) overlap check: minA < maxB AND minB < maxA
            $aLessB = $otherMax === null || $min < $otherMax;
            $bLessA = $max === null || $otherMin < $max;

            if ($aLessB && $bLessA) {
                throw ValidationException::withMessages([
                    'min_order_value' => [
                        "Range [{$min}, ".($max ?? '∞').") overlaps with active tier \"{$other->name_en}\" [{$otherMin}, ".($otherMax ?? '∞').').',
                    ],
                ]);
            }
        }
    }

    /**
     * Detect configuration gaps or missing unlimited upper-bound tier across active percentage tiers.
     *
     * @return array<int, string>
     */
    public function detectActiveRangeGaps(): array
    {
        $tiers = DeliverySubsidyRule::query()
            ->eligiblePercentageTiers()
            ->where('is_active', true)
            ->orderBy('min_order_value')
            ->get();

        if ($tiers->isEmpty()) {
            return ['No active percentage subsidy tiers are configured; orders will receive 0 EGP platform subsidy.'];
        }

        $warnings = [];
        $firstMin = (float) $tiers->first()->min_order_value;
        if ($firstMin > 0) {
            $warnings[] = 'Orders with merchandise subtotal from 0 to '.number_format($firstMin, 2).' EGP do not match any active tier.';
        }

        $previousMax = null;
        foreach ($tiers as $index => $tier) {
            $min = (float) $tier->min_order_value;
            $max = $tier->max_order_value !== null ? (float) $tier->max_order_value : null;

            if ($index > 0 && $previousMax !== null && abs($min - $previousMax) > 0.0001) {
                $warnings[] = 'Range gap detected between '.number_format($previousMax, 2).' EGP and '.number_format($min, 2).' EGP.';
            }

            $previousMax = $max;
        }

        if ($previousMax !== null) {
            $warnings[] = 'No active unlimited upper-bound tier (max = ∞) exists; orders >= '.number_format($previousMax, 2).' EGP will receive 0 EGP subsidy.';
        }

        return $warnings;
    }
}
