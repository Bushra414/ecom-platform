<?php

namespace App\Modules\Stores\Actions;

use App\Modules\Stores\Data\UpdateStoreData;
use App\Modules\Stores\Models\Store;
use Illuminate\Support\Facades\DB;

class UpdateStore
{
    public function execute(Store $store, UpdateStoreData $data): Store
    {
        return DB::transaction(function () use ($store, $data): Store {
            $updates = [];

            if ($data->nameAr !== null) {
                $updates['name_ar'] = $data->nameAr;
            }
            if ($data->nameEn !== null) {
                $updates['name_en'] = $data->nameEn;
            }
            if ($data->description !== null) {
                $updates['description'] = $data->description;
            }
            if ($data->contactPhone !== null) {
                $updates['contact_phone'] = $data->contactPhone;
            }
            if ($data->whatsappPhone !== null) {
                $updates['whatsapp_phone'] = $data->whatsappPhone;
            }

            if (! empty($updates)) {
                $store->update($updates);
            }

            if ($data->categoryIds !== null) {
                $syncData = [];
                foreach ($data->categoryIds as $catId) {
                    $syncData[$catId] = [
                        'is_primary' => ($data->primaryCategoryId !== null && (int) $catId === $data->primaryCategoryId),
                    ];
                }
                $store->categories()->sync($syncData);
            }

            return $store->fresh(['location', 'categories', 'market', 'hours']);
        });
    }
}
