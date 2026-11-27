<?php

namespace App\Modules\Stores\Enums;

enum StoreStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function isInactive(): bool
    {
        return $this === self::Inactive;
    }

    public function labelAr(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::PendingReview => 'قيد المراجعة',
            self::Active => 'نشط ويعمل',
            self::Inactive => 'متوقف مؤقتاً (غير نشط)',
            self::Suspended => 'معلق إدارياً',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingReview => 'Pending Review',
            self::Active => 'Active',
            self::Inactive => 'Deactivated / Inactive',
            self::Suspended => 'Suspended',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
            self::Inactive => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
            self::PendingReview => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
            self::Suspended => 'bg-rose-500/15 text-rose-400 border-rose-500/30',
            self::Draft => 'bg-slate-600/15 text-slate-400 border-slate-600/30',
        };
    }
}
