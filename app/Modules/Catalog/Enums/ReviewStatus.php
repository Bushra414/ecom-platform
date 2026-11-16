<?php

namespace App\Modules\Catalog\Enums;

enum ReviewStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';

    public function labelAr(): string
    {
        return match ($this) {
            self::Published => 'منشور',
            self::Hidden => 'مخفي',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::Published => 'Published',
            self::Hidden => 'Hidden',
        };
    }
}
