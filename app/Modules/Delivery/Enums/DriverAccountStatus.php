<?php

namespace App\Modules\Delivery\Enums;

enum DriverAccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Deactivated = 'deactivated';

    public function label(): string
    {
        return match ($this) {
            self::Active => app()->getLocale() === 'ar' ? 'نشط' : 'Active',
            self::Suspended => app()->getLocale() === 'ar' ? 'موقوف' : 'Suspended',
            self::Deactivated => app()->getLocale() === 'ar' ? 'معطل نهائياً' : 'Deactivated',
        };
    }
}

