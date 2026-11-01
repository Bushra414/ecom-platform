<?php

namespace App\Modules\Merchants\Services;

use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;

class EvaluateMerchantSellingEligibility
{
    /**
     * @return array{eligible: bool, blockers: array<string>, verification_status: string, can_accept_payments: bool}
     */
    public function evaluate(Merchant $merchant): array
    {
        $blockers = [];

        if ($merchant->status !== MerchantStatus::Active) {
            $blockers[] = 'MERCHANT_NOT_ACTIVE';
        }

        if ($merchant->verification_status !== VerificationStatus::Approved) {
            $blockers[] = 'MERCHANT_VERIFICATION_REQUIRED';
        }

        // Payment activation gate
        // As agreed in design decisions, payment activation is gated until stage 7 is wired up
        $blockers[] = 'PAYMENT_GATEWAY_NOT_ACTIVATED';

        $eligible = empty($blockers);

        return [
            'eligible' => $eligible,
            'blockers' => $blockers,
            'verification_status' => $merchant->verification_status->value,
            'can_accept_payments' => $eligible,
        ];
    }
}
