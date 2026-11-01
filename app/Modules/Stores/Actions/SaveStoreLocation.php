<?php

namespace App\Modules\Stores\Actions;

use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreLocation;

class SaveStoreLocation
{
    public function execute(
        Store $store,
        string $addressText,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $placeId = null
    ): StoreLocation {
        return StoreLocation::updateOrCreate(
            ['store_id' => $store->id],
            [
                'address_text' => trim($addressText),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'place_id' => $placeId,
            ]
        );
    }
}
