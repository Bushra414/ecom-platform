<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Models\Store;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantAnalyticsController extends Controller
{
    /**
     * Server-computed business-wide analytics & reports.
     */
    public function businessShow(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        return $this->buildAnalyticsResponse($merchant, null, $request);
    }

    /**
     * Server-computed store-scoped analytics & reports.
     */
    public function storeShow(Store $store, Request $request): JsonResponse
    {
        $store->loadMissing('merchant');
        $this->authorize('view', $store);

        return $this->buildAnalyticsResponse($store->merchant, $store, $request);
    }

    private function buildAnalyticsResponse(Merchant $merchant, ?Store $store, Request $request): JsonResponse
    {
        $period = trim((string) $request->query('period', '30d'));
        $since = match ($period) {
            'today' => Carbon::today(),
            '7d' => Carbon::now()->subDays(7),
            '90d' => Carbon::now()->subDays(90),
            default => Carbon::now()->subDays(30),
        };
        $normalizedPeriod = in_array($period, ['today', '7d', '30d', '90d'], true) ? $period : '30d';

        $suborders = Suborder::query()
            ->where('merchant_id', $merchant->id)
            ->when($store !== null, fn (Builder $q) => $q->where('store_id', $store->id))
            ->where('created_at', '>=', $since)
            ->with('store')
            ->get();

        $totalOrders = $suborders->count();
        $cancelledOrders = $suborders->where('status', 'cancelled')->count();
        $completedOrders = $suborders->whereIn('status', ['delivered', 'completed'])->count();

        $nonCancelled = $suborders->where('status', '!=', 'cancelled');
        $totalSales = round((float) $nonCancelled->sum('subtotal'), 2);
        $aov = $nonCancelled->count() > 0
            ? round($totalSales / $nonCancelled->count(), 2)
            : 0.0;

        $cancellationRate = $totalOrders > 0
            ? round(($cancelledOrders / $totalOrders) * 100, 1)
            : 0.0;

        $refundCount = RefundRequest::query()
            ->where('merchant_id', $merchant->id)
            ->when($store !== null, function (Builder $q) use ($store): void {
                $q->whereHas('suborder', fn (Builder $sq) => $sq->where('store_id', $store->id));
            })
            ->where('created_at', '>=', $since)
            ->count();

        $refundRate = $totalOrders > 0
            ? round(($refundCount / $totalOrders) * 100, 1)
            : 0.0;

        $negotiationsQuery = Negotiation::query()
            ->where('merchant_id', $merchant->id)
            ->when($store !== null, fn (Builder $q) => $q->where('store_id', $store->id))
            ->where('created_at', '>=', $since);
        $totalNegotiations = (clone $negotiationsQuery)->count();
        $acceptedNegotiations = (clone $negotiationsQuery)->where('status', 'accepted')->count();
        $negotiationSuccessRate = $totalNegotiations > 0
            ? round(($acceptedNegotiations / $totalNegotiations) * 100, 1)
            : null;

        // Daily sales & orders time series
        $salesSeries = $nonCancelled
            ->groupBy(fn (Suborder $s): string => $s->created_at?->toDateString() ?? Carbon::today()->toDateString())
            ->sortKeys()
            ->map(fn ($group, string $date): array => [
                'date' => $date,
                'sales' => round((float) $group->sum('subtotal'), 2),
                'orders' => $group->count(),
            ])
            ->values()
            ->all();

        // Top selling products from non-cancelled suborders in period
        $suborderIds = $nonCancelled->pluck('id')->all();
        $orderItems = $suborderIds === []
            ? collect()
            : OrderItem::query()
                ->whereIn('suborder_id', $suborderIds)
                ->with(['listing.variant.product.primaryCategory'])
                ->get();

        $productGroups = $orderItems->groupBy(fn (OrderItem $item): string => (string) ($item->listing_id ?? $item->product_name_en ?? $item->id));

        $topProducts = $productGroups
            ->map(function ($group): array {
                /** @var OrderItem $first */
                $first = $group->first();

                return [
                    'listing_id' => $first->listing?->public_id,
                    'name_ar' => $first->product_name_ar,
                    'name_en' => $first->product_name_en,
                    'units_sold' => (int) $group->sum('quantity'),
                    'revenue' => round((float) $group->sum('total_price'), 2),
                ];
            })
            ->sortByDesc('revenue')
            ->take(5)
            ->values()
            ->all();

        // Category performance
        $categoryPerformance = $orderItems
            ->groupBy(function (OrderItem $item): string {
                $cat = $item->listing?->variant?->product?->primaryCategory;

                return $cat ? (string) $cat->id : 'uncategorized';
            })
            ->map(function ($group): array {
                /** @var OrderItem $first */
                $first = $group->first();
                $cat = $first->listing?->variant?->product?->primaryCategory;

                return [
                    'category_id' => $cat?->public_id,
                    'name_ar' => $cat?->name_ar ?? 'غير مصنف',
                    'name_en' => $cat?->name_en ?? 'Uncategorized',
                    'units_sold' => (int) $group->sum('quantity'),
                    'revenue' => round((float) $group->sum('total_price'), 2),
                ];
            })
            ->sortByDesc('revenue')
            ->take(5)
            ->values()
            ->all();

        // Underperforming / low-stock active listings
        $soldListingIds = $orderItems->pluck('listing_id')->filter()->unique()->all();
        $underperformingProducts = Listing::query()
            ->where('merchant_id', $merchant->id)
            ->when($store !== null, fn (Builder $q) => $q->where('store_id', $store->id))
            ->where('status', 'active')
            ->with(['variant.product', 'store'])
            ->get()
            ->filter(fn (Listing $l): bool => ! in_array($l->id, $soldListingIds, true) || $l->stock_quantity <= 5)
            ->take(5)
            ->map(fn (Listing $l): array => [
                'listing_id' => $l->public_id,
                'name_ar' => $l->variant?->product?->name_ar ?? $l->seller_sku ?? 'منتج',
                'name_en' => $l->variant?->product?->name_en ?? $l->seller_sku ?? 'Product',
                'stock_quantity' => (int) $l->stock_quantity,
                'store_name' => $l->store?->name,
            ])
            ->values()
            ->all();

        // Store comparison (when viewing business-wide)
        $storeComparison = $store !== null
            ? []
            : $nonCancelled
                ->groupBy('store_id')
                ->map(function ($group): array {
                    /** @var Suborder $first */
                    $first = $group->first();

                    return [
                        'store_id' => $first->store?->public_id,
                        'name_ar' => $first->store?->name_ar ?? $first->store?->name ?? '',
                        'name_en' => $first->store?->name_en ?? $first->store?->name ?? '',
                        'sales' => round((float) $group->sum('subtotal'), 2),
                        'orders' => $group->count(),
                    ];
                })
                ->sortByDesc('sales')
                ->values()
                ->all();

        return response()->json([
            'data' => [
                'scope' => $store !== null ? 'store' : 'business',
                'period' => $normalizedPeriod,
                'currency' => 'EGP',
                'summary' => [
                    'total_sales' => $totalSales,
                    'total_orders' => $totalOrders,
                    'completed_orders' => $completedOrders,
                    'cancelled_orders' => $cancelledOrders,
                    'average_order_value' => $aov,
                    'cancellation_rate' => $cancellationRate,
                    'refund_rate' => $refundRate,
                    'negotiation_success_rate' => $negotiationSuccessRate,
                    'total_negotiations' => $totalNegotiations,
                ],
                'sales_series' => $salesSeries,
                'top_products' => $topProducts,
                'underperforming_products' => $underperformingProducts,
                'store_comparison' => $storeComparison,
                'category_performance' => $categoryPerformance,
            ],
            'message' => 'Merchant analytics retrieved successfully.',
        ]);
    }
}
