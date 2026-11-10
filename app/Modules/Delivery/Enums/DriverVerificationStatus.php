<?php

namespace App\Modules\Delivery\Enums;

enum DriverVerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending Review',
            self::Verified => app()->getLocale() === 'ar' ? 'موثق ومعتمد' : 'Verified',
            self::Rejected => app()->getLocale() === 'ar' ? 'مرفوض' : 'Rejected',
            self::Suspended => app()->getLocale() === 'ar' ? 'معلق مؤقتاً' : 'Suspended',
        };
    }
}

