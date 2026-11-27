<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Merchant\Concerns\HasActiveStore;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    use HasActiveStore;

    public function index(Request $request): View
    {
        $merchant = $this->getMerchant($request);
        $activeStore = $this->getActiveStore($request, $merchant);

        $merchantId = $merchant?->id;
        $storeId = $activeStore?->id;

        // Financial Ledger Query
        $ledgerQuery = MerchantFinancialLedger::query()
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->with(['suborder.order', 'store'])
            ->latest('id');

        $ledgers = $ledgerQuery->paginate(20);

        // Aggregate Financial Metrics
        $salesGross = MerchantFinancialLedger::where('merchant_id', $merchantId)
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation])
            ->sum('gross_amount');

        $refundedGross = MerchantFinancialLedger::where('merchant_id', $merchantId)
            ->whereIn('entry_type', [LedgerEntryType::CommissionReversal, LedgerEntryType::RefundDebit])
            ->sum('gross_amount');

        $totalGrossSales = max(0.0, $salesGross - $refundedGross);

        $totalCommission = MerchantFinancialLedger::where('merchant_id', $merchantId)
            ->whereIn('entry_type', [
                LedgerEntryType::OrderCredit,
                LedgerEntryType::CommissionObligation,
                LedgerEntryType::CommissionReversal,
                LedgerEntryType::RefundDebit,
            ])
            ->sum('commission_amount');

        $totalNetEarnings = MerchantFinancialLedger::where('merchant_id', $merchantId)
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

        return view('merchant.finance.index', compact(
            'merchant',
            'activeStore',
            'ledgers',
            'settlements',
            'totalGrossSales',
            'totalCommission',
            'totalNetEarnings',
            'outstandingCodDebt',
            'payableOnlineBalance'
        ));
    }
}
