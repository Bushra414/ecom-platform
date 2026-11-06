<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use HasActiveStore;

    /**
     * Display the merchant / store-owner operational dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $isVerified = $merchant && ($merchant->verification_status?->isApproved() ?? false);

        $listings = collect();
        $stores = collect();
        $liveListingsCount = 0;
        $pendingListingsCount = 0;
        $totalStock = 0;
        $activeStoresCount = 0;
        $primaryStore = $activeStore;
        $primaryMarket = $activeStore?->market;
        $pendingOrdersCount = 0;
        $totalGrossRevenue = 0.0;
        $outstandingCodDebt = 0.0;

        if ($merchant) {
            $stores = $merchant->stores;
            $activeStoresCount = $stores->where('status', StoreStatus::Active)->count();
            if (! $primaryStore) {
                $primaryStore = $stores->first();
                $primaryMarket = $primaryStore?->market;
            }

            $listingsQuery = Listing::query()
                ->where('merchant_id', $merchant->id)
                ->where('status', '!=', ListingStatus::Rejected);
            if ($activeStore) {
                $listingsQuery->where('store_id', $activeStore->id);
            }
            $listings = $listingsQuery->with(['variant.product', 'store'])->latest()->get();

            $liveListingsCount = $listings->filter(fn (Listing $l) => $l->status?->isApproved())->count();
            $pendingListingsCount = $listings->where('status', ListingStatus::PendingReview)->count();
            $totalStock = (int) $listings->sum('stock_quantity');

            // Order metrics
            $suborderQuery = Suborder::query()->where('merchant_id', $merchant->id);
            if ($activeStore) {
                $suborderQuery->where('store_id', $activeStore->id);
            }
            $pendingOrdersCount = (clone $suborderQuery)->whereIn('status', ['pending', 'in_preparation', 'confirmed'])->count();

            // Financial metrics from ledger
            $latestLedger = MerchantFinancialLedger::where('merchant_id', $merchant->id)->latest('id')->first();
            $outstandingCodDebt = $latestLedger ? (float) $latestLedger->running_balance_cod_debt : 0.0;
            $totalGrossRevenue = (float) MerchantFinancialLedger::where('merchant_id', $merchant->id)->sum('gross_amount');
        }

        return view('merchant.dashboard', compact(
            'user',
            'merchant',
            'activeStore',
            'isVerified',
            'listings',
            'stores',
            'liveListingsCount',
            'pendingListingsCount',
            'totalStock',
            'activeStoresCount',
            'primaryStore',
            'primaryMarket',
            'pendingOrdersCount',
            'totalGrossRevenue',
            'outstandingCodDebt'
        ));
    }
}
