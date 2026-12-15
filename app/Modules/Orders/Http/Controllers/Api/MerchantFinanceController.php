<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Stores\Models\Store;
use App\Support\Traits\PaginationMeta;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantFinanceController extends Controller
{
    use PaginationMeta;

    /**
     * Read-only financial overview scoped to the entire merchant business.
     */
    public function businessOverview(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        return $this->buildOverviewResponse(
            merchant: $merchant,
            store: null,
            request: $request,
        );
    }

    /**
     * Read-only financial overview scoped to a specific store (settlements remain business-level).
     */
    public function storeOverview(Store $store, Request $request): JsonResponse
    {
        $store->loadMissing('merchant');
        $this->authorize('view', $store);

        return $this->buildOverviewResponse(
            merchant: $store->merchant,
            store: $store,
            request: $request,
        );
    }

    /**
     * Paginated read-only financial ledger for the entire merchant business.
     */
    public function businessLedger(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $baseQuery = MerchantFinancialLedger::query()->where('merchant_id', $merchant->id);

        return $this->buildLedgerResponse($baseQuery, $request);
    }

    /**
     * Paginated read-only financial ledger for a specific store.
     */
    public function storeLedger(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $baseQuery = MerchantFinancialLedger::query()->where('store_id', $store->id);

        return $this->buildLedgerResponse($baseQuery, $request);
    }

    /**
     * Paginated read-only settlement batches for the merchant business.
     */
    public function settlements(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $status = trim((string) $request->query('status', 'all'));

        $baseQuery = Settlement::query()->where('merchant_id', $merchant->id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'paid' => (clone $baseQuery)->whereIn('status', ['paid', 'reconciled'])->count(),
            'rejected' => (clone $baseQuery)->where('status', 'rejected')->count(),
        ];

        $query = clone $baseQuery;
        if ($status === 'paid') {
            $query->whereIn('status', ['paid', 'reconciled']);
        } elseif ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $paginator = $query->latest('id')->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => collect($paginator->items())->map(fn (Settlement $settlement): array => $this->serializeSettlement($settlement))->values()->all(),
            'counts' => $counts,
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Settlement batches retrieved successfully.',
        ]);
    }

    /**
     * Read-only settlement batch details with linked ledger entries.
     */
    public function settlementShow(Settlement $settlement, Request $request): JsonResponse
    {
        $settlement->loadMissing('merchant');
        $this->authorize('view', $settlement->merchant);

        $ledgerEntries = $settlement->ledgerEntries()
            ->with(['store', 'suborder'])
            ->latest('id')
            ->get()
            ->map(fn (MerchantFinancialLedger $entry): array => $this->serializeLedgerEntry($entry))
            ->values()
            ->all();

        return response()->json([
            'data' => array_merge(
                $this->serializeSettlement($settlement),
                [
                    'adjustment_notes' => $settlement->adjustment_notes,
                    'bank_details' => $settlement->bank_details,
                    'processed_at' => $settlement->processed_at?->toIso8601String(),
                    'approved_at' => $settlement->approved_at?->toIso8601String(),
                    'rejected_at' => $settlement->rejected_at?->toIso8601String(),
                    'reconciled_at' => $settlement->reconciled_at?->toIso8601String(),
                    'ledger_entries' => $ledgerEntries,
                ]
            ),
            'message' => 'Settlement details retrieved successfully.',
        ]);
    }

    private function buildOverviewResponse(Merchant $merchant, ?Store $store, Request $request): JsonResponse
    {
        $ledgerScope = MerchantFinancialLedger::query()
            ->when($store !== null, fn (Builder $q) => $q->where('store_id', $store->id))
            ->when($store === null, fn (Builder $q) => $q->where('merchant_id', $merchant->id));

        $latestLedger = (clone $ledgerScope)->latest('id')->first();

        $periodQuery = clone $ledgerScope;
        $this->applyDateFilter($periodQuery, $request);

        $grossSales = (float) (clone $periodQuery)
            ->whereIn('entry_type', [
                LedgerEntryType::OrderCredit->value,
                LedgerEntryType::CommissionObligation->value,
            ])
            ->sum('gross_amount');

        $platformCommission = (float) (clone $periodQuery)
            ->whereIn('entry_type', [
                LedgerEntryType::OrderCredit->value,
                LedgerEntryType::CommissionObligation->value,
                LedgerEntryType::CommissionReversal->value,
            ])
            ->sum('commission_amount');

        $netEarnings = (float) (clone $periodQuery)
            ->whereIn('entry_type', [
                LedgerEntryType::OrderCredit->value,
                LedgerEntryType::RefundDebit->value,
            ])
            ->sum('net_merchant_amount');

        $settlementsBase = Settlement::query()->where('merchant_id', $merchant->id);

        $pendingSettlementsAmount = (float) (clone $settlementsBase)
            ->whereIn('status', ['pending', 'approved'])
            ->sum('net_payout');

        $completedSettlementsAmount = (float) (clone $settlementsBase)
            ->whereIn('status', ['paid', 'reconciled'])
            ->sum('net_payout');

        $pendingSettlementsCount = (clone $settlementsBase)
            ->whereIn('status', ['pending', 'approved'])
            ->count();

        $completedSettlementsCount = (clone $settlementsBase)
            ->whereIn('status', ['paid', 'reconciled'])
            ->count();

        return response()->json([
            'data' => [
                'scope' => $store !== null ? 'store' : 'business',
                'store_id' => $store?->public_id,
                'currency' => 'EGP',
                'is_read_only' => true,
                'gross_sales' => round($grossSales, 2),
                'platform_commission' => round($platformCommission, 2),
                'net_earnings' => round($netEarnings, 2),
                'outstanding_cod_debt' => round((float) ($latestLedger?->running_balance_cod_debt ?? 0), 2),
                'payable_online_balance' => round((float) ($latestLedger?->running_balance_net ?? 0), 2),
                'pending_settlements_amount' => round($pendingSettlementsAmount, 2),
                'completed_settlements_amount' => round($completedSettlementsAmount, 2),
                'pending_settlements_count' => $pendingSettlementsCount,
                'completed_settlements_count' => $completedSettlementsCount,
                'recent_entries' => (clone $ledgerScope)
                    ->with(['store', 'suborder'])
                    ->latest('id')
                    ->limit(5)
                    ->get()
                    ->map(fn (MerchantFinancialLedger $entry): array => $this->serializeLedgerEntry($entry))
                    ->values()
                    ->all(),
            ],
            'message' => 'Financial overview retrieved successfully.',
        ]);
    }

    private function buildLedgerResponse(Builder $baseQuery, Request $request): JsonResponse
    {
        $entryType = trim((string) $request->query('entry_type', 'all'));

        $query = (clone $baseQuery)->with(['store', 'suborder', 'settlement']);
        $this->applyDateFilter($query, $request);

        if ($entryType !== '' && $entryType !== 'all') {
            $query->where('entry_type', $entryType);
        }

        $paginator = $query->latest('id')->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => collect($paginator->items())->map(fn (MerchantFinancialLedger $entry): array => $this->serializeLedgerEntry($entry))->values()->all(),
            'entry_types' => array_map(static fn (LedgerEntryType $type): array => [
                'value' => $type->value,
                'label_ar' => $type->labelAr(),
                'label_en' => $type->labelEn(),
            ], LedgerEntryType::cases()),
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Financial ledger retrieved successfully.',
        ]);
    }

    private function applyDateFilter(Builder $query, Request $request): void
    {
        $period = trim((string) $request->query('period', 'all'));

        if ($period === 'today') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($period === 'yesterday') {
            $query->whereDate('created_at', Carbon::yesterday());
        } elseif ($period === '7d') {
            $query->where('created_at', '>=', Carbon::now()->subDays(7));
        } elseif ($period === '30d') {
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        } elseif ($request->filled('from') || $request->filled('to')) {
            if ($request->filled('from')) {
                $query->whereDate('created_at', '>=', (string) $request->query('from'));
            }
            if ($request->filled('to')) {
                $query->whereDate('created_at', '<=', (string) $request->query('to'));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLedgerEntry(MerchantFinancialLedger $entry): array
    {
        $type = $entry->entry_type;

        return [
            'id' => $entry->public_id,
            'entry_type' => $type instanceof LedgerEntryType ? $type->value : (string) $type,
            'entry_label_ar' => $type instanceof LedgerEntryType ? $type->labelAr() : (string) $type,
            'entry_label_en' => $type instanceof LedgerEntryType ? $type->labelEn() : (string) $type,
            'payment_method' => $entry->payment_method,
            'gross_amount' => (float) $entry->gross_amount,
            'commission_rate' => (float) $entry->commission_rate,
            'commission_amount' => (float) $entry->commission_amount,
            'net_merchant_amount' => (float) $entry->net_merchant_amount,
            'running_balance_net' => (float) $entry->running_balance_net,
            'running_balance_cod_debt' => (float) $entry->running_balance_cod_debt,
            'description_ar' => $entry->description_ar,
            'description_en' => $entry->description_en,
            'reference_id' => $entry->reference_id,
            'store_id' => $entry->relationLoaded('store') ? $entry->store?->public_id : null,
            'store_name' => $entry->relationLoaded('store') ? $entry->store?->name : null,
            'suborder_id' => $entry->relationLoaded('suborder') ? $entry->suborder?->public_id : null,
            'suborder_number' => $entry->relationLoaded('suborder') ? $entry->suborder?->suborder_number : null,
            'settlement_id' => $entry->relationLoaded('settlement') ? $entry->settlement?->public_id : null,
            'settlement_batch_number' => $entry->relationLoaded('settlement') ? $entry->settlement?->batch_number : null,
            'created_at' => $entry->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSettlement(Settlement $settlement): array
    {
        return [
            'id' => $settlement->public_id,
            'batch_number' => $settlement->batch_number,
            'period_start' => $settlement->period_start?->toDateString(),
            'period_end' => $settlement->period_end?->toDateString(),
            'gross_sales' => (float) $settlement->gross_sales,
            'commission_fee' => (float) $settlement->commission_fee,
            'gateway_fee' => (float) $settlement->gateway_fee,
            'refund_adjustments' => (float) $settlement->refund_adjustments,
            'manual_adjustments' => (float) $settlement->manual_adjustments,
            'net_payout' => (float) $settlement->net_payout,
            'status' => $settlement->status,
            'payout_reference' => $settlement->payout_reference,
            'rejection_reason' => $settlement->rejection_reason,
            'created_at' => $settlement->created_at?->toIso8601String(),
        ];
    }
}
