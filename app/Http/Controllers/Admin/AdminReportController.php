<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $merchantId = $request->query('merchant_id');
        $storeId = $request->query('store_id');
        $marketId = $request->query('market_id');
        $categoryId = $request->query('category_id');
        $orderStatus = $request->query('order_status');
        $deliveryStatus = $request->query('delivery_status');

        $orderQuery = Order::query()
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($orderStatus, fn ($q) => $q->where('status', $orderStatus));

        $suborderQuery = Suborder::query()
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->when($marketId, fn ($q) => $q->whereHas('store', fn ($sq) => $sq->where('market_id', $marketId)))
            ->when($deliveryStatus, fn ($q) => $q->where('status', $deliveryStatus));

        $salesCount = (clone $suborderQuery)->where('status', '!=', 'cancelled')->count();
        $salesVolume = (float) (clone $suborderQuery)->where('status', '!=', 'cancelled')->sum('subtotal');
        $avgOrderValue = $salesCount > 0 ? round($salesVolume / $salesCount, 2) : 0.0;

        $topMerchants = Suborder::query()
            ->selectRaw('merchant_id, COUNT(*) as orders_count, SUM(subtotal) as total_sales')
            ->where('status', '!=', 'cancelled')
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->groupBy('merchant_id')
            ->orderByDesc('total_sales')
            ->with('merchant')
            ->take(5)
            ->get();

        $topProducts = OrderItem::query()
            ->selectRaw('product_name_en, product_name_ar, SUM(quantity) as qty_sold, SUM(total_price) as revenue')
            ->groupBy('product_name_en', 'product_name_ar')
            ->orderByDesc('qty_sold')
            ->take(5)
            ->get();

        $marketplace = [
            'verified_merchants' => Merchant::where('verification_status', VerificationStatus::Approved)->count(),
            'unverified_merchants' => Merchant::where('verification_status', '!=', VerificationStatus::Approved)->count(),
            'active_stores' => Store::where('status', StoreStatus::Active)->count(),
            'inactive_stores' => Store::where('status', '!=', StoreStatus::Active)->count(),
            'approved_listings' => Listing::where('status', ListingStatus::Active)->count(),
            'total_listings' => Listing::count(),
            'canonical_products' => Product::where('catalog_status', CatalogStatus::Active)->count(),
            'proposals_approved' => CatalogProposal::where('status', 'approved')->count(),
            'proposals_rejected' => CatalogProposal::where('status', 'rejected')->count(),
        ];

        $delivery = [
            'delivery_volume' => (clone $suborderQuery)->where('fulfillment_type', 'courier_delivery')->count(),
            'completed_deliveries' => (clone $suborderQuery)->where('fulfillment_type', 'courier_delivery')->whereIn('status', ['delivered', 'completed'])->count(),
            'avg_delivery_cost' => round((float) DeliveryTransaction::avg('gross_delivery_cost'), 2),
            'total_subsidies' => (float) DeliveryTransaction::sum('platform_subsidy'),
            'customer_contributions' => (float) DeliveryTransaction::sum('customer_contribution'),
            'active_drivers_with_assignments' => Suborder::whereNotNull('driver_id')->distinct('driver_id')->count('driver_id'),
            'total_drivers' => Driver::count(),
        ];

        $totalCustomers = User::role('customer')->count();
        $activeCustomers = Order::distinct('customer_id')->count('customer_id');
        $repeatCustomers = Order::selectRaw('customer_id')->groupBy('customer_id')->havingRaw('COUNT(*) > 1')->get()->count();
        $totalOrdersAll = (clone $orderQuery)->count();
        $cancelledOrdersAll = (clone $orderQuery)->where('status', 'cancelled')->count();

        $customers = [
            'registered' => $totalCustomers,
            'active' => $activeCustomers,
            'repeat' => $repeatCustomers,
            'cancellation_rate' => $totalOrdersAll > 0 ? round(($cancelledOrdersAll / $totalOrdersAll) * 100, 1) : 0.0,
            'refund_requests' => RefundRequest::count(),
        ];

        $merchants = Merchant::orderBy('display_name')->get(['id', 'display_name']);
        $stores = Store::orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
        $markets = Market::orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
        $categories = Category::orderBy('name_en')->get(['id', 'name_en', 'name_ar']);

        return view('admin.reports.index', compact(
            'salesCount',
            'salesVolume',
            'avgOrderValue',
            'topMerchants',
            'topProducts',
            'marketplace',
            'delivery',
            'customers',
            'merchants',
            'stores',
            'markets',
            'categories',
            'dateFrom',
            'dateTo',
            'merchantId',
            'storeId',
            'marketId',
            'categoryId',
            'orderStatus',
            'deliveryStatus'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = Suborder::query()
            ->with(['order', 'merchant', 'store'])
            ->when($request->query('date_from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('date_to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->query('merchant_id'), fn ($q, $id) => $q->where('merchant_id', $id))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $sanitize = static function (mixed $value): mixed {
                if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$value;
                }

                return $value;
            };

            $out = fopen('php://output', 'w');
            fputcsv($out, ['Suborder #', 'Order #', 'Merchant', 'Store', 'Status', 'Subtotal (EGP)', 'Shipping (EGP)', 'Total (EGP)', 'Created At']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $sanitize($row->suborder_number),
                    $sanitize($row->order?->order_number),
                    $sanitize($row->merchant?->display_name),
                    $sanitize($row->store?->name),
                    $sanitize($row->status),
                    $row->subtotal,
                    $row->shipping_fee,
                    $row->total_amount,
                    $row->created_at?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'analytics-report-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
