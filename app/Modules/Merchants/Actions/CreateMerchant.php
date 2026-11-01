<?php

namespace App\Modules\Merchants\Actions;

use App\Models\User;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantMember;
use App\Modules\Merchants\Models\OnboardingProgress;
use Illuminate\Support\Facades\DB;

class CreateMerchant
{
    public function execute(User $owner, CreateMerchantData $data): Merchant
    {
        return DB::transaction(function () use ($owner, $data): Merchant {
            // Create merchant
            $merchant = Merchant::create([
                'display_name' => $data->displayName,
                'legal_name' => $data->legalName,
                'business_type' => $data->businessType,
                'description' => $data->description,
                'logo_key' => $data->logoKey,
                'verification_status' => VerificationStatus::NotSubmitted,
                'status' => MerchantStatus::Active,
            ]);

            // Assign owner membership
            MerchantMember::create([
                'merchant_id' => $merchant->id,
                'user_id' => $owner->id,
                'role' => 'owner',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            // Ensure owner has merchant role
            if (! $owner->hasRole('merchant')) {
                $owner->assignRole('merchant');
            }

            // Sync categories if supplied
            if (! empty($data->categoryIds)) {
                $syncData = [];
                foreach ($data->categoryIds as $catId) {
                    $syncData[$catId] = [
                        'is_primary' => ($data->primaryCategoryId !== null && (int) $catId === $data->primaryCategoryId),
                    ];
                }
                $merchant->categories()->sync($syncData);
            }

            // Initialize onboarding progress
            OnboardingProgress::create([
                'merchant_id' => $merchant->id,
                'business_created' => true,
                'store_created' => false,
                'first_listing_submitted' => false,
                'first_listing_approved' => false,
                'store_published' => false,
                'verification_submitted' => false,
                'verification_approved' => false,
                'metadata' => [
                    'step' => 'store_creation',
                ],
            ]);

            return $merchant->load(['members', 'categories', 'onboarding']);
        });
    }
}
