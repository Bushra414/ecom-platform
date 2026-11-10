<?php

namespace App\Modules\Delivery\Enums;

enum VehicleVerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => app()->getLocale() === 'ar' ? 'قيد المراجعة' : 'Pending Review',
            self::Verified => app()->getLocale() === 'ar' ? 'موثقة ومعتمدة' : 'Verified',
            self::Rejected => app()->getLocale() === 'ar' ? 'مرفوضة' : 'Rejected',
            self::Suspended => app()->getLocale() === 'ar' ? 'معلقة' : 'Suspended',
        };
    }
}

