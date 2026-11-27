<?php

namespace App\Modules\Stores\Actions;

use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStore
{
    public function execute(Merchant $merchant, CreateStoreData $data): Store
    {
        $market = Market::find($data->marketId);

        if (! $market) {
            throw ValidationException::withMessages([
                'market_id' => ['The selected market does not exist.'],
            ]);
        }

        if ($market->status !== 'active') {
            throw ValidationException::withMessages([
                'market_id' => ['This market is currently inactive or coming soon. Stores can only be created in active commercial districts.'],
            ]);
        }

        return DB::transaction(function () use ($merchant, $data): Store {
            $store = Store::create([
                'merchant_id' => $merchant->id,
                'market_id' => $data->marketId,
                'store_type_id' => $data->storeTypeId,
                'governorate_id' => $data->governorateId,
                'city_id' => $data->cityId,
                'district' => $data->district,
                'name_ar' => $data->nameAr,
                'name_en' => $data->nameEn,
                'description' => $data->description,
                'contact_phone' => $data->contactPhone,
                'logo_key' => $data->logoKey,
                'storefront_photo_key' => $data->storefrontPhotoKey,
                'interior_photo_key' => $data->interiorPhotoKey,
                'license_document_key' => $data->licenseDocumentKey,
                'status' => StoreStatus::Draft,
                'verification_status' => StoreVerificationStatus::Draft,
                'visibility' => StoreVisibility::Hidden,
                'category_scope' => $data->categoryScope,
            ]);

            // Save address and coordinates if provided
            if ($data->addressText !== null) {
                StoreLocation::create([
                    'store_id' => $store->id,
                    'address_text' => $data->addressText,
                    'plus_code' => $data->plusCode,
                    'latitude' => $data->latitude,
                    'longitude' => $data->longitude,
                ]);
            }

            // Sync categories if provided, or default to store type preset
            $categoryIds = ! empty($data->categoryIds)
                ? $data->categoryIds
                : ($store->storeType ? $store->storeType->categories()->pluck('categories.id')->all() : []);

            if (! empty($categoryIds)) {
                $syncData = [];
                foreach ($categoryIds as $catId) {
                    $syncData[$catId] = [
                        'is_primary' => ($catId === $data->primaryCategoryId),
                    ];
                }
                $store->categories()->sync($syncData);
            }

            // Update onboarding progress
            if ($merchant->onboarding) {
                $merchant->onboarding->update([
                    'store_created' => true,
                ]);
            }

            return $store->load(['location', 'market', 'categories', 'storeType']);
        });
    }
}
