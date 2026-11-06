<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingStatusHistory;
use App\Modules\Moderation\Events\ListingDecisionMade;
use Illuminate\Support\Facades\DB;

class ApproveListing
{
    public function execute(Listing $listing, User $reviewer, ?string $reason = null): Listing
    {
        return DB::transaction(function () use ($listing, $reviewer, $reason): Listing {
            $fromStatus = $listing->status->value;

            $listing->update([
                'status' => ListingStatus::Active,
                'visibility' => ListingVisibility::Public,
                'rejection_reason' => null,
            ]);

            // Promote provisional catalog product to active when listing is approved
            $product = $listing->variant?->product;
            if ($product && $product->isProvisional()) {
                $product->update([
                    'catalog_status' => CatalogStatus::Active,
                ]);
            }

            ListingStatusHistory::create([
                'listing_id' => $listing->id,
                'from_status' => $fromStatus,
                'to_status' => ListingStatus::Active->value,
                'actor_id' => $reviewer->id,
                'reason' => $reason ?? 'Listing approved by administrator',
                'created_at' => now(),
            ]);

            // Dispatch event for auto-evaluating store publication
            event(new ListingDecisionMade($listing, 'approved', $reason));

            return $listing->fresh(['store.merchant', 'variant.product']);
        });
    }
}
