<?php

namespace App\Modules\Stores\Enums;

enum StoreVisibility: string
{
    case Hidden = 'hidden';
    case Public = 'public';

    public function isPublic(): bool
    {
        return $this === self::Public;
    }
}
