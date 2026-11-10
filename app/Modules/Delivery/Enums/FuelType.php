<?php

namespace App\Modules\Delivery\Enums;

enum FuelType: string
{
    case Petrol = 'petrol';
    case Diesel = 'diesel';
    case Electric = 'electric';

    public function label(): string
    {
        return match ($this) {
            self::Petrol => app()->getLocale() === 'ar' ? 'بنزين' : 'Petrol',
            self::Diesel => app()->getLocale() === 'ar' ? 'سولار / ديزل' : 'Diesel',
            self::Electric => app()->getLocale() === 'ar' ? 'كهرباء' : 'Electric',
        };
    }
}

