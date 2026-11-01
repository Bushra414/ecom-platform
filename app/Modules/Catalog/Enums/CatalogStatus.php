<?php

namespace App\Modules\Catalog\Enums;

enum CatalogStatus: string
{
    case Active = 'active';
    case Provisional = 'provisional';
    case Rejected = 'rejected';
    case Merged = 'merged';

    public function isApproved(): bool
    {
        return $this === self::Active;
    }
}
