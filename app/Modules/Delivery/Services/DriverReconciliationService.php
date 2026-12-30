<?php

namespace App\Modules\Delivery\Services;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverHandoffAllocation;
use App\Modules\Delivery\Models\DriverReconciliation;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use App\Services\Finance\LedgerService;
use App\Services\Finance\Money;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DriverReconciliationService
{
    public function __construct(
        private readonly LedgerService $ledgerService,
    ) {}

    public function recordAdjustment(
        DeliveryTransaction $transaction,
        User $admin,
        float $compensation,
        float $cashCollected,
        float $cashHandedOver,
        float $adjustmentAmount,
        string $reason
    ): DeliveryTransaction {
        return DB::transaction(function () use ($transaction, $admin, $compensation, $cashCollected, $cashHandedOver, $adjustmentAmount, $reason): DeliveryTransaction {
            $tx = DeliveryTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($tx->reconciliation_status === 'reconciled') {
                throw ValidationException::withMessages([
                    'transaction' => ['This delivery transaction is already reconciled and locked.'],
                ]);
            }

            $old = $tx->only(['driver_compensation', 'cash_collected', 'cash_handed_over', 'adjustment_amount']);
            $tx->update([
                'driver_compensation' => $compensation,
                'cash_collected' => $cashCollected,
                'cash_handed_over' => $cashHandedOver,
                'adjustment_amount' => $adjustmentAmount,
                'adjustment_reason' => $reason,
            ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'driver.delivery_transaction_adjusted',
                auditable: $tx,
                oldValues: $old,
                newValues: $tx->only(['driver_compensation', 'cash_collected', 'cash_handed_over', 'adjustment_amount']),
                reason: $reason,
                referenceId: $tx->public_id,
            );

            return $tx->fresh();
        });
    }

    /**
     * Confirm a physical cash handoff from driver to admin.
     * Supports exact, partial, shortage, and surplus handoffs with explicit collection allocations
     * and balanced double-entry ledger postings. Never deducts driver compensation from COD.
     *
     * @param  array<string, int>|null  $denominations
     */
    public function confirmCashHandoff(
        Driver $driver,
        User $admin,
        Carbon $periodStart,
        Carbon $periodEnd,
        ?int $actualReceivedPiasters = null,
        ?string $handoffType = null,
        ?string $notes = null,
        ?string $handoffCode = null,
        ?string $discrepancyReason = null,
        ?string $meetingLocation = null,
        ?array $denominations = null,
    ): DriverReconciliation {
        return DB::transaction(function () use (
            $driver,
            $admin,
            $periodStart,
            $periodEnd,
            $actualReceivedPiasters,
            $handoffType,
            $notes,
            $handoffCode,
            $discrepancyReason,
            $meetingLocation,
            $denominations
        ): DriverReconciliation {
            Driver::query()->whereKey($driver->id)->lockForUpdate()->firstOrFail();

            $pending = DeliveryTransaction::query()
                ->where('driver_id', $driver->id)
                ->where('handoff_status', '!=', 'settled')
                ->whereBetween('created_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pending->isEmpty()) {
                throw ValidationException::withMessages([
                    'transactions' => ['No unreconciled delivery transactions found for this driver in the selected period.'],
                ]);
            }

            $submittedBatch = null;
            if ($handoffCode !== null && trim($handoffCode) !== '') {
                $normalized = strtoupper(trim($handoffCode));
                $submittedBatch = DriverReconciliation::query()
                    ->where('driver_id', $driver->id)
                    ->where('status', 'submitted')
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                $matched = $submittedBatch !== null && (
                    ($submittedBatch->handoff_code !== null && strtoupper($submittedBatch->handoff_code) === $normalized)
                    || (is_string($submittedBatch->notes) && preg_match('/Handoff Code:\s*'.preg_quote($normalized, '/').'\b/i', $submittedBatch->notes))
                );

                if (! $matched) {
                    throw ValidationException::withMessages([
                        'handoff_code' => ['The entered handoff confirmation code does not match the driver’s active submission.'],
                    ]);
                }
            }

            $expectedPiasters = $pending->sum(fn (DeliveryTransaction $tx): int => $tx->outstandingPiasters());
            $actualPiasters = $actualReceivedPiasters ?? $expectedPiasters;

            if ($actualPiasters < 0) {
                throw ValidationException::withMessages([
                    'actual_received' => ['Actual received amount cannot be negative.'],
                ]);
            }

            $diffPiasters = $actualPiasters - $expectedPiasters;
            $resolvedType = $handoffType;
            if ($resolvedType === null || $resolvedType === '') {
                $resolvedType = match (true) {
                    $diffPiasters === 0 => 'exact',
                    $diffPiasters > 0 => 'surplus',
                    default => 'shortage',
                };
            } elseif ($resolvedType === 'exact' && $diffPiasters !== 0) {
                throw ValidationException::withMessages([
                    'handoff_type' => ['Cannot mark handoff as exact when actual received differs from expected COD.'],
                ]);
            } elseif ($resolvedType === 'surplus' && $diffPiasters <= 0) {
                throw ValidationException::withMessages([
                    'handoff_type' => ['Surplus handoff requires actual received to exceed expected COD.'],
                ]);
            } elseif (in_array($resolvedType, ['partial', 'shortage'], true) && $diffPiasters >= 0) {
                throw ValidationException::withMessages([
                    'handoff_type' => ['Partial or shortage handoff requires actual received to be less than expected COD.'],
                ]);
            }

            if ($resolvedType === 'shortage' && empty(trim((string) $discrepancyReason))) {
                throw ValidationException::withMessages([
                    'discrepancy_reason' => ['A reason is required when recording a cash shortage.'],
                ]);
            }

            // Allocate received cash across included collections (capped at expected outstanding per row)
            $remainingToAllocate = min($actualPiasters, $expectedPiasters);
            $allocations = [];
            $settledSuborderIds = [];

            foreach ($pending as $tx) {
                $rowOutstanding = $tx->outstandingPiasters();
                if ($rowOutstanding <= 0) {
                    continue;
                }

                $allocated = min($remainingToAllocate, $rowOutstanding);
                if ($allocated <= 0) {
                    continue;
                }

                $newHandedPiasters = Money::toPiasters($tx->cash_handed_over) + $allocated;
                $expectedCod = $tx->expected_cod_piasters ?? Money::toPiasters($tx->cash_collected);
                $isFullySettled = $newHandedPiasters >= $expectedCod;

                $tx->update([
                    'cash_handed_over' => Money::fromPiasters($newHandedPiasters),
                    'handoff_status' => $isFullySettled ? 'settled' : 'partial',
                ]);

                if ($isFullySettled && $tx->suborder_id !== null) {
                    $settledSuborderIds[] = (int) $tx->suborder_id;
                }

                $allocations[] = [
                    'tx_id' => $tx->id,
                    'allocated_piasters' => $allocated,
                ];
                $remainingToAllocate -= $allocated;
            }

            $totalComp = (float) $pending->sum('driver_compensation') + (float) $pending->sum('adjustment_amount');
            $totalCashCollected = (float) $pending->sum('cash_collected');
            $receiptRef = 'RCP-'.strtoupper(Str::random(8));
            $mergedNotes = trim(implode(' | ', array_filter([
                $submittedBatch?->notes,
                $notes,
                $discrepancyReason ? "Discrepancy Reason: {$discrepancyReason}" : null,
            ])));

            $batchData = [
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'total_compensation' => round($totalComp, 4),
                'total_cash_collected' => round($totalCashCollected, 4),
                'total_cash_handed_over' => Money::fromPiasters($actualPiasters),
                'net_balance' => round($totalComp - Money::toFloat(max(0, $expectedPiasters - $actualPiasters)), 4),
                'expected_amount_piasters' => $expectedPiasters,
                'actual_received_piasters' => $actualPiasters,
                'difference_piasters' => $diffPiasters,
                'status' => $resolvedType === 'partial' || $resolvedType === 'shortage' ? 'partially_reconciled' : 'completed',
                'handoff_type' => $resolvedType,
                'receipt_reference' => $receiptRef,
                'meeting_location' => $meetingLocation ?: $submittedBatch?->meeting_location,
                'denomination_json' => $denominations,
                'notes' => $mergedNotes ?: null,
                'reconciled_by' => $admin->id,
                'reconciled_at' => now(),
            ];

            if ($submittedBatch !== null) {
                $submittedBatch->update($batchData);
                $reconciliation = $submittedBatch->fresh();
            } else {
                $reconciliation = DriverReconciliation::create(array_merge([
                    'driver_id' => $driver->id,
                ], $batchData));

                // Close any outstanding submitted handoff batches for this driver if fully settled
                if ($resolvedType === 'exact' || $resolvedType === 'surplus') {
                    DriverReconciliation::query()
                        ->where('driver_id', $driver->id)
                        ->where('id', '!=', $reconciliation->id)
                        ->where('status', 'submitted')
                        ->update([
                            'status' => 'completed',
                            'reconciled_by' => $admin->id,
                            'reconciled_at' => now(),
                        ]);
                }
            }

            foreach ($allocations as $alloc) {
                DriverHandoffAllocation::create([
                    'driver_reconciliation_id' => $reconciliation->id,
                    'delivery_transaction_id' => $alloc['tx_id'],
                    'allocated_piasters' => $alloc['allocated_piasters'],
                ]);
            }

            // Record immutable double-entry ledger transaction
            $appliedToDriverCash = min($actualPiasters, $expectedPiasters);
            $ledgerLines = [];
            if ($actualPiasters > 0) {
                $ledgerLines[] = [
                    'account' => LedgerService::ACC_SHAABYATI_CASH_ON_HAND,
                    'direction' => 'debit',
                    'amount_piasters' => $actualPiasters,
                ];
            }
            if ($appliedToDriverCash > 0) {
                $ledgerLines[] = [
                    'account' => LedgerService::ACC_DRIVER_CASH_HELD,
                    'direction' => 'credit',
                    'amount_piasters' => $appliedToDriverCash,
                ];
            }
            if ($diffPiasters > 0) {
                $ledgerLines[] = [
                    'account' => LedgerService::ACC_CASH_SURPLUS_SUSPENSE,
                    'direction' => 'credit',
                    'amount_piasters' => $diffPiasters,
                ];
            }

            if (count($ledgerLines) >= 2) {
                $eventType = match ($resolvedType) {
                    'partial' => 'partial_handoff',
                    'shortage' => 'cash_shortage',
                    'surplus' => 'cash_surplus',
                    default => 'cash_received',
                };

                $this->ledgerService->post(
                    eventType: $eventType,
                    lines: $ledgerLines,
                    sourceType: DriverReconciliation::class,
                    sourceId: $reconciliation->id,
                    actor: $admin,
                    idempotencyKey: "handoff:{$reconciliation->id}",
                    metadata: [
                        'driver_id' => $driver->id,
                        'receipt_reference' => $receiptRef,
                        'handoff_type' => $resolvedType,
                        'expected_piasters' => $expectedPiasters,
                        'actual_piasters' => $actualPiasters,
                        'difference_piasters' => $diffPiasters,
                    ],
                );
            }

            // Record open discrepancies for shortage or surplus investigation
            if ($resolvedType === 'shortage' && $diffPiasters < 0) {
                FinancialDiscrepancy::create([
                    'type' => 'cash_shortage',
                    'source_type' => DriverReconciliation::class,
                    'source_id' => $reconciliation->id,
                    'amount_piasters' => abs($diffPiasters),
                    'status' => 'open',
                    'reason' => $discrepancyReason,
                    'reported_by' => $admin->id,
                ]);
            } elseif ($resolvedType === 'surplus' && $diffPiasters > 0) {
                FinancialDiscrepancy::create([
                    'type' => 'cash_surplus',
                    'source_type' => DriverReconciliation::class,
                    'source_id' => $reconciliation->id,
                    'amount_piasters' => $diffPiasters,
                    'status' => 'open',
                    'reason' => $discrepancyReason ?: $notes ?: 'Physical cash exceeded expected COD amount.',
                    'reported_by' => $admin->id,
                ]);
            }

            // Settled COD suborders now become eligible for the next weekly Thursday settlement run.
            // Per-handoff auto-settlement creation is intentionally disabled per weekly policy.

            AdminAuditService::log(
                admin: $admin,
                action: 'driver.reconciled',
                auditable: $driver,
                newValues: [
                    'reconciliation_id' => $reconciliation->public_id,
                    'receipt_reference' => $receiptRef,
                    'handoff_type' => $resolvedType,
                    'expected_piasters' => $expectedPiasters,
                    'actual_piasters' => $actualPiasters,
                    'difference_piasters' => $diffPiasters,
                ],
                reason: $discrepancyReason ?: $notes,
                referenceId: $reconciliation->public_id,
            );

            return $reconciliation->load('allocations');
        });
    }

    public function resolveDiscrepancy(
        FinancialDiscrepancy $discrepancy,
        User $admin,
        string $resolutionNotes
    ): FinancialDiscrepancy {
        return DB::transaction(function () use ($discrepancy, $admin, $resolutionNotes): FinancialDiscrepancy {
            $locked = FinancialDiscrepancy::query()->whereKey($discrepancy->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'resolved') {
                throw ValidationException::withMessages([
                    'discrepancy' => ['This discrepancy has already been resolved.'],
                ]);
            }

            $locked->update([
                'status' => 'resolved',
                'resolution_notes' => $resolutionNotes,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            if ($locked->type === 'cash_surplus' && $locked->amount_piasters > 0) {
                $this->ledgerService->post(
                    eventType: 'cash_surplus_resolved',
                    lines: [
                        [
                            'account' => LedgerService::ACC_CASH_SURPLUS_SUSPENSE,
                            'direction' => 'debit',
                            'amount_piasters' => (int) $locked->amount_piasters,
                        ],
                        [
                            'account' => LedgerService::ACC_SHAABYATI_CASH_ON_HAND,
                            'direction' => 'credit',
                            'amount_piasters' => (int) $locked->amount_piasters,
                        ],
                    ],
                    sourceType: FinancialDiscrepancy::class,
                    sourceId: $locked->id,
                    actor: $admin,
                    idempotencyKey: "discrepancy_resolved:{$locked->id}",
                    metadata: ['type' => $locked->type, 'resolution_notes' => $resolutionNotes],
                );
            } elseif ($locked->type === 'cash_shortage' && $locked->amount_piasters > 0) {
                $this->ledgerService->post(
                    eventType: 'cash_shortage_resolved',
                    lines: [
                        [
                            'account' => LedgerService::ACC_CASH_SHORTAGE_SUSPENSE,
                            'direction' => 'debit',
                            'amount_piasters' => (int) $locked->amount_piasters,
                        ],
                        [
                            'account' => LedgerService::ACC_DRIVER_CASH_HELD,
                            'direction' => 'credit',
                            'amount_piasters' => (int) $locked->amount_piasters,
                        ],
                    ],
                    sourceType: FinancialDiscrepancy::class,
                    sourceId: $locked->id,
                    actor: $admin,
                    idempotencyKey: "discrepancy_resolved:{$locked->id}",
                    metadata: ['type' => $locked->type, 'resolution_notes' => $resolutionNotes],
                );
            }

            AdminAuditService::log(
                admin: $admin,
                action: 'finance.discrepancy_resolved',
                auditable: $locked,
                newValues: ['status' => 'resolved', 'amount_piasters' => $locked->amount_piasters],
                reason: $resolutionNotes,
                referenceId: $locked->public_id,
            );

            return $locked->fresh();
        });
    }

    /**
     * Pay out a driver's accrued compensation separately from COD cash handoffs.
     *
     * @return array{amount_piasters: int, transactions_count: int, reference: string}
     */
    public function payDriverCompensation(
        Driver $driver,
        User $admin,
        string $payoutMethod = 'cash',
        ?string $reference = null,
        ?string $notes = null,
    ): array {
        return DB::transaction(function () use ($driver, $admin, $payoutMethod, $reference, $notes): array {
            Driver::query()->whereKey($driver->id)->lockForUpdate()->firstOrFail();

            $pending = DeliveryTransaction::query()
                ->where('driver_id', $driver->id)
                ->where('reconciliation_status', '!=', 'reconciled')
                ->lockForUpdate()
                ->get();

            $totalPiasters = $pending->sum(
                fn (DeliveryTransaction $tx): int => Money::toPiasters((float) $tx->driver_compensation + (float) $tx->adjustment_amount)
            );

            if ($totalPiasters <= 0) {
                throw ValidationException::withMessages([
                    'compensation' => ['No unpaid driver compensation is available to pay out.'],
                ]);
            }

            $payoutRef = ($reference !== null && trim($reference) !== '')
                ? trim($reference)
                : 'DPC-'.strtoupper(Str::random(8));

            $assetAccount = $payoutMethod === 'cash'
                ? LedgerService::ACC_SHAABYATI_CASH_ON_HAND
                : LedgerService::ACC_SHAABYATI_BANK;

            $this->ledgerService->post(
                eventType: 'driver_comp_paid',
                lines: [
                    [
                        'account' => LedgerService::ACC_DRIVER_PAYABLE,
                        'direction' => 'debit',
                        'amount_piasters' => $totalPiasters,
                    ],
                    [
                        'account' => $assetAccount,
                        'direction' => 'credit',
                        'amount_piasters' => $totalPiasters,
                    ],
                ],
                sourceType: Driver::class,
                sourceId: $driver->id,
                actor: $admin,
                idempotencyKey: "driver-comp-paid:{$driver->id}:{$payoutRef}",
                metadata: [
                    'driver_id' => $driver->id,
                    'payout_method' => $payoutMethod,
                    'payout_reference' => $payoutRef,
                    'transactions_count' => $pending->count(),
                    'notes' => $notes,
                ],
            );

            DeliveryTransaction::query()
                ->whereIn('id', $pending->pluck('id')->all())
                ->update([
                    'reconciliation_status' => 'reconciled',
                    'reconciled_by' => $admin->id,
                    'reconciled_at' => now(),
                ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'driver.compensation_paid',
                auditable: $driver,
                newValues: [
                    'payout_method' => $payoutMethod,
                    'payout_reference' => $payoutRef,
                    'amount_piasters' => $totalPiasters,
                    'transactions_count' => $pending->count(),
                ],
                reason: $notes,
                referenceId: $payoutRef,
            );

            return [
                'amount_piasters' => $totalPiasters,
                'transactions_count' => $pending->count(),
                'reference' => $payoutRef,
            ];
        });
    }
}
