<?php

namespace App\Modules\Negotiations\Enums;

enum NegotiationStatus: string
{
    case Pending = 'pending';
    case Countered = 'countered';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Converted = 'converted';

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Countered], true);
    }

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::Pending => $locale === 'ar' ? 'قيد الانتظار' : 'Pending',
            self::Countered => $locale === 'ar' ? 'عرض مقابل' : 'Countered',
            self::Accepted => $locale === 'ar' ? 'تم الاتفاق' : 'Agreed',
            self::Rejected => $locale === 'ar' ? 'مرفوض' : 'Rejected',
            self::Cancelled => $locale === 'ar' ? 'ملغي' : 'Cancelled',
            self::Expired => $locale === 'ar' ? 'منتهي الصلاحية' : 'Expired',
            self::Converted => $locale === 'ar' ? 'تم الطلب' : 'Ordered',
        };
    }
}
