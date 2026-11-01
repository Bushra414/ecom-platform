<?php

namespace App\Modules\Merchants\Actions;

use App\Modules\Merchants\Data\UpdateMerchantData;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Support\Facades\DB;

class UpdateMerchant
{
    public function execute(Merchant $merchant, UpdateMerchantData $data): Merchant
    {
        return DB::transaction(function () use ($merchant, $data): Merchant {
            $updates = [];

            if ($data->displayName !== null) {
                $updates['display_name'] = $data->displayName;
            }
            if ($data->legalName !== null) {
                $updates['legal_name'] = $data->legalName;
            }
            if ($data->businessType !== null) {
                $updates['business_type'] = $data->businessType;
            }
            if ($data->description !== null) {
                $updates['description'] = $data->description;
            }
            if ($data->logoKey !== null) {
                $updates['logo_key'] = $data->logoKey;
            }

            if (! empty($updates)) {
                $merchant->update($updates);
            }

            if ($data->categoryIds !== null) {
                $syncData = [];
                foreach ($data->categoryIds as $catId) {
                    $syncData[$catId] = [
                        'is_primary' => ($data->primaryCategoryId !== null && (int) $catId === $data->primaryCategoryId),
                    ];
                }
                $merchant->categories()->sync($syncData);
            }

            return $merchant->fresh(['members', 'categories', 'onboarding']);
        });
    }
}
