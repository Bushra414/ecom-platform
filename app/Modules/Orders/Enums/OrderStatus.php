<?php

namespace App\Modules\Orders\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function labelAr(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار التأكيد',
            self::Confirmed => 'تم التأكيد',
            self::Processing => 'قيد التجهيز والشحن',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغي',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::Pending => 'Pending Confirmation',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function label(?string $locale = null): string
    {
        $resolvedLocale = $locale ?? app()->getLocale();

        return $resolvedLocale === 'ar' ? $this->labelAr() : $this->labelEn();
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Completed => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
            self::Confirmed, self::Processing => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
            self::Cancelled => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
            self::Pending => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
        };
    }
}
