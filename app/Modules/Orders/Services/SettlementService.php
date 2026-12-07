<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Settlement;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

        $grossSales = (float) $entries
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation])
            ->sum('gross_amount');

        $commissionFee = (float) $entries
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation, LedgerEntryType::CommissionReversal])
            ->sum('commission_amount');

        $refundAdjustments = (float) $entries
            ->where('entry_type', LedgerEntryType::RefundDebit)
            ->sum('net_merchant_amount');

        $netFromEntries = (float) $entries->sum('net_merchant_amount');
        $netPayout = round($netFromEntries + $manualAdjustments, 2);

        return [
            'merchant' => $merchant,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'entries' => $entries,
            'entries_count' => $entries->count(),
            'gross_sales' => round($grossSales, 2),
            'commission_fee' => round($commissionFee, 2),
            'refund_adjustments' => round($refundAdjustments, 2),
            'manual_adjustments' => round($manualAdjustments, 2),
            'net_payout' => $netPayout,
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

            $grossSales = (float) $entries
                ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation])
                ->sum('gross_amount');

            $commissionFee = (float) $entries
                ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation, LedgerEntryType::CommissionReversal])
                ->sum('commission_amount');

            $refundAdjustments = (float) $entries
                ->where('entry_type', LedgerEntryType::RefundDebit)
                ->sum('net_merchant_amount');

            $netPayout = round((float) $entries->sum('net_merchant_amount') + $manualAdjustments, 2);

            $settlement = Settlement::create([
                'merchant_id' => $merchant->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'gross_sales' => round($grossSales, 4),
                'commission_fee' => round($commissionFee, 4),
                'gateway_fee' => 0,
                'refund_adjustments' => round($refundAdjustments, 4),
                'manual_adjustments' => round($manualAdjustments, 4),
                'adjustment_notes' => $adjustmentNotes,
                'net_payout' => $netPayout,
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

            if (in_array($settlement->status, ['paid_manually', 'paid', 'reconciled', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot reject settlement in '{$settlement->status}' status."],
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

            if ($settlement->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => ['Settlement must be approved before recording manual payment.'],
                ]);
            }

            $settlement->update([
                'status' => 'paid_manually',
                'payout_reference' => $payoutReference,
                'processed_by' => $admin->id,
                'processed_at' => now(),
                'adjustment_notes' => $notes ?: $settlement->adjustment_notes,
            ]);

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

    private function eligibleEntriesQuery(Merchant $merchant, Carbon $periodStart, Carbon $periodEnd)
    {
        return MerchantFinancialLedger::query()
            ->where('merchant_id', $merchant->id)
            ->whereNull('settlement_id')
            ->whereBetween('created_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
            ->whereHas('suborder', fn ($sq) => $sq->whereIn('status', ['delivered', 'completed', 'refunded', 'disputed']))
            ->orderBy('id');
    }
}
