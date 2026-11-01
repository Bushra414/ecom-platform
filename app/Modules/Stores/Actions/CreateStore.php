<?php

namespace App\Modules\Stores\Actions;

use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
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
                'name_ar' => $data->nameAr,
                'name_en' => $data->nameEn,
                'description' => $data->description,
                'contact_phone' => $data->contactPhone,
                'whatsapp_phone' => $data->whatsappPhone,
                'status' => StoreStatus::Draft,
                'visibility' => StoreVisibility::Hidden,
            ]);

            // Save address and coordinates if provided
            if ($data->addressText !== null) {
                StoreLocation::create([
                    'store_id' => $store->id,
                    'address_text' => $data->addressText,
                    'latitude' => $data->latitude,
                    'longitude' => $data->longitude,
                ]);
            }

            // Sync categories if provided
            if (! empty($data->categoryIds)) {
                $syncData = [];
                foreach ($data->categoryIds as $catId) {
                    $syncData[$catId] = [
                        'is_primary' => ($data->primaryCategoryId !== null && (int) $catId === $data->primaryCategoryId),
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

            return $store->load(['location', 'categories', 'market']);
        });
    }
}
