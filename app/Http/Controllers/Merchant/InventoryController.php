<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    protected function getMerchant(Request $request): ?Merchant
    {
        return $request->user()?->merchantMemberships()->first()?->merchant;
    }

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);

        $listings = Listing::query()
            ->when($merchant, fn ($q) => $q->where('merchant_id', $merchant->id))
            ->where('status', '!=', ListingStatus::Rejected)
            ->with(['variant.product', 'store'])
            ->latest()
            ->paginate(15);

        return view('merchant.inventory.index', compact('listings', 'merchant'));
    }

    public function history(Request $request, Listing $listing): View
    {
        $merchant = $this->getMerchant($request);

        $movements = InventoryMovement::query()
            ->where('listing_id', $listing->id)
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('merchant.inventory.history', compact('listing', 'movements', 'merchant'));
    }
}
