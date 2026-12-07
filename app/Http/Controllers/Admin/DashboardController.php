<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Catalog\Models\Product;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Display the admin operational and governance dashboard (ADM-01).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // 1. Unified Work Queue & Operational Alerts (100% real DB counts)
        $pendingVerifications = Merchant::where('verification_status', VerificationStatus::Pending)->count();
        $pendingListings = Listing::where('status', ListingStatus::PendingReview)->count();
        $pendingProposals = CatalogProposal::where('status', 'pending')->count();
        $pendingRefunds = RefundRequest::where('status', 'pending')->count();
        $totalWorkQueue = $pendingVerifications + $pendingListings + $pendingProposals + $pendingRefunds;

        // 2. Marketplace Statistics
        $totalCustomers = User::role('customer')->count();
        $totalMerchants = Merchant::count();
        $verifiedMerchants = Merchant::where('verification_status', VerificationStatus::Approved)->count();
        $unverifiedMerchants = max(0, $totalMerchants - $verifiedMerchants);
        $activeStores = Store::where('status', StoreStatus::Active)->count();
        $inactiveStores = Store::where('status', '!=', StoreStatus::Active)->count();
        $totalListings = Listing::where('status', ListingStatus::Active)->count();
        $suspendedListings = Listing::whereIn('status', [ListingStatus::Paused, ListingStatus::Rejected])->count();
        $lowStockListings = Listing::where('status', ListingStatus::Active)->where('stock_quantity', '<=', 5)->count();
        $canonicalProducts = Product::where('catalog_status', CatalogStatus::Active)->count();

        $totalOrders = Order::count();
        $ordersToday = Order::whereDate('created_at', today())->count();
        $pendingOrders = Order::where('status', 'pending')->count();
        $processingOrders = Order::whereIn('status', ['confirmed', 'processing'])->count();
        $completedOrders = Order::where('status', 'completed')->count();
        $cancelledOrders = Order::where('status', 'cancelled')->count();

        $gmv = (float) Order::where('status', '!=', 'cancelled')->sum('subtotal');
        $commissionRevenue = (float) MerchantFinancialLedger::whereIn('entry_type', [
            LedgerEntryType::OrderCredit,
            LedgerEntryType::CommissionObligation,
            LedgerEntryType::CommissionReversal,
        ])->sum('commission_amount');
        $avgOrderValue = $totalOrders > 0 ? ($gmv / $totalOrders) : 0.0;

        $pendingSettlements = Settlement::whereIn('status', ['draft', 'pending', 'pending_approval', 'processing'])->count();
        $unreconciledSettlements = Settlement::whereNotIn('status', ['reconciled', 'rejected'])->count();

        // 3. Delivery Statistics (Real DB counts)
        $registeredDrivers = Driver::count();
        $verifiedDrivers = Driver::where('verification_status', DriverVerificationStatus::Verified)->count();
        $availableDrivers = Schema::hasColumn('drivers', 'availability_status')
            ? Driver::where('verification_status', DriverVerificationStatus::Verified)->where('availability_status', 'available')->count()
            : 0;
        $unavailableDrivers = max(0, $registeredDrivers - $availableDrivers);
        $registeredVehicles = DriverVehicle::count();
        $pendingDriverVerifications = Driver::where('verification_status', DriverVerificationStatus::Pending)->count();
        $pendingVehicleVerifications = DriverVehicle::where('verification_status', VehicleVerificationStatus::Pending)->count();
        $deliveryOrders = Suborder::where('fulfillment_type', 'courier_delivery')->count();
        $completedDeliveries = Suborder::where('fulfillment_type', 'courier_delivery')
            ->whereIn('status', ['delivered', 'completed'])
            ->count();
        $outstandingDeliveryRecords = Schema::hasTable('delivery_transactions')
            ? (float) DB::table('delivery_transactions')
                ->where('reconciliation_status', '!=', 'reconciled')
                ->selectRaw('COALESCE(SUM(cash_collected - cash_handed_over), 0) as outstanding')
                ->value('outstanding')
            : 0.0;

        // 4. Commercial Districts & Recent Orders
        $markets = Market::where('status', 'active')->withCount('stores')->get();
        $recentOrders = Order::with('customer')->latest()->take(5)->get();

        return view('admin.dashboard', [
            'user' => $user,
            'gmv' => $gmv,
            'totalOrders' => $totalOrders,
            'ordersToday' => $ordersToday,
            'waitingReview' => $totalWorkQueue,
            'activeMerchants' => $verifiedMerchants,
            'activeStores' => $activeStores,
            'totalListings' => $totalListings,
            'commissionRevenue' => $commissionRevenue,
            'avgOrderValue' => $avgOrderValue,
            'pendingVerifications' => $pendingVerifications,
            'pendingListings' => $pendingListings,
            'pendingProposals' => $pendingProposals,
            'pendingRefunds' => $pendingRefunds,
            'totalWorkQueue' => $totalWorkQueue,
            'markets' => $markets,
            'recentOrders' => $recentOrders,
            'isLiveWithOrders' => $totalOrders > 0,
            'marketplaceStats' => [
                'total_customers' => $totalCustomers,
                'total_merchants' => $totalMerchants,
                'verified_merchants' => $verifiedMerchants,
                'unverified_merchants' => $unverifiedMerchants,
                'suspended_listings' => $suspendedListings,
                'canonical_products' => $canonicalProducts,
                'pending_orders' => $pendingOrders,
                'processing_orders' => $processingOrders,
                'completed_orders' => $completedOrders,
                'cancelled_orders' => $cancelledOrders,
                'pending_settlements' => $pendingSettlements,
            ],
            'deliveryStats' => [
                'registered_drivers' => $registeredDrivers,
                'verified_drivers' => $verifiedDrivers,
                'available_drivers' => $availableDrivers,
                'unavailable_drivers' => $unavailableDrivers,
                'registered_vehicles' => $registeredVehicles,
                'pending_driver_verifications' => $pendingDriverVerifications,
                'pending_vehicle_verifications' => $pendingVehicleVerifications,
                'delivery_orders' => $deliveryOrders,
                'completed_deliveries' => $completedDeliveries,
                'outstanding_driver_cash' => $outstandingDeliveryRecords,
            ],
            'operationalAlerts' => [
                'low_stock_listings' => $lowStockListings,
                'inactive_stores' => $inactiveStores,
                'unreconciled_settlements' => $unreconciledSettlements,
                'pending_driver_vehicle_kyc' => $pendingDriverVerifications + $pendingVehicleVerifications,
            ],
        ]);
    }
}
