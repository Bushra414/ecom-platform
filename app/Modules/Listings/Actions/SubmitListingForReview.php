<?php

namespace App\Modules\Listings\Actions;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitListingForReview
{
    public function execute(Listing $listing, User $actor): Listing
    {
        if (! in_array($listing->status, [ListingStatus::Draft, ListingStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => ["Only draft or rejected listings can be submitted for review. Current status: {$listing->status->value}"],
            ]);
        }

        return DB::transaction(function () use ($listing, $actor): Listing {
            $fromStatus = $listing->status->value;

            $listing->update([
                'status' => ListingStatus::PendingReview,
                'rejection_reason' => null,
            ]);

            ListingStatusHistory::create([
                'listing_id' => $listing->id,
                'from_status' => $fromStatus,
                'to_status' => ListingStatus::PendingReview->value,
                'actor_id' => $actor->id,
                'reason' => 'Submitted for review by merchant',
                'created_at' => now(),
            ]);

            $merchant = $listing->merchant;
            if ($merchant && $merchant->onboarding) {
                $merchant->onboarding->update([
                    'first_listing_submitted' => true,
                ]);
            }

            return $listing->fresh(['variant.product.brand', 'store', 'warranty']);
        });
    }
}
