<?php

use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Models\Negotiation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id): bool {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('negotiations.{publicId}', function ($user, string $publicId): bool {
    $negotiation = Negotiation::query()->where('public_id', $publicId)->first();
    if (! $negotiation) {
        return false;
    }

    if ((int) $user->id === (int) $negotiation->customer_id) {
        return true;
    }

    return $user->merchantMemberships()
        ->where('merchant_id', $negotiation->merchant_id)
        ->where('status', 'active')
        ->exists();
});

Broadcast::channel('merchant.{merchantPublicId}.negotiations', function ($user, string $merchantPublicId): bool {
    $merchant = Merchant::query()->where('public_id', $merchantPublicId)->first();
    if (! $merchant) {
        return false;
    }

    return $user->merchantMemberships()
        ->where('merchant_id', $merchant->id)
        ->where('status', 'active')
        ->exists();
});
