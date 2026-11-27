<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    use HasActiveStore;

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

        abort_if(! $merchant || $listing->merchant_id !== $merchant->id, 403, 'Unauthorized inventory access.');

        $movements = InventoryMovement::query()
            ->where('listing_id', $listing->id)
            ->with('user')
            ->latest()
            ->paginate(20);

        return view('merchant.inventory.history', compact('listing', 'movements', 'merchant'));
    }
}
