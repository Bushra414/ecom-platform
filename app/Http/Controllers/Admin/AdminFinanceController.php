<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LedgerTransaction;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use App\Modules\Delivery\Services\DriverReconciliationService;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Stores\Models\Market;
use App\Services\Finance\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminFinanceController extends Controller
{
    public function overview(Request $request): View
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $tierId = $request->filled('tier_id') ? (int) $request->query('tier_id') : null;
        $marketId = $request->filled('market_id') ? (int) $request->query('market_id') : null;
        $statusFilter = $request->query('status');

        $ordersQuery = Order::query()
            ->when($statusFilter !== null && $statusFilter !== '', fn ($q) => $q->where('status', $statusFilter), fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($tierId, fn ($q) => $q->where('applied_subsidy_rule_id', $tierId))
            ->when($marketId, fn ($q) => $q->whereHas('suborders.store', fn ($sq) => $sq->where('market_id', $marketId)));

        $totalMerchandiseValue = (float) (clone $ordersQuery)->sum('subtotal');
        $totalCommission = (float) MerchantFinancialLedger::whereIn('entry_type', [
            LedgerEntryType::OrderCredit,
            LedgerEntryType::CommissionObligation,
            LedgerEntryType::CommissionReversal,
        ])->sum('commission_amount');
        $totalRefunds = (float) RefundRequest::where('status', 'approved')->sum('amount');

        $settledAmount = (float) Settlement::whereIn('status', ['paid_manually', 'paid', 'reconciled'])->sum('net_payout');
        $pendingSettlementAmount = (float) Settlement::whereIn('status', ['draft', 'pending', 'pending_approval', 'approved', 'processing'])->sum('net_payout');

        $grossDeliveryCost = (float) (clone $ordersQuery)->sum('gross_delivery_cost');
        $platformDeliverySubsidies = (float) (clone $ordersQuery)->sum('platform_delivery_subsidy');
        $customerDeliveryContributions = (float) (clone $ordersQuery)->sum('customer_delivery_contribution');

        $dailySubsidies = (float) Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('platform_delivery_subsidy');
        $monthlySubsidies = (float) Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('platform_delivery_subsidy');

        $completedQuery = (clone $ordersQuery)->whereIn('status', ['completed', 'delivered']);
        $completedCount = (clone $completedQuery)->count();
        $avgSubsidyPerCompletedOrder = $completedCount > 0
            ? round((float) (clone $completedQuery)->sum('platform_delivery_subsidy') / $completedCount, 2)
            : 0.0;
        $subsidyShareOfMerchandisePct = $totalMerchandiseValue > 0
            ? round(($platformDeliverySubsidies / $totalMerchandiseValue) * 100, 2)
            : 0.0;
        $unmatchedTierOrdersCount = (clone $ordersQuery)
            ->where('gross_delivery_cost', '>', 0)
            ->whereNull('applied_subsidy_rule_id')
            ->count();

        $subsidyTiers = DeliverySubsidyRule::query()
            ->eligiblePercentageTiers()
            ->orderBy('min_order_value')
            ->get();

        $tierMetricsRaw = (clone $ordersQuery)
            ->whereNotNull('applied_subsidy_rule_id')
            ->selectRaw('applied_subsidy_rule_id, COUNT(*) as orders_count, SUM(gross_delivery_cost) as gross_total, SUM(platform_delivery_subsidy) as subsidy_total, SUM(customer_delivery_contribution) as customer_total')
            ->groupBy('applied_subsidy_rule_id')
            ->get()
            ->keyBy('applied_subsidy_rule_id');

        $tierBreakdown = $subsidyTiers->map(function (DeliverySubsidyRule $tier) use ($tierMetricsRaw): array {
            $row = $tierMetricsRaw->get($tier->id);
            $count = (int) ($row->orders_count ?? 0);
            $subsidyTotal = (float) ($row->subsidy_total ?? 0);

            return [
                'tier' => $tier,
                'orders_count' => $count,
                'gross_total' => (float) ($row->gross_total ?? 0),
                'subsidy_total' => $subsidyTotal,
                'customer_total' => (float) ($row->customer_total ?? 0),
                'avg_subsidy' => $count > 0 ? round($subsidyTotal / $count, 2) : 0.0,
            ];
        });

        $merchants = Merchant::query()->orderBy('display_name')->get(['id', 'public_id', 'display_name']);
        $markets = Market::query()->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);

        return view('admin.finance.overview', compact(
            'totalMerchandiseValue',
            'totalCommission',
            'totalRefunds',
            'settledAmount',
            'pendingSettlementAmount',
            'grossDeliveryCost',
            'platformDeliverySubsidies',
            'customerDeliveryContributions',
            'dailySubsidies',
            'monthlySubsidies',
            'avgSubsidyPerCompletedOrder',
            'subsidyShareOfMerchandisePct',
            'unmatchedTierOrdersCount',
            'tierBreakdown',
            'subsidyTiers',
            'markets',
            'merchants',
            'dateFrom',
            'dateTo',
            'tierId',
            'marketId',
            'statusFilter'
        ));
    }

    public function merchantStatement(Request $request): View
    {
        $merchants = Merchant::query()->orderBy('display_name')->get(['id', 'public_id', 'display_name']);
        $merchantId = $request->query('merchant_id', $merchants->first()?->id);
        $selectedMerchant = $merchantId ? Merchant::find($merchantId) : null;

        $entries = $selectedMerchant
            ? MerchantFinancialLedger::query()
                ->where('merchant_id', $selectedMerchant->id)
                ->with(['suborder.order', 'settlement'])
                ->latest()
                ->paginate(20)
                ->withQueryString()
            : collect();

        $settlements = $selectedMerchant
            ? Settlement::where('merchant_id', $selectedMerchant->id)->latest()->get()
            : collect();

        return view('admin.finance.merchant-statement', compact('merchants', 'selectedMerchant', 'entries', 'settlements'));
    }

    public function deliveryStatement(Request $request): View
    {
        $transactions = DeliveryTransaction::query()
            ->with(['order', 'suborder', 'driver'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'gross_delivery_cost' => (float) DeliveryTransaction::sum('gross_delivery_cost'),
            'customer_contribution' => (float) DeliveryTransaction::sum('customer_contribution'),
            'platform_subsidy' => (float) DeliveryTransaction::sum('platform_subsidy'),
            'driver_compensation' => (float) DeliveryTransaction::sum('driver_compensation'),
            'unreconciled_cash' => (float) DeliveryTransaction::where('handoff_status', '!=', 'settled')
                ->selectRaw('COALESCE(SUM(cash_collected - cash_handed_over), 0) as amt')
                ->value('amt'),
        ];

        return view('admin.finance.delivery-statement', compact('transactions', 'totals'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $type = $request->query('type', 'commissions');

        if ($type === 'delivery') {
            $rows = DeliveryTransaction::with(['order', 'driver'])->latest()->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Order', 'Driver', 'Gross Delivery (EGP)', 'Customer Paid (EGP)', 'Platform Subsidy (EGP)', 'Driver Comp (EGP)', 'Cash Collected', 'Cash Handed Over', 'Status']);
                foreach ($rows as $row) {
                    fputcsv($out, array_map($this->escapeCsvCell(...), [
                        $row->public_id,
                        $row->order?->order_number,
                        $row->driver?->name_en ?? $row->driver?->name_ar,
                        $row->gross_delivery_cost,
                        $row->customer_contribution,
                        $row->platform_subsidy,
                        $row->driver_compensation,
                        $row->cash_collected,
                        $row->cash_handed_over,
                        $row->reconciliation_status,
                    ]));
                }
                fclose($out);
            }, 'delivery-transactions-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
        }

        if ($type === 'refunds') {
            $rows = RefundRequest::with(['order', 'merchant', 'customer'])->latest()->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Order', 'Merchant', 'Amount (EGP)', 'Reason', 'Status', 'Created At']);
                foreach ($rows as $row) {
                    fputcsv($out, array_map($this->escapeCsvCell(...), [
                        $row->public_id,
                        $row->order?->order_number,
                        $row->merchant?->display_name,
                        $row->amount,
                        $row->reason,
                        $row->status,
                        $row->created_at?->toIso8601String(),
                    ]));
                }
                fclose($out);
            }, 'refunds-export-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
        }

        $rows = MerchantFinancialLedger::with(['merchant', 'suborder'])
            ->when($request->query('merchant_id'), fn ($q, $id) => $q->where('merchant_id', $id))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Merchant', 'Suborder', 'Type', 'Gross (EGP)', 'Rate (%)', 'Commission (EGP)', 'Net Merchant (EGP)', 'Created At']);
            foreach ($rows as $row) {
                fputcsv($out, array_map($this->escapeCsvCell(...), [
                    $row->reference_id ?? $row->public_id,
                    $row->merchant?->display_name,
                    $row->suborder?->suborder_number,
                    $row->entry_type?->value,
                    $row->gross_amount,
                    $row->commission_rate,
                    $row->commission_amount,
                    $row->net_merchant_amount,
                    $row->created_at?->toIso8601String(),
                ]));
            }
            fclose($out);
        }, 'merchant-ledger-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function escapeCsvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }

    public function ledger(Request $request, LedgerService $ledgerService): JsonResponse|View
    {
        $report = $ledgerService->reconciliationReport();

        if ($request->expectsJson()) {
            return response()->json(['data' => $report]);
        }

        $discrepancies = FinancialDiscrepancy::query()
            ->with('reporter')
            ->orderByRaw("CASE WHEN status = 'resolved' THEN 1 ELSE 0 END")
            ->latest()
            ->paginate(20);

        $recentTransactions = LedgerTransaction::query()
            ->with(['entries.account', 'poster'])
            ->latest()
            ->limit(30)
            ->get();

        return view('admin.finance.ledger', compact('report', 'discrepancies', 'recentTransactions'));
    }

    public function resolveDiscrepancy(
        FinancialDiscrepancy $discrepancy,
        Request $request,
        DriverReconciliationService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:1000'],
        ]);

        $service->resolveDiscrepancy($discrepancy, $request->user(), $validated['resolution_notes']);

        return back()->with('success', __('Financial discrepancy marked resolved.'));
    }
}
