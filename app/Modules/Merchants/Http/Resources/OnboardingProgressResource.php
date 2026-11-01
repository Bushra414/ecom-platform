<?php

namespace App\Modules\Merchants\Http\Resources;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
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
        $hasSubmittedListing = $primaryStore && $primaryStore->listings()->exists();
        $hasApprovedListing = $primaryStore && $primaryStore->listings()
            ->where('status', ListingStatus::Active->value)
            ->where('visibility', ListingVisibility::Public->value)
            ->exists();
        $storePublished = $primaryStore && $primaryStore->visibility === StoreVisibility::Public;

        $pubBlockers = [];
        if (! $storeProfileComplete) {
            $pubBlockers[] = 'STORE_PROFILE_INCOMPLETE';
        }
        if (! $hasSubmittedListing) {
            $pubBlockers[] = 'FIRST_LISTING_NOT_SUBMITTED';
        } elseif (! $hasApprovedListing) {
            $pubBlockers[] = 'LISTING_MODERATION_PENDING';
        }
        if ($primaryStore && $primaryStore->market && $primaryStore->market->status !== 'active') {
            $pubBlockers[] = 'MARKET_INACTIVE';
        }

        $pubStatus = $storePublished ? 'completed' : ($hasSubmittedListing ? 'pending_moderation' : 'in_progress');

        // 3. Online Selling Milestone
        $verSubmitted = $this->verification_status !== VerificationStatus::NotSubmitted;
        $verApproved = $this->verification_status === VerificationStatus::Approved;
        $paymentActivated = false; // Gated until Stage 7
        $sellingEligible = $verApproved && $paymentActivated;

        $sellBlockers = [];
        if (! $verApproved) {
            $sellBlockers[] = 'VERIFICATION_NOT_APPROVED';
        }
        if (! $paymentActivated) {
            $sellBlockers[] = 'PAYMENT_NOT_ACTIVATED';
        }

        $sellStatus = $sellingEligible ? 'completed' : ($verSubmitted ? 'pending_verification' : 'not_started');

        // Determine recommended next action
        $nextAction = match (true) {
            ! $storeCreated => [
                'key' => 'create_store',
                'label' => 'إنشاء متجرك الأول (Add Store)',
                'route' => 'merchant.onboarding.store',
            ],
            ! $storeProfileComplete => [
                'key' => 'complete_store_profile',
                'label' => 'إكمال بيانات المتجر والموقع (Complete Store Profile)',
                'route' => 'merchant.onboarding.store',
            ],
            ! $hasSubmittedListing => [
                'key' => 'add_first_product',
                'label' => 'إضافة أول منتج للمتجر (Add First Product)',
                'route' => 'merchant.onboarding.listing',
            ],
            ! $hasApprovedListing => [
                'key' => 'await_listing_approval',
                'label' => 'بانتظار مراجعة المنتج من الإدارة (Awaiting Moderation)',
                'route' => 'merchant.onboarding',
            ],
            ! $verSubmitted => [
                'key' => 'submit_verification',
                'label' => 'رفع مستندات توثيق النشاط التجاري (Submit Verification)',
                'route' => 'merchant.onboarding.verification',
            ],
            ! $verApproved => [
                'key' => 'await_verification_approval',
                'label' => 'مستنداتك قيد المراجعة والتدقيق (Verification Under Review)',
                'route' => 'merchant.onboarding.verification',
            ],
            default => [
                'key' => 'view_dashboard',
                'label' => 'لوحة تحكم المتجر (Merchant Hub)',
                'route' => 'merchant.dashboard',
            ],
        };

        return [
            'merchant_id' => $this->public_id,
            'display_name' => $this->display_name,
            'verification_status' => $this->verification_status?->value,
            'milestones' => [
                'registration' => [
                    'label' => 'تسجيل التاجر (Merchant Registration)',
                    'status' => $regStatus,
                    'steps' => [
                        ['key' => 'phone_verified', 'label' => 'التحقق من الهاتف', 'done' => $phoneVerified, 'required' => false],
                        ['key' => 'business_created', 'label' => 'إنشاء النشاط التجاري', 'done' => $businessCreated, 'required' => true],
                        ['key' => 'store_created', 'label' => 'إنشاء متجر في السوق', 'done' => $storeCreated, 'required' => true],
                    ],
                ],
                'store_publication' => [
                    'label' => 'نشر المتجر (Store Publication)',
                    'status' => $pubStatus,
                    'blockers' => $pubBlockers,
                    'steps' => [
                        ['key' => 'store_profile_complete', 'label' => 'اكتمال بيانات وموقع المتجر', 'done' => $storeProfileComplete, 'required' => true],
                        ['key' => 'first_listing_submitted', 'label' => 'تقديم أول منتج للمراجعة', 'done' => (bool) $hasSubmittedListing, 'required' => true],
                        ['key' => 'first_listing_approved', 'label' => 'الموافقة على أول منتج', 'done' => (bool) $hasApprovedListing, 'required' => true],
                        ['key' => 'store_published', 'label' => 'نشر المتجر للعملاء', 'done' => (bool) $storePublished, 'required' => true],
                    ],
                ],
                'online_selling' => [
                    'label' => 'تفعيل البيع والمدفوعات الإلكترونية (Online Selling Activation)',
                    'status' => $sellStatus,
                    'blockers' => $sellBlockers,
                    'steps' => [
                        ['key' => 'verification_submitted', 'label' => 'تقديم أوراق التوثيق', 'done' => $verSubmitted, 'required' => true],
                        ['key' => 'verification_approved', 'label' => 'اعتماد توثيق التاجر', 'done' => $verApproved, 'required' => true],
                        ['key' => 'payment_activated', 'label' => 'ربط بوابة الدفع الإلكتروني', 'done' => $paymentActivated, 'required' => true],
                        ['key' => 'selling_eligible', 'label' => 'جاهزية قبول الطلبات أونلاين', 'done' => $sellingEligible, 'required' => true],
                    ],
                ],
            ],
            'next_action' => $nextAction,
        ];
    }
}
