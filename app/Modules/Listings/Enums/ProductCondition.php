<?php

namespace App\Modules\Listings\Enums;

enum ProductCondition: string
{
    case New = 'new';
    case Used = 'used';
    case Refurbished = 'refurbished';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد (New)',
            self::Used => 'مستعمل (Used)',
            self::Refurbished => 'مجدد (Refurbished)',
        };
    }
}
