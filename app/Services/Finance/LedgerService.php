<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LedgerService
{
    public const ACC_DRIVER_CASH_HELD = 'driver_cash_held';

    public const ACC_SHAABYATI_CASH_ON_HAND = 'shaabyati_cash_on_hand';

    public const ACC_SHAABYATI_BANK = 'shaabyati_bank';

    public const ACC_MERCHANT_PAYABLE = 'merchant_payable';

    public const ACC_DRIVER_PAYABLE = 'driver_payable';

    public const ACC_COMMISSION_REVENUE = 'commission_revenue';

    public const ACC_DELIVERY_REVENUE = 'delivery_revenue';

    public const ACC_DELIVERY_EXPENSE = 'delivery_expense';

    public const ACC_REFUND_LIABILITY = 'refund_liability';

    public const ACC_CASH_SHORTAGE_SUSPENSE = 'cash_shortage_suspense';

    public const ACC_CASH_SURPLUS_SUSPENSE = 'cash_surplus_suspense';

    /**
     * @var array<string, array{name_en: string, name_ar: string, category: string}>
     */
    private const SYSTEM_ACCOUNTS = [
        self::ACC_DRIVER_CASH_HELD => ['name_en' => 'Driver Cash Held (COD Receivable)', 'name_ar' => 'نقدية الدفع عند الاستلام لدى المناديب', 'category' => 'asset'],
        self::ACC_SHAABYATI_CASH_ON_HAND => ['name_en' => 'Shaabyati Physical Cash on Hand', 'name_ar' => 'النقدية الفعلية لدى شعبياتي', 'category' => 'asset'],
        self::ACC_SHAABYATI_BANK => ['name_en' => 'Shaabyati Bank & InstaPay', 'name_ar' => 'الحساب البنكي وإنستاباي لشعبياتي', 'category' => 'asset'],
        self::ACC_MERCHANT_PAYABLE => ['name_en' => 'Merchant Payable Liability', 'name_ar' => 'مستحقات التجار', 'category' => 'liability'],
        self::ACC_DRIVER_PAYABLE => ['name_en' => 'Driver Compensation Payable', 'name_ar' => 'مستحقات أجور المناديب', 'category' => 'liability'],
        self::ACC_COMMISSION_REVENUE => ['name_en' => 'Platform Commission Revenue', 'name_ar' => 'إيرادات عمولة المنصة', 'category' => 'revenue'],
        self::ACC_DELIVERY_REVENUE => ['name_en' => 'Customer Delivery Revenue', 'name_ar' => 'إيرادات رسوم التوصيل من العملاء', 'category' => 'revenue'],
        self::ACC_DELIVERY_EXPENSE => ['name_en' => 'Delivery Operating Expense', 'name_ar' => 'مصروفات تشغيل التوصيل', 'category' => 'expense'],
        self::ACC_REFUND_LIABILITY => ['name_en' => 'Refund Liability / Adjustments', 'name_ar' => 'التزامات الاسترداد والتسويات', 'category' => 'liability'],
        self::ACC_CASH_SHORTAGE_SUSPENSE => ['name_en' => 'Cash Shortage Suspense', 'name_ar' => 'حساب عجز النقدية قيد التحقيق', 'category' => 'asset'],
        self::ACC_CASH_SURPLUS_SUSPENSE => ['name_en' => 'Cash Surplus Suspense', 'name_ar' => 'حساب فائض النقدية قيد التحقيق', 'category' => 'liability'],
    ];

    public function ensureSystemAccounts(): void
    {
        foreach (self::SYSTEM_ACCOUNTS as $code => $meta) {
            LedgerAccount::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name_en' => $meta['name_en'],
                    'name_ar' => $meta['name_ar'],
                    'category' => $meta['category'],
                    'currency' => 'EGP',
                ]
            );
        }
    }

    /**
     * Post an immutable, strictly balanced double-entry transaction in integer piasters.
     *
     * @param  array<int, array{account: string, direction: string, amount_piasters: int}>  $lines
     * @param  array<string, mixed>|null  $metadata
     */
    public function post(
        string $eventType,
        array $lines,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?User $actor = null,
        ?string $idempotencyKey = null,
        ?array $metadata = null,
        ?int $reversesTransactionId = null,
    ): LedgerTransaction {
        if ($idempotencyKey !== null) {
            $existing = LedgerTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing->load('entries.account');
            }
        }

        foreach ($lines as $line) {
            if ((int) ($line['amount_piasters'] ?? 0) < 0) {
                throw new InvalidArgumentException('Ledger entry amounts must be positive integer piasters.');
            }
        }

        $nonZeroLines = array_values(array_filter(
            $lines,
            fn (array $l): bool => (int) ($l['amount_piasters'] ?? 0) > 0
        ));

        if (count($nonZeroLines) < 2) {
            throw new InvalidArgumentException("Ledger transaction '{$eventType}' requires at least 2 positive lines.");
        }

        $debitSum = 0;
        $creditSum = 0;

        foreach ($nonZeroLines as $line) {
            $dir = $line['direction'] ?? '';
            $amount = (int) $line['amount_piasters'];
            if (! in_array($dir, ['debit', 'credit'], true)) {
                throw new InvalidArgumentException("Invalid ledger direction '{$dir}'.");
            }
            if ($amount <= 0) {
                throw new InvalidArgumentException('Ledger entry amounts must be positive integer piasters.');
            }
            if ($dir === 'debit') {
                $debitSum += $amount;
            } else {
                $creditSum += $amount;
            }
        }

        if ($debitSum !== $creditSum) {
            throw new InvalidArgumentException(
                "Unbalanced ledger transaction '{$eventType}': debits={$debitSum}, credits={$creditSum}."
            );
        }

        $this->ensureSystemAccounts();

        try {
            return DB::transaction(function () use (
                $eventType,
                $nonZeroLines,
                $sourceType,
                $sourceId,
                $actor,
                $idempotencyKey,
                $metadata,
                $reversesTransactionId
            ): LedgerTransaction {
                if ($idempotencyKey !== null) {
                    $existing = LedgerTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
                    if ($existing !== null) {
                        return $existing->load('entries.account');
                    }
                }

                $tx = LedgerTransaction::create([
                    'reference' => 'LTX-'.strtoupper(Str::random(10)),
                    'idempotency_key' => $idempotencyKey,
                    'event_type' => $eventType,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'reverses_transaction_id' => $reversesTransactionId,
                    'posted_by' => $actor?->id,
                    'posted_at' => now(),
                    'metadata_json' => $metadata,
                ]);

                $accountMap = LedgerAccount::query()
                    ->whereIn('code', array_unique(array_column($nonZeroLines, 'account')))
                    ->pluck('id', 'code');

                foreach ($nonZeroLines as $line) {
                    $accountId = $accountMap->get($line['account']);
                    if ($accountId === null) {
                        throw new InvalidArgumentException("Unknown ledger account code '{$line['account']}'.");
                    }

                    LedgerEntry::create([
                        'ledger_transaction_id' => $tx->id,
                        'ledger_account_id' => $accountId,
                        'direction' => $line['direction'],
                        'amount_piasters' => (int) $line['amount_piasters'],
                        'currency' => 'EGP',
                    ]);
                }

                return $tx->load('entries.account');
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($idempotencyKey !== null) {
                $existing = LedgerTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing !== null) {
                    return $existing->load('entries.account');
                }
            }

            throw $e;
        }
    }

    /**
     * Reverse a posted transaction by creating a new transaction with flipped debit/credit entries.
     */
    public function reverse(LedgerTransaction $original, string $reason, ?User $actor = null): LedgerTransaction
    {
        $original->loadMissing('entries.account');

        $flipped = $original->entries->map(fn (LedgerEntry $e): array => [
            'account' => $e->account->code,
            'direction' => $e->direction === 'debit' ? 'credit' : 'debit',
            'amount_piasters' => $e->amount_piasters,
        ])->all();

        return $this->post(
            eventType: 'reversal',
            lines: $flipped,
            sourceType: $original->source_type,
            sourceId: $original->source_id,
            actor: $actor,
            idempotencyKey: "reverse:{$original->id}",
            metadata: ['reason' => $reason, 'reverses_reference' => $original->reference],
            reversesTransactionId: $original->id,
        );
    }

    /**
     * Compute normal balance (positive = debit for asset/expense, credit for liability/revenue/equity) in piasters.
     */
    public function accountBalancePiasters(string $code): int
    {
        $account = LedgerAccount::query()->where('code', $code)->first();
        if ($account === null) {
            return 0;
        }

        $debits = (int) LedgerEntry::query()
            ->where('ledger_account_id', $account->id)
            ->where('direction', 'debit')
            ->sum('amount_piasters');
        $credits = (int) LedgerEntry::query()
            ->where('ledger_account_id', $account->id)
            ->where('direction', 'credit')
            ->sum('amount_piasters');

        return in_array($account->category, ['asset', 'expense'], true)
            ? ($debits - $credits)
            : ($credits - $debits);
    }

    /**
     * @return array<string, mixed>
     */
    public function trialBalance(): array
    {
        $this->ensureSystemAccounts();

        $grouped = LedgerEntry::query()
            ->selectRaw('ledger_account_id, direction, COALESCE(SUM(amount_piasters), 0) as total')
            ->groupBy('ledger_account_id', 'direction')
            ->get()
            ->groupBy('ledger_account_id');

        $totalDebits = 0;
        $totalCredits = 0;

        $accounts = LedgerAccount::query()->orderBy('category')->orderBy('code')->get()->map(function (LedgerAccount $acc) use ($grouped, &$totalDebits, &$totalCredits): array {
            $rows = $grouped->get($acc->id) ?? collect();
            $debits = (int) ($rows->firstWhere('direction', 'debit')?->total ?? 0);
            $credits = (int) ($rows->firstWhere('direction', 'credit')?->total ?? 0);
            $totalDebits += $debits;
            $totalCredits += $credits;
            $balance = in_array($acc->category, ['asset', 'expense'], true) ? ($debits - $credits) : ($credits - $debits);

            return [
                'code' => $acc->code,
                'name_en' => $acc->name_en,
                'name_ar' => $acc->name_ar,
                'category' => $acc->category,
                'debits_piasters' => $debits,
                'credits_piasters' => $credits,
                'balance_piasters' => $balance,
                'balance_egp' => Money::toFloat($balance),
            ];
        })->all();

        return [
            'currency' => 'EGP',
            'total_debits_piasters' => $totalDebits,
            'total_credits_piasters' => $totalCredits,
            'is_balanced' => $totalDebits === $totalCredits,
            'accounts' => $accounts,
        ];
    }

    /**
     * Compare ledger balances against operational delivery_transactions and discrepancies.
     *
     * @return array<string, mixed>
     */
    public function reconciliationReport(): array
    {
        $ledgerDriverCash = $this->accountBalancePiasters(self::ACC_DRIVER_CASH_HELD);
        $operationalDriverCash = DeliveryTransaction::query()
            ->where('handoff_status', '!=', 'settled')
            ->get()
            ->sum(fn (DeliveryTransaction $tx): int => $tx->outstandingPiasters());

        $ledgerShortage = $this->accountBalancePiasters(self::ACC_CASH_SHORTAGE_SUSPENSE);
        $ledgerSurplus = $this->accountBalancePiasters(self::ACC_CASH_SURPLUS_SUSPENSE);
        $openShortages = (int) FinancialDiscrepancy::query()
            ->where('type', 'cash_shortage')
            ->where('status', '!=', 'resolved')
            ->sum('amount_piasters');
        $openSurpluses = (int) FinancialDiscrepancy::query()
            ->where('type', 'cash_surplus')
            ->where('status', '!=', 'resolved')
            ->sum('amount_piasters');

        return [
            'driver_cash_ledger_piasters' => $ledgerDriverCash,
            'driver_cash_operational_piasters' => $operationalDriverCash,
            'driver_cash_diff_piasters' => $ledgerDriverCash - $operationalDriverCash,
            'is_driver_cash_matched' => $ledgerDriverCash === $operationalDriverCash,
            'open_shortages_piasters' => $openShortages,
            'open_surpluses_piasters' => $openSurpluses,
            'ledger_shortage_suspense_piasters' => $ledgerShortage,
            'ledger_surplus_suspense_piasters' => $ledgerSurplus,
            'trial_balance' => $this->trialBalance(),
        ];
    }
}
