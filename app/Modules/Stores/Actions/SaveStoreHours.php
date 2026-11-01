<?php

namespace App\Modules\Stores\Actions;

use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreHours;
use Illuminate\Support\Facades\DB;

class SaveStoreHours
{
    /**
     * @param  array<array{weekday: int, opens_at: ?string, closes_at: ?string, is_closed: bool}>  $hoursData
     */
    public function execute(Store $store, array $hoursData): void
    {
        DB::transaction(function () use ($store, $hoursData): void {
            foreach ($hoursData as $item) {
                StoreHours::updateOrCreate(
                    [
                        'store_id' => $store->id,
                        'weekday' => $item['weekday'],
                    ],
                    [
                        'opens_at' => $item['is_closed'] ? null : ($item['opens_at'] ?? null),
                        'closes_at' => $item['is_closed'] ? null : ($item['closes_at'] ?? null),
                        'is_closed' => (bool) ($item['is_closed'] ?? false),
                    ]
                );
            }
        });
    }
}
