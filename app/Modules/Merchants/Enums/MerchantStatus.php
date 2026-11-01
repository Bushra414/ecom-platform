<?php

namespace App\Modules\Merchants\Enums;

enum MerchantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Banned = 'banned';

    public function isActive(): bool
    {
        return $this === self::Active;
    }
}
