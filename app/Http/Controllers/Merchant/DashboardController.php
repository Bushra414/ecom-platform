<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the merchant / store-owner operational dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $merchant = Merchant::query()
            ->whereHas('members', function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->where('status', 'active');
            })
            ->with([
                'stores.market',
            ])
            ->first();

        $isVerified = $merchant && ($merchant->verification_status?->isApproved() ?? false);

        $listings = collect();
        $stores = collect();
        $liveListingsCount = 0;
        $pendingListingsCount = 0;
        $totalStock = 0;
        $activeStoresCount = 0;
        $primaryStore = null;
        $primaryMarket = null;

        if ($merchant) {
            $stores = $merchant->stores;
            $activeStoresCount = $stores->where('status', StoreStatus::Active)->count();
            $primaryStore = $stores->first();
            $primaryMarket = $primaryStore?->market;

            $listings = Listing::query()
                ->where('merchant_id', $merchant->id)
                ->with(['variant.product', 'store'])
                ->latest()
                ->get();

            $liveListingsCount = $listings->filter(fn (Listing $l) => $l->status?->isApproved())->count();
            $pendingListingsCount = $listings->where('status', ListingStatus::PendingReview)->count();
            $totalStock = (int) $listings->sum('stock_quantity');
        }

        return view('merchant.dashboard', compact(
            'user',
            'merchant',
            'isVerified',
            'listings',
            'stores',
            'liveListingsCount',
            'pendingListingsCount',
            'totalStock',
            'activeStoresCount',
            'primaryStore',
            'primaryMarket'
        ));
    }
}
