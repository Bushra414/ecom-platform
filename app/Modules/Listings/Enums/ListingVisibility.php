<?php

namespace App\Modules\Listings\Enums;

enum ListingVisibility: string
{
    case Hidden = 'hidden';
    case Public = 'public';
    case Unlisted = 'unlisted';

    public function isPublic(): bool
    {
        return $this === self::Public;
    }
}
