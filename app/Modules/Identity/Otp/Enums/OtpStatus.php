<?php

namespace App\Modules\Identity\Otp\Enums;

enum OtpStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Expired = 'expired';
    case Exhausted = 'exhausted';

    public function isPending(): bool
    {
        return $this === self::Pending;
    }
}
