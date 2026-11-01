<?php

namespace App\Modules\Merchants\Enums;

enum VerificationStatus: string
{
    case NotSubmitted = 'not_submitted';
    case Pending = 'pending';
    case NeedsChanges = 'needs_changes';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function isApproved(): bool
    {
        return $this === self::Approved;
    }
}
