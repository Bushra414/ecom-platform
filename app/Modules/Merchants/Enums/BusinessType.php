<?php

namespace App\Modules\Merchants\Enums;

enum BusinessType: string
{
    case Retail = 'retail';
    case Wholesale = 'wholesale';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Retail => 'تجزئة (قطاعي)',
            self::Wholesale => 'جملة',
            self::Both => 'جملة وقطاعي',
        };
    }
}
