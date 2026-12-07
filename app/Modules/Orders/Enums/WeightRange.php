<?php

namespace App\Modules\Orders\Enums;

enum WeightRange: string
{
    case Under2Kg = 'under_2kg';
    case From2To5Kg = '2_to_5kg';
    case From5To10Kg = '5_to_10kg';
    case From10To15Kg = '10_to_15kg';
    case From15To20Kg = '15_to_20kg';
    case Over20Kg = 'over_20kg';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function estimatedKg(): float
    {
        return match ($this) {
            self::Under2Kg => 1.50,
            self::From2To5Kg => 3.50,
            self::From5To10Kg => 7.50,
            self::From10To15Kg => 12.50,
            self::From15To20Kg => 17.50,
            self::Over20Kg => 25.00,
        };
    }

    public function exceedsCourierLimit(float $maxWeightKg = 20.0): bool
    {
        return $this === self::Over20Kg || $this->estimatedKg() > $maxWeightKg;
    }

    public function label(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this) {
            self::Under2Kg => $isAr ? 'أقل من ٢ كجم' : 'Under 2 kg',
            self::From2To5Kg => $isAr ? '٢ – ٥ كجم' : '2 – 5 kg',
            self::From5To10Kg => $isAr ? '٥ – ١٠ كجم' : '5 – 10 kg',
            self::From10To15Kg => $isAr ? '١٠ – ١٥ كجم' : '10 – 15 kg',
            self::From15To20Kg => $isAr ? '١٥ – ٢٠ كجم' : '15 – 20 kg',
            self::Over20Kg => $isAr ? 'أكثر من ٢٠ كجم (يتطلب تقسيم أو استلام من الفرع)' : 'Over 20 kg (Requires split / store pickup)',
        };
    }
}
