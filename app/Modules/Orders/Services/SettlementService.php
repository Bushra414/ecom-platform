<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Models\SettlementPayoutAttempt;
use App\Notifications\SettlementLifecycleNotification;
use App\Services\Finance\LedgerService;
use App\Services\Finance\Money;
use App\Services\Security\AdminAuditService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    /**
     * Preview eligible unsettled ledger entries for a merchant in a date range.
     *
     * @return array<string, mixed>
     */
    public function preview(Merchant $merchant, Carbon $periodStart, Carbon $periodEnd, float $manualAdjustments = 0.0): array
    {
        $entries = $this->eligibleEntriesQuery($merchant, $periodStart, $periodEnd)->get();
        $summary = $this->summarizeEntries($entries, $manualAdjustments);

        return [
            'merchant' => $merchant,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'entries' => $entries,
            'entries_count' => $entries->count(),
            'gross_sales' => $summary['gross_sales'],
            'commission_fee' => $summary['commission_fee'],
            'refund_adjustments' => $summary['refund_adjustments'],
            'manual_adjustments' => round($manualAdjustments, 2),
            'net_payout' => $summary['net_payout'],
        ];
    }

    /**
     * Generate a draft settlement batch, atomically claiming eligible unsettled ledger rows
     * to prevent duplicate settlement.
     */
    public function createBatch(
        Merchant $merchant,
        Carbon $periodStart,
        Carbon $periodEnd,
        User $admin,
        float $manualAdjustments = 0.0,
        ?string $adjustmentNotes = null,
        string $initialStatus = 'pending_approval',
    ): Settlement {
        if (! in_array($initialStatus, ['draft', 'pending_approval'], true)) {
            $initialStatus = 'pending_approval';
        }

        return DB::transaction(function () use ($merchant, $periodStart, $periodEnd, $admin, $manualAdjustments, $adjustmentNotes, $initialStatus): Settlement {
            /** @var Collection<int, MerchantFinancialLedger> $entries */
            $entries = $this->eligibleEntriesQuery($merchant, $periodStart, $periodEnd)
                ->lockForUpdate()
                ->get();

            if ($entries->isEmpty()) {
                throw ValidationException::withMessages([
                    'period' => ['No unsettled eligible financial ledger entries found for this merchant and period.'],
                ]);
            }

            $summary = $this->summarizeEntries($entries, $manualAdjustments);

            $settlement = Settlement::create([
                'merchant_id' => $merchant->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'gross_sales' => $summary['gross_sales'],
                'commission_fee' => $summary['commission_fee'],
                'gateway_fee' => 0,
                'refund_adjustments' => $summary['refund_adjustments'],
                'manual_adjustments' => round($manualAdjustments, 4),
                'adjustment_notes' => $adjustmentNotes,
                'net_payout' => $summary['net_payout'],
                'status' => $initialStatus,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            MerchantFinancialLedger::query()
                ->whereIn('id', $entries->pluck('id')->all())
                ->whereNull('settlement_id')
                ->update(['settlement_id' => $settlement->id]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.created',
                auditable: $settlement,
                newValues: [
                    'batch_number' => $settlement->batch_number,
                    'status' => $settlement->status,
                    'net_payout' => $settlement->net_payout,
                    'entries_count' => $entries->count(),
                ],
                reason: $adjustmentNotes,
                referenceId: $settlement->batch_number,
            );

            return $settlement->fresh(['merchant', 'ledgerEntries']);
        });
    }

    /**
     * Generate idempotent weekly merchant settlement batches for the completed
     * Friday 00:00:00 -> Wednesday 23:59:59 Africa/Cairo period.
     *
     * @return array{period: array<string, mixed>, generated: Collection<int, Settlement>, skipped_count: int, deferred_count: int}
     */
    public function generateWeeklyBatches(?Carbon $referenceDate = null, ?User $actor = null): array
    {
        $schedule = app(SettlementScheduleService::class);
        $period = $schedule->computePreviousWeeklyPeriod($referenceDate);

        $eligibleMerchantIds = MerchantFinancialLedger::query()
            ->whereNull('settlement_id')
            ->whereBetween('created_at', [$period['period_start_utc'], $period['period_end_utc']])
            ->whereHas('suborder', fn ($sq) => $this->applySuborderEligibility($sq))
            ->distinct()
            ->pluck('merchant_id');

        $generated = collect();
        $skipped = 0;
        $deferred = 0;

        foreach ($eligibleMerchantIds as $merchantId) {
            $merchant = Merchant::query()->find($merchantId);
            if ($merchant === null) {
                continue;
            }

            $method = $merchant->preferred_payout_method ?: 'cash';
            $isSuspended = $schedule->isMethodSuspended($method);
            $scheduledFor = $isSuspended
                ? $schedule->resolveNextWorkingPayoutDate($period['nominal_payout_date']->copy()->addDay())
                : $period['scheduled_for'];

            try {
                $batch = DB::transaction(function () use ($merchant, $period, $method, $scheduledFor, $isSuspended, $actor): ?Settlement {
                    Merchant::query()->whereKey($merchant->id)->lockForUpdate()->firstOrFail();

                    $alreadyExists = Settlement::query()
                        ->where('merchant_id', $merchant->id)
                        ->where('period_key', $period['period_key'])
                        ->exists();

                    if ($alreadyExists) {
                        return null;
                    }

                    $entries = $this->eligibleEntriesQuery(
                        $merchant,
                        $period['period_start_cairo'],
                        $period['period_end_cairo'],
                    )->lockForUpdate()->get();

                    if ($entries->isEmpty()) {
                        return null;
                    }

                    $summary = $this->summarizeEntries($entries);
                    $settlement = Settlement::create([
                        'merchant_id' => $merchant->id,
                        'period_key' => $period['period_key'],
                        'period_start' => $period['period_start_cairo']->toDateString(),
                        'period_end' => $period['period_end_cairo']->toDateString(),
                        'scheduled_for' => $scheduledFor->toDateString(),
                        'gross_sales' => $summary['gross_sales'],
                        'commission_fee' => $summary['commission_fee'],
                        'gateway_fee' => 0,
                        'refund_adjustments' => $summary['refund_adjustments'],
                        'manual_adjustments' => 0,
                        'adjustment_notes' => $isSuspended
                            ? 'Weekly settlement generated; payout deferred due to active payment suspension.'
                            : 'Weekly settlement generated for completed Cairo Fri-Wed period.',
                        'net_payout' => $summary['net_payout'],
                        'status' => 'pending_approval',
                        'payout_method' => $method,
                        'payout_destination_snapshot' => $merchant->maskedPayoutDestination(),
                        'processed_by' => $actor?->id,
                        'processed_at' => now(),
                    ]);

                    MerchantFinancialLedger::query()
                        ->whereIn('id', $entries->pluck('id')->all())
                        ->whereNull('settlement_id')
                        ->update(['settlement_id' => $settlement->id]);

                    if ($actor !== null) {
                        AdminAuditService::log(
                            admin: $actor,
                            action: 'settlement.weekly_generated',
                            auditable: $settlement,
                            newValues: [
                                'period_key' => $period['period_key'],
                                'scheduled_for' => $scheduledFor->toDateString(),
                                'net_payout' => $settlement->net_payout,
                                'payout_method' => $method,
                                'entries_count' => $entries->count(),
                            ],
                            referenceId: $settlement->batch_number,
                        );
                    }

                    return $settlement->fresh(['merchant', 'ledgerEntries']);
                });
            } catch (UniqueConstraintViolationException) {
                $skipped++;

                continue;
            }

            if ($batch === null) {
                $skipped++;

                continue;
            }

            if ($isSuspended) {
                $deferred++;
            }

            $generated->push($batch);
            $this->notifyMerchantUsers(
                $merchant,
                $batch,
                $isSuspended ? 'deferred' : 'generated',
                $isSuspended ? 'Active payout service suspension' : null,
            );
        }

        return [
            'period' => $period,
            'generated' => $generated,
            'skipped_count' => $skipped,
            'deferred_count' => $deferred,
        ];
    }

    /**
     * Hold a settlement pending review/dispute without releasing its claimed ledger entries.
     */
    public function hold(Settlement $settlement, User $admin, string $reason): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin, $reason): Settlement {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['paid', 'paid_manually', 'reconciled', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot hold settlement in '{$locked->status}' status."],
                ]);
            }

            $old = $locked->status;
            $locked->update([
                'status' => 'on_hold',
                'held_reason' => $reason,
                'held_by' => $admin->id,
                'held_at' => now(),
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.held',
                auditable: $locked,
                oldValues: ['status' => $old],
                newValues: ['status' => 'on_hold', 'held_reason' => $reason],
                reason: $reason,
                referenceId: $locked->batch_number,
            );

            $fresh = $locked->fresh(['merchant']);
            if ($fresh->merchant !== null) {
                $this->notifyMerchantUsers($fresh->merchant, $fresh, 'held', $reason);
            }

            return $fresh;
        });
    }

    /**
     * Release an active hold back to approved status.
     */
    public function releaseHold(Settlement $settlement, User $admin, ?string $notes = null): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin, $notes): Settlement {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'on_hold') {
                throw ValidationException::withMessages([
                    'status' => ['Only held settlements can be released.'],
                ]);
            }

            $locked->update([
                'status' => 'approved',
                'held_reason' => null,
                'held_by' => null,
                'held_at' => null,
                'approved_by' => $locked->approved_by ?? $admin->id,
                'approved_at' => $locked->approved_at ?? now(),
                'adjustment_notes' => $notes ?: $locked->adjustment_notes,
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.hold_released',
                auditable: $locked,
                oldValues: ['status' => 'on_hold'],
                newValues: ['status' => 'approved'],
                reason: $notes,
                referenceId: $locked->batch_number,
            );

            return $locked->fresh();
        });
    }

    /**
     * Record a failed payout attempt while preserving claimed ledger entries and payable balance.
     */
    public function markFailed(
        Settlement $settlement,
        User $admin,
        string $reason,
        ?string $payoutMethod = null,
        ?string $reference = null,
    ): Settlement {
        return DB::transaction(function () use ($settlement, $admin, $reason, $payoutMethod, $reference): Settlement {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['paid', 'paid_manually', 'reconciled', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot mark settlement failed in '{$locked->status}' status."],
                ]);
            }

            $old = $locked->status;
            $attemptNumber = ((int) $locked->attempt_count) + 1;
            $method = $payoutMethod ?: ($locked->payout_method ?: 'cash');

            SettlementPayoutAttempt::create([
                'settlement_id' => $locked->id,
                'attempt_number' => $attemptNumber,
                'payout_method' => $method,
                'amount_piasters' => max(0, Money::toPiasters($locked->net_payout)),
                'status' => 'failed',
                'payout_reference' => $reference,
                'failure_reason' => $reason,
                'attempted_by' => $admin->id,
                'attempted_at' => now(),
            ]);

            $locked->update([
                'status' => 'failed',
                'payout_method' => $method,
                'failure_reason' => $reason,
                'attempt_count' => $attemptNumber,
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.payout_failed',
                auditable: $locked,
                oldValues: ['status' => $old],
                newValues: ['status' => 'failed', 'attempt_count' => $attemptNumber, 'payout_method' => $method],
                reason: $reason,
                referenceId: $locked->batch_number,
            );

            $fresh = $locked->fresh(['merchant', 'payoutAttempts']);
            if ($fresh->merchant !== null) {
                $this->notifyMerchantUsers($fresh->merchant, $fresh, 'failed', $reason);
            }

            return $fresh;
        });
    }

    /**
     * One-click merchant cash handout: approves (if needed), records a paid payout attempt,
     * marks paid & reconciled, and posts balanced double-entry ledger entries.
     */
    public function confirmCashHandout(
        Settlement $settlement,
        User $admin,
        string $payoutMethod = 'cash',
        ?string $reference = null,
        ?string $notes = null,
    ): Settlement {
        return DB::transaction(function () use ($settlement, $admin, $payoutMethod, $reference, $notes): Settlement {
            $settlement = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($settlement->status, ['draft', 'pending', 'pending_approval', 'approved', 'failed'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot confirm cash handout in '{$settlement->status}' status."],
                ]);
            }

            if (app(SettlementScheduleService::class)->isMethodSuspended($payoutMethod)) {
                throw ValidationException::withMessages([
                    'payout_method' => ["Payout method '{$payoutMethod}' is currently suspended."],
                ]);
            }

            $old = $settlement->status;
            $attemptNumber = ((int) $settlement->attempt_count) + 1;
            $finalRef = ($reference !== null && trim($reference) !== '')
                ? trim($reference)
                : ($settlement->payout_reference ?: 'MCH-'.strtoupper(Str::random(6)));

            SettlementPayoutAttempt::create([
                'settlement_id' => $settlement->id,
                'attempt_number' => $attemptNumber,
                'payout_method' => $payoutMethod,
                'amount_piasters' => max(0, Money::toPiasters($settlement->net_payout)),
                'status' => 'paid',
                'payout_reference' => $finalRef,
                'attempted_by' => $admin->id,
                'attempted_at' => now(),
            ]);

            $settlement->update([
                'status' => 'reconciled',
                'payout_method' => $payoutMethod,
                'payout_reference' => $finalRef,
                'failure_reason' => null,
                'attempt_count' => $attemptNumber,
                'approved_by' => $settlement->approved_by ?? $admin->id,
                'approved_at' => $settlement->approved_at ?? now(),
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'reconciled_by' => $admin->id,
                'reconciled_at' => now(),
                'adjustment_notes' => $notes ?: $settlement->adjustment_notes,
            ]);

            $payoutPiasters = Money::toPiasters($settlement->net_payout);
            if ($payoutPiasters > 0) {
                $assetAccount = $payoutMethod === 'cash'
                    ? LedgerService::ACC_SHAABYATI_CASH_ON_HAND
                    : LedgerService::ACC_SHAABYATI_BANK;

                app(LedgerService::class)->post(
                    eventType: 'merchant_payout_confirmed',
                    lines: [
                        [
                            'account' => LedgerService::ACC_MERCHANT_PAYABLE,
                            'direction' => 'debit',
                            'amount_piasters' => $payoutPiasters,
                        ],
                        [
                            'account' => $assetAccount,
                            'direction' => 'credit',
                            'amount_piasters' => $payoutPiasters,
                        ],
                    ],
                    sourceType: Settlement::class,
                    sourceId: $settlement->id,
                    actor: $admin,
                    idempotencyKey: "merchant_payout:{$settlement->id}",
                    metadata: [
                        'batch_number' => $settlement->batch_number,
                        'payout_method' => $payoutMethod,
                        'payout_reference' => $finalRef,
                    ],
                );
            }

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.cash_handout_confirmed',
                auditable: $settlement,
                oldValues: ['status' => $old],
                newValues: [
                    'status' => 'reconciled',
                    'payout_method' => $payoutMethod,
                    'payout_reference' => $finalRef,
                    'attempt_count' => $attemptNumber,
                ],
                reason: $notes,
                referenceId: $settlement->batch_number,
            );

            $fresh = $settlement->fresh(['merchant', 'payoutAttempts']);
            if ($fresh->merchant !== null) {
                $this->notifyMerchantUsers($fresh->merchant, $fresh, 'paid');
            }

            return $fresh;
        });
    }

    public function approve(Settlement $settlement, User $admin): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin): Settlement {
            $settlement = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($settlement->status, ['draft', 'pending', 'pending_approval'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot approve settlement in '{$settlement->status}' status."],
                ]);
            }

            $old = $settlement->status;
            $settlement->update([
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.approved',
                auditable: $settlement,
                oldValues: ['status' => $old],
                newValues: ['status' => 'approved'],
                referenceId: $settlement->batch_number,
            );

            return $settlement->fresh();
        });
    }

    public function reject(Settlement $settlement, User $admin, string $reason): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin, $reason): Settlement {
            $settlement = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (in_array($settlement->status, ['paid_manually', 'paid', 'reconciled', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot reject settlement in '{$settlement->status}' status."],
                ]);
            }

            if ($settlement->status === 'failed' && $settlement->payoutAttempts()->exists()) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot reject a failed settlement with recorded payout attempts; retry or resolve manually.'],
                ]);
            }

            $old = $settlement->status;
            $settlement->update([
                'status' => 'rejected',
                'rejected_by' => $admin->id,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            // Release ledger entries so they can be included in a future valid batch
            MerchantFinancialLedger::query()
                ->where('settlement_id', $settlement->id)
                ->update(['settlement_id' => null]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.rejected',
                auditable: $settlement,
                oldValues: ['status' => $old],
                newValues: ['status' => 'rejected'],
                reason: $reason,
                referenceId: $settlement->batch_number,
            );

            return $settlement->fresh();
        });
    }

    public function recordManualPayment(Settlement $settlement, User $admin, string $payoutReference, ?string $notes = null): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin, $payoutReference, $notes): Settlement {
            $settlement = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($settlement->status, ['approved', 'failed'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Settlement must be approved or failed before recording manual payment.'],
                ]);
            }

            if (app(SettlementScheduleService::class)->isMethodSuspended('bank_transfer')) {
                throw ValidationException::withMessages([
                    'payout_method' => ['Bank transfer payouts are currently suspended due to an active outage.'],
                ]);
            }

            $settlement->update([
                'status' => 'paid_manually',
                'payout_reference' => $payoutReference,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'adjustment_notes' => $notes ?: $settlement->adjustment_notes,
            ]);

            $payoutPiasters = Money::toPiasters($settlement->net_payout);
            if ($payoutPiasters > 0) {
                app(LedgerService::class)->post(
                    eventType: 'merchant_payout_confirmed',
                    lines: [
                        [
                            'account' => LedgerService::ACC_MERCHANT_PAYABLE,
                            'direction' => 'debit',
                            'amount_piasters' => $payoutPiasters,
                        ],
                        [
                            'account' => LedgerService::ACC_SHAABYATI_BANK,
                            'direction' => 'credit',
                            'amount_piasters' => $payoutPiasters,
                        ],
                    ],
                    sourceType: Settlement::class,
                    sourceId: $settlement->id,
                    actor: $admin,
                    idempotencyKey: "merchant_payout:{$settlement->id}",
                    metadata: [
                        'batch_number' => $settlement->batch_number,
                        'payout_method' => 'bank_transfer',
                        'payout_reference' => $payoutReference,
                    ],
                );
            }

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.paid_manually',
                auditable: $settlement,
                oldValues: ['status' => 'approved'],
                newValues: ['status' => 'paid_manually', 'payout_reference' => $payoutReference],
                reason: $notes,
                referenceId: $settlement->batch_number,
            );

            return $settlement->fresh();
        });
    }

    public function reconcile(Settlement $settlement, User $admin, ?string $notes = null): Settlement
    {
        return DB::transaction(function () use ($settlement, $admin, $notes): Settlement {
            $settlement = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! in_array($settlement->status, ['paid_manually', 'paid'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Only manually paid settlements can be marked reconciled.'],
                ]);
            }

            $old = $settlement->status;
            $settlement->update([
                'status' => 'reconciled',
                'reconciled_by' => $admin->id,
                'reconciled_at' => now(),
                'adjustment_notes' => $notes ?: $settlement->adjustment_notes,
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'settlement.reconciled',
                auditable: $settlement,
                oldValues: ['status' => $old],
                newValues: ['status' => 'reconciled'],
                reason: $notes,
                referenceId: $settlement->batch_number,
            );

            return $settlement->fresh();
        });
    }

    /**
     * Summarize merchant ledger entries in integer piasters to avoid float drift.
     *
     * @param  Collection<int, MerchantFinancialLedger>  $entries
     * @return array{gross_sales: float, commission_fee: float, refund_adjustments: float, net_payout: float}
     */
    private function summarizeEntries(Collection $entries, float $manualAdjustments = 0.0): array
    {
        $grossPiasters = $entries
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation])
            ->sum(fn (MerchantFinancialLedger $e): int => Money::toPiasters($e->gross_amount));

        $commissionPiasters = $entries
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation, LedgerEntryType::CommissionReversal])
            ->sum(fn (MerchantFinancialLedger $e): int => Money::toPiasters($e->commission_amount));

        $refundPiasters = $entries
            ->where('entry_type', LedgerEntryType::RefundDebit)
            ->sum(fn (MerchantFinancialLedger $e): int => Money::toPiasters($e->net_merchant_amount));

        $netPiasters = $entries->sum(function (MerchantFinancialLedger $e): int {
            // Store-pickup (cash_in_store) orders are collected directly by the merchant, so they owe commission instead of being paid out.
            if (in_array($e->entry_type, [LedgerEntryType::CommissionObligation, LedgerEntryType::CommissionReversal], true)) {
                return -Money::toPiasters($e->commission_amount);
            }

            return Money::toPiasters($e->net_merchant_amount);
        }) + Money::toPiasters($manualAdjustments);

        return [
            'gross_sales' => Money::toFloat($grossPiasters),
            'commission_fee' => Money::toFloat($commissionPiasters),
            'refund_adjustments' => Money::toFloat($refundPiasters),
            'net_payout' => Money::toFloat($netPiasters),
        ];
    }

    private function eligibleEntriesQuery(Merchant $merchant, Carbon $periodStart, Carbon $periodEnd)
    {
        $tz = app(SettlementScheduleService::class)->timezone();
        $startUtc = $periodStart->copy()->setTimezone($tz)->startOfDay()->utc();
        $endUtc = $periodEnd->copy()->setTimezone($tz)->endOfDay()->utc();

        return MerchantFinancialLedger::query()
            ->where('merchant_id', $merchant->id)
            ->whereNull('settlement_id')
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->whereHas('suborder', fn ($sq) => $this->applySuborderEligibility($sq))
            ->orderBy('id');
    }

    /**
     * Exclude disputed suborders and require courier COD suborders to have settled driver handoffs.
     */
    private function applySuborderEligibility($suborderQuery)
    {
        return $suborderQuery
            ->whereIn('status', ['delivered', 'completed', 'refunded'])
            ->where(function ($q): void {
                // Non-courier orders (pickup) and non-COD online orders do not require courier COD handoff.
                $q->where('fulfillment_type', '!=', 'courier_delivery')
                    ->orWhereHas('order', fn ($oq) => $oq->where('payment_method', '!=', 'cash_on_delivery'))
                    // Courier COD orders become eligible ONLY once admin confirms full physical cash handoff for the parent order.
                    ->orWhereExists(function ($sub): void {
                        $sub->select(DB::raw(1))
                            ->from('delivery_transactions')
                            ->where(function ($match): void {
                                $match->whereColumn('delivery_transactions.order_id', 'suborders.order_id')
                                    ->orWhereColumn('delivery_transactions.suborder_id', 'suborders.id');
                            })
                            ->where('delivery_transactions.handoff_status', 'settled');
                    });
            });
    }

    private function notifyMerchantUsers(Merchant $merchant, Settlement $settlement, string $event, ?string $note = null): void
    {
        $merchant->users()
            ->wherePivot('status', 'active')
            ->get()
            ->each(fn (User $user) => $user->notify(new SettlementLifecycleNotification($settlement, $event, $note)));
    }
}
