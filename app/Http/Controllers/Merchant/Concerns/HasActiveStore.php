<?php

namespace App\Http\Controllers\Merchant\Concerns;

use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\Request;

trait HasActiveStore
{
    protected function getMerchant(Request $request): ?Merchant
    {
        return $request->user()?->merchantMemberships()->with('merchant.stores')->first()?->merchant;
    }

    protected function getActiveStore(Request $request, ?Merchant $merchant = null): ?Store
    {
        $merchant = $merchant ?? $this->getMerchant($request);
        if (! $merchant) {
            return null;
        }

        $sessionStoreId = session('active_store_id');
        if ($sessionStoreId) {
            $store = $merchant->stores()->where('id', $sessionStoreId)->first();
            if ($store) {
                return $store;
            }
        }

        $defaultStore = $merchant->stores()->first();
        if ($defaultStore) {
            session(['active_store_id' => $defaultStore->id]);
        }

        return $defaultStore;
    }
}
