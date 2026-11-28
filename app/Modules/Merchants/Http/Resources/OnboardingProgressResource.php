<?php

namespace App\Modules\Merchants\Http\Resources;

use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Merchant
 */
class OnboardingProgressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $onboarding = $this->onboarding;
        $stores = $this->stores;
        $primaryStore = $stores->first();

        // 1. Merchant Registration Milestone
        $businessCreated = $onboarding?->business_created ?? true;
        $storeCreated = $stores->isNotEmpty();
        $phoneVerified = (bool) $request->user()?->phone_verified_at;

        $regDone = $businessCreated && $storeCreated;
        $regStatus = $regDone ? 'completed' : 'in_progress';

        // 2. Store Publication Milestone
        $storeProfileComplete = $primaryStore && ! empty($primaryStore->name_ar) && $primaryStore->location;
        $storePublished = $primaryStore && $primaryStore->visibility === StoreVisibility::Public;

        $pubBlockers = [];
        if (! $storeProfileComplete) {
            $pubBlockers[] = 'STORE_PROFILE_INCOMPLETE';
        }
        if ($primaryStore && $primaryStore->market && $primaryStore->market->status !== 'active') {
            $pubBlockers[] = 'MARKET_INACTIVE';
        }
        if (config('services.otp.enabled') && empty($request->user()?->phone_verified_at)) {
            $pubBlockers[] = 'MERCHANT_PHONE_NOT_VERIFIED';
        }

        $pubStatus = $storePublished ? 'completed' : ($storeProfileComplete ? 'ready_for_review' : 'in_progress');

        // 3. Online Selling Milestone
        $verSubmitted = $this->verification_status !== VerificationStatus::NotSubmitted;
        $verApproved = $this->verification_status === VerificationStatus::Approved;
        $paymentActivated = false; // Gated until Stage 7
        $sellingEligible = $verApproved && $paymentActivated;

        $sellBlockers = [];
        if ($this->verification_status === VerificationStatus::NeedsChanges) {
            $sellBlockers[] = 'VERIFICATION_NEEDS_CHANGES';
        } elseif ($this->verification_status === VerificationStatus::Rejected) {
            $sellBlockers[] = 'VERIFICATION_REJECTED';
        } elseif (! $verApproved) {
            $sellBlockers[] = 'VERIFICATION_NOT_APPROVED';
        }
        if (! $paymentActivated) {
            $sellBlockers[] = 'PAYMENT_NOT_ACTIVATED';
        }

        $sellStatus = match ($this->verification_status) {
            VerificationStatus::Approved => $sellingEligible ? 'completed' : 'pending_activation',
            VerificationStatus::NeedsChanges => 'needs_changes',
            VerificationStatus::Rejected => 'rejected',
            VerificationStatus::Pending => 'pending_verification',
            default => 'not_started',
        };

        // Determine recommended next action
        $nextAction = match (true) {
            ! $storeCreated => [
                'key' => 'create_store',
                'label' => __('merchant.onboarding.hub.action_create_store'),
                'route' => 'merchant.onboarding.store',
            ],
            ! $storeProfileComplete => [
                'key' => 'complete_store_profile',
                'label' => __('merchant.onboarding.hub.action_complete_store_profile'),
                'route' => 'merchant.onboarding.store',
            ],
            ! $verSubmitted => [
                'key' => 'submit_verification',
                'label' => __('merchant.onboarding.hub.action_submit_verification'),
                'route' => 'merchant.onboarding.verification',
            ],
            $this->verification_status === VerificationStatus::NeedsChanges => [
                'key' => 'resubmit_verification',
                'label' => __('merchant.onboarding.hub.action_resubmit_verification'),
                'route' => 'merchant.onboarding.verification',
            ],
            $this->verification_status === VerificationStatus::Rejected => [
                'key' => 'contact_support',
                'label' => __('merchant.onboarding.hub.action_contact_support'),
                'route' => 'merchant.onboarding.verification',
            ],
            ! $verApproved => [
                'key' => 'await_verification_approval',
                'label' => __('merchant.onboarding.hub.action_await_verification'),
                'route' => 'merchant.onboarding.verification',
            ],
            default => [
                'key' => 'view_dashboard',
                'label' => __('merchant.onboarding.hub.action_view_dashboard'),
                'route' => 'merchant.dashboard',
            ],
        };

        return [
            'merchant_id' => $this->public_id,
            'display_name' => $this->display_name,
            'verification_status' => $this->verification_status?->value,
            'milestones' => [
                'registration' => [
                    'label' => __('merchant.onboarding.hub.m1_label'),
                    'status' => $regStatus,
                    'steps' => [
                        ['key' => 'phone_verified', 'label' => __('merchant.onboarding.hub.step_phone_verified'), 'done' => $phoneVerified, 'required' => false],
                        ['key' => 'business_created', 'label' => __('merchant.onboarding.hub.step_business_created'), 'done' => $businessCreated, 'required' => true],
                        ['key' => 'store_created', 'label' => __('merchant.onboarding.hub.step_store_created'), 'done' => $storeCreated, 'required' => true],
                    ],
                ],
                'store_publication' => [
                    'label' => __('merchant.onboarding.hub.m2_label'),
                    'status' => $pubStatus,
                    'blockers' => $pubBlockers,
                    'steps' => [
                        ['key' => 'store_profile_complete', 'label' => __('merchant.onboarding.hub.step_store_profile_complete'), 'done' => $storeProfileComplete, 'required' => true],
                        ['key' => 'store_published', 'label' => __('merchant.onboarding.hub.step_store_published'), 'done' => (bool) $storePublished, 'required' => true],
                    ],
                ],
                'online_selling' => [
                    'label' => __('merchant.onboarding.hub.m3_label'),
                    'status' => $sellStatus,
                    'blockers' => $sellBlockers,
                    'steps' => [
                        ['key' => 'verification_submitted', 'label' => __('merchant.onboarding.hub.step_verification_submitted'), 'done' => $verSubmitted, 'required' => true],
                        ['key' => 'verification_approved', 'label' => __('merchant.onboarding.hub.step_verification_approved'), 'done' => $verApproved, 'required' => true],
                        ['key' => 'payment_activated', 'label' => __('merchant.onboarding.hub.step_payment_activated'), 'done' => $paymentActivated, 'required' => true],
                        ['key' => 'selling_eligible', 'label' => __('merchant.onboarding.hub.step_selling_eligible'), 'done' => $sellingEligible, 'required' => true],
                    ],
                ],
            ],
            'next_action' => $nextAction,
        ];
    }
}
