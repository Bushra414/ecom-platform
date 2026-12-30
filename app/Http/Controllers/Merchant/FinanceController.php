<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Settlement;
use App\Services\Settings\PlatformSettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    use HasActiveStore;

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $merchantId = $merchant?->id ?? 0;
        $storeId = $activeStore?->id;

        // Financial Ledger Query
        $ledgerQuery = MerchantFinancialLedger::query()
            ->where('merchant_id', $merchantId)
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->with(['suborder.order', 'store'])
            ->latest('id');

        $ledgers = $ledgerQuery->paginate(20);

        // Aggregate Financial Metrics (scoped to active store when selected)
        $baseMetricQuery = MerchantFinancialLedger::query()
            ->where('merchant_id', $merchantId)
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId));

        $salesGross = (clone $baseMetricQuery)
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation])
            ->sum('gross_amount');

        $refundedGross = (clone $baseMetricQuery)
            ->whereIn('entry_type', [LedgerEntryType::CommissionReversal, LedgerEntryType::RefundDebit])
            ->sum('gross_amount');

        $totalGrossSales = max(0.0, $salesGross - $refundedGross);

        $totalCommission = (clone $baseMetricQuery)
            ->whereIn('entry_type', [
                LedgerEntryType::OrderCredit,
                LedgerEntryType::CommissionObligation,
                LedgerEntryType::CommissionReversal,
                LedgerEntryType::RefundDebit,
            ])
            ->sum('commission_amount');

        $totalNetEarnings = (clone $baseMetricQuery)
            ->whereIn('entry_type', [
                LedgerEntryType::OrderCredit,
                LedgerEntryType::CommissionObligation,
                LedgerEntryType::CommissionReversal,
                LedgerEntryType::RefundDebit,
            ])
            ->sum('net_merchant_amount');

        // Current Outstanding Balances from latest ledger row
        $latestLedger = MerchantFinancialLedger::where('merchant_id', $merchantId)->latest('id')->first();
        $outstandingCodDebt = $latestLedger ? (float) $latestLedger->running_balance_cod_debt : 0.0;
        $payableOnlineBalance = $latestLedger ? (float) $latestLedger->running_balance_net : 0.0;

        // Settlements
        $settlements = Settlement::query()
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->latest()
            ->take(10)
            ->get();

        $activeCommissionRate = app(PlatformSettingsService::class)->getFloat('marketplace.commission_rate', 10.00);

        return view('merchant.finance.index', compact(
            'merchant',
            'activeStore',
            'ledgers',
            'settlements',
            'totalGrossSales',
            'totalCommission',
            'totalNetEarnings',
            'outstandingCodDebt',
            'payableOnlineBalance',
            'activeCommissionRate',
        ));
    }
}
