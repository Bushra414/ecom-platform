<?php

namespace App\Modules\Stores\Services;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Store;

class EvaluateStorePublicationEligibility
{
    /**
     * @return array{eligible: bool, blockers: array<string>, can_be_public: bool}
     */
    public function evaluate(Store $store): array
    {
        $blockers = [];

        // Rule 1: Merchant account must be active
        $merchant = $store->merchant;
        if (! $merchant || $merchant->status !== MerchantStatus::Active) {
            $blockers[] = 'MERCHANT_NOT_ACTIVE';
        }

        // Rule 2: Minimum store profile is complete
        $hasName = ! empty(trim($store->name_ar ?? ''));
        $hasLocation = $store->location && ! empty(trim($store->location->address_text ?? ''));

        if (! $hasName || ! $hasLocation) {
            $blockers[] = 'STORE_PROFILE_INCOMPLETE';
        }

        // Rule 3: The market is active
        $market = $store->market;
        if (! $market || $market->status !== 'active') {
            $blockers[] = 'MARKET_NOT_ACTIVE';
        }

        // Rule 4: At least one listing is approved and published
        $hasApprovedListing = $store->listings()
            ->where('status', ListingStatus::Active->value)
            ->where('visibility', ListingVisibility::Public->value)
            ->exists();

        if (! $hasApprovedListing) {
            $blockers[] = 'NO_APPROVED_LISTING';
        }

        // Rule 5: Store and merchant are not suspended
        if ($store->status === StoreStatus::Suspended) {
            $blockers[] = 'STORE_SUSPENDED';
        }

        // Rule 6: Merchant owner phone number must be verified via OTP (when OTP is enabled)
        if (config('services.otp.enabled')) {
            $owner = $merchant?->user ?? $merchant?->users()->wherePivot('role', 'owner')->first();
            if (! $owner || empty($owner->phone_verified_at)) {
                $blockers[] = 'MERCHANT_PHONE_NOT_VERIFIED';
            }
        }

        $eligible = empty($blockers);

        return [
            'eligible' => $eligible,
            'blockers' => $blockers,
            'can_be_public' => $eligible,
        ];
    }
}
