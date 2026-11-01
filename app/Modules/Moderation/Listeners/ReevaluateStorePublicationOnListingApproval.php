<?php

namespace App\Modules\Moderation\Listeners;

use App\Modules\Moderation\Events\ListingDecisionMade;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Services\EvaluateStorePublicationEligibility;

class ReevaluateStorePublicationOnListingApproval
{
    public function __construct(
        protected EvaluateStorePublicationEligibility $evaluator
    ) {}

    public function handle(ListingDecisionMade $event): void
    {
        if ($event->decision !== 'approved') {
            return;
        }

        $store = $event->listing->store;
        if (! $store) {
            return;
        }

        $store->load(['merchant', 'market', 'location']);

        $evaluation = $this->evaluator->evaluate($store);

        $merchant = $store->merchant;
        if ($merchant && $merchant->onboarding) {
            $merchant->onboarding->update([
                'first_listing_approved' => true,
            ]);
        }

        if ($evaluation['eligible']) {
            $store->update([
                'status' => StoreStatus::Active,
                'visibility' => StoreVisibility::Public,
            ]);

            if ($merchant && $merchant->onboarding) {
                $merchant->onboarding->update([
                    'store_published' => true,
                ]);
            }
        }
    }
}
