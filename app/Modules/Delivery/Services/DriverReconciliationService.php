<?php

namespace App\Modules\Delivery\Services;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverReconciliation;
use App\Services\Security\AdminAuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriverReconciliationService
{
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

    public function reconcileDriver(
        Driver $driver,
        User $admin,
        Carbon $periodStart,
        Carbon $periodEnd,
        ?string $notes = null
    ): DriverReconciliation {
        return DB::transaction(function () use ($driver, $admin, $periodStart, $periodEnd, $notes): DriverReconciliation {
            $pending = DeliveryTransaction::query()
                ->where('driver_id', $driver->id)
                ->where('reconciliation_status', '!=', 'reconciled')
                ->whereBetween('created_at', [$periodStart->copy()->startOfDay(), $periodEnd->copy()->endOfDay()])
                ->lockForUpdate()
                ->get();

            if ($pending->isEmpty()) {
                throw ValidationException::withMessages([
                    'transactions' => ['No unreconciled delivery transactions found for this driver in the selected period.'],
                ]);
            }

            $totalComp = (float) $pending->sum('driver_compensation') + (float) $pending->sum('adjustment_amount');
            $totalCashCollected = (float) $pending->sum('cash_collected');
            $totalCashHandedOver = (float) $pending->sum('cash_handed_over');
            $netBalance = round($totalComp - ($totalCashCollected - $totalCashHandedOver), 2);

            $reconciliation = DriverReconciliation::create([
                'driver_id' => $driver->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'total_compensation' => round($totalComp, 4),
                'total_cash_collected' => round($totalCashCollected, 4),
                'total_cash_handed_over' => round($totalCashHandedOver, 4),
                'net_balance' => $netBalance,
                'status' => 'completed',
                'notes' => $notes,
                'reconciled_by' => $admin->id,
                'reconciled_at' => now(),
            ]);

            DeliveryTransaction::query()
                ->whereIn('id', $pending->pluck('id')->all())
                ->update([
                    'reconciliation_status' => 'reconciled',
                    'reconciled_by' => $admin->id,
                    'reconciled_at' => now(),
                ]);

            AdminAuditService::log(
                admin: $admin,
                action: 'driver.reconciled',
                auditable: $driver,
                newValues: [
                    'reconciliation_id' => $reconciliation->public_id,
                    'transactions_count' => $pending->count(),
                    'net_balance' => $netBalance,
                ],
                reason: $notes,
                referenceId: $reconciliation->public_id,
            );

            return $reconciliation;
        });
    }
}
