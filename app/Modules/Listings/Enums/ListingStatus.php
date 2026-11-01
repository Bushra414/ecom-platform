<?php

namespace App\Modules\Listings\Enums;

enum ListingStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Active = 'active';
    case Paused = 'paused';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function isApproved(): bool
    {
        return $this === self::Active;
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Rejected, self::Paused, self::Active], true);
    }
}
