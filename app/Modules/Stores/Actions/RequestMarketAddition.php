<?php

namespace App\Modules\Stores\Actions;

use App\Models\User;
use App\Modules\Stores\Models\MarketAdditionRequest;

class RequestMarketAddition
{
    public function execute(
        User $user,
        string $requestedMarketName,
        ?string $cityName = null,
        ?string $notes = null
    ): MarketAdditionRequest {
        return MarketAdditionRequest::create([
            'user_id' => $user->id,
            'requested_market_name' => trim($requestedMarketName),
            'city_name' => $cityName ? trim($cityName) : null,
            'notes' => $notes,
            'status' => 'pending',
        ]);
    }
}
