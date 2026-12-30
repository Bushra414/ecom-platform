<?php

declare(strict_types=1);

namespace App\Services\Finance;

final class Money
{
    /**
     * Convert an EGP amount (decimal string, float, or int) into integer piasters.
     */
    public static function toPiasters(int|float|string|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        if (is_string($amount) && preg_match('/^-?\d+(?:\.\d+)?$/', trim($amount))) {
            $normalized = trim($amount);
            $negative = str_starts_with($normalized, '-');
            $unsigned = ltrim($normalized, '-');
            [$whole, $frac] = array_pad(explode('.', $unsigned, 2), 2, '');
            $fracPadded = str_pad(substr($frac, 0, 3), 3, '0');
            $piasters = ((int) $whole * 100) + (int) substr($fracPadded, 0, 2);
            if ((int) $fracPadded[2] >= 5) {
                $piasters++;
            }

            return $negative ? -$piasters : $piasters;
        }

        return (int) round(((float) $amount) * 100);
    }

    /**
     * Format integer piasters as a fixed 2-decimal EGP string.
     */
    public static function fromPiasters(int $piasters): string
    {
        $sign = $piasters < 0 ? '-' : '';
        $abs = abs($piasters);

        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }

    /**
     * Convert integer piasters to a rounded float strictly for JSON API serialization.
     */
    public static function toFloat(int $piasters): float
    {
        return (float) self::fromPiasters($piasters);
    }
}
