<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingStatusHistory;
use App\Modules\Moderation\Events\ListingDecisionMade;
use Illuminate\Support\Facades\DB;

class RejectListing
{
    public function execute(Listing $listing, User $reviewer, string $reason): Listing
    {
        return DB::transaction(function () use ($listing, $reviewer, $reason): Listing {
            $fromStatus = $listing->status->value;

            $listing->update([
                'status' => ListingStatus::Rejected,
                'visibility' => ListingVisibility::Hidden,
                'rejection_reason' => $reason,
            ]);

            ListingStatusHistory::create([
                'listing_id' => $listing->id,
                'from_status' => $fromStatus,
                'to_status' => ListingStatus::Rejected->value,
                'actor_id' => $reviewer->id,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            event(new ListingDecisionMade($listing, 'rejected', $reason));

            return $listing->fresh(['store.merchant', 'variant']);
        });
    }
}
