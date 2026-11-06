<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantVerificationReview;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\StoreVerificationReview;
use Illuminate\Support\Facades\DB;

class ApproveMerchantVerification
{
    public function execute(Merchant $merchant, User $reviewer, ?string $reason = null): Merchant
    {
        return DB::transaction(function () use ($merchant, $reviewer, $reason): Merchant {
            $merchant->update([
                'verification_status' => VerificationStatus::Approved,
            ]);

            MerchantVerificationReview::create([
                'merchant_id' => $merchant->id,
                'reviewer_id' => $reviewer->id,
                'decision' => 'approved',
                'reason' => $reason ?? 'Merchant verification approved by administrator',
                'created_at' => now(),
            ]);

            // Mark document status as approved
            $merchant->documents()->where('status', 'pending')->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
            ]);

            // Approve and activate pending stores for this merchant
            foreach ($merchant->stores()->whereIn('verification_status', [StoreVerificationStatus::Draft, StoreVerificationStatus::PendingVerification, StoreVerificationStatus::UnderReview])->get() as $store) {
                $store->update([
                    'verification_status' => StoreVerificationStatus::Verified,
                    'status' => StoreStatus::Active,
                    'visibility' => StoreVisibility::Public,
                ]);

                StoreVerificationReview::create([
                    'store_id' => $store->id,
                    'reviewer_id' => $reviewer->id,
                    'decision' => 'verified',
                    'notes' => $reason ?? 'Store verified with merchant commercial register.',
                    'created_at' => now(),
                ]);
            }

            if ($merchant->onboarding) {
                $merchant->onboarding->update([
                    'verification_approved' => true,
                ]);
            }

            return $merchant->fresh(['documents', 'verificationReviews', 'onboarding', 'stores']);
        });
    }
}
