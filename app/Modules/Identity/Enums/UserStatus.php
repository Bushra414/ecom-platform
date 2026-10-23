<?php

namespace App\Modules\Identity\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Banned = 'banned';

    /**
     * Determine if the user is permitted to authenticate.
     */
    public function canAuthenticate(): bool
    {
        return $this === self::Active;
    }
}
