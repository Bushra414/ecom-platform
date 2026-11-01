<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantVerificationReview;
use Illuminate\Support\Facades\DB;

class RejectMerchantVerification
{
    public function execute(
        Merchant $merchant,
        User $reviewer,
        string $reason,
        bool $needsChangesOnly = false
    ): Merchant {
        return DB::transaction(function () use ($merchant, $reviewer, $reason, $needsChangesOnly): Merchant {
            $status = $needsChangesOnly
                ? VerificationStatus::NeedsChanges
                : VerificationStatus::Rejected;

            $decision = $needsChangesOnly ? 'needs_changes' : 'rejected';

            $merchant->update([
                'verification_status' => $status,
            ]);

            MerchantVerificationReview::create([
                'merchant_id' => $merchant->id,
                'reviewer_id' => $reviewer->id,
                'decision' => $decision,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $merchant->documents()->where('status', 'pending')->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer->id,
            ]);

            if ($merchant->onboarding) {
                $merchant->onboarding->update([
                    'verification_approved' => false,
                ]);
            }

            return $merchant->fresh(['documents', 'verificationReviews', 'onboarding']);
        });
    }
}
