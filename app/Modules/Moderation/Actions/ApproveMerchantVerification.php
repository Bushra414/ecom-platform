<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantVerificationReview;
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

            if ($merchant->onboarding) {
                $merchant->onboarding->update([
                    'verification_approved' => true,
                ]);
            }

            return $merchant->fresh(['documents', 'verificationReviews', 'onboarding']);
        });
    }
}
