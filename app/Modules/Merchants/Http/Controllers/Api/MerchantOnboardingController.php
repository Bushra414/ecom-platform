<?php

namespace App\Modules\Merchants\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Http\Resources\OnboardingProgressResource;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Services\EvaluateMerchantSellingEligibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantOnboardingController extends Controller
{
    /**
     * Get the complete onboarding progress and status for a merchant.
     */
    public function progress(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $merchant->load(['onboarding', 'stores.location', 'stores.listings', 'stores.market']);

        return response()->json([
            'data' => new OnboardingProgressResource($merchant),
            'message' => 'Onboarding progress retrieved successfully.',
        ]);
    }

    /**
     * Evaluate online selling eligibility for the merchant.
     */
    public function sellingEligibility(
        Merchant $merchant,
        Request $request,
        EvaluateMerchantSellingEligibility $evaluator
    ): JsonResponse {
        $this->authorize('view', $merchant);

        $result = $evaluator->evaluate($merchant);

        return response()->json([
            'data' => $result,
            'message' => 'Selling eligibility evaluated successfully.',
        ]);
    }
}
