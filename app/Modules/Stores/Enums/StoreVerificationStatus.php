<?php

namespace App\Modules\Stores\Enums;

enum StoreVerificationStatus: string
{
    case Draft = 'draft';
    case PendingVerification = 'pending_verification';
    case UnderReview = 'under_review';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function isVerified(): bool
    {
        return $this === self::Verified;
    }

    public function isPending(): bool
    {
        return in_array($this, [self::PendingVerification, self::UnderReview], true);
    }

    public function labelAr(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::PendingVerification => 'في انتظار التوثيق',
            self::UnderReview => 'قيد المراجعة',
            self::Verified => 'موثق ومعتمد',
            self::Rejected => 'مرفوض',
            self::Suspended => 'معلق مؤقتاً',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingVerification => 'Pending Verification',
            self::UnderReview => 'Under Review',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Verified => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
            self::PendingVerification, self::UnderReview => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
            self::Rejected => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
            self::Suspended => 'bg-red-500/10 text-red-400 border-red-500/20',
            self::Draft => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
        };
    }
}
