<?php

namespace App\Modules\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverReconciliation;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use App\Services\Finance\Money;
use App\Services\Settings\PlatformSettingsService;
use App\Support\Traits\PaginationMeta;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DriverFinanceController extends Controller
{
    use PaginationMeta;

    /**
     * Server-computed driver earnings & cash balance overview.
     */
    public function earnings(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);

        $todayStart = Carbon::today();
        $weekStart = Carbon::now()->subDays(7);
        $monthStart = Carbon::now()->subDays(30);

        $baseTx = DeliveryTransaction::query()->where('driver_id', $driver->id);

        $earningsToday = (float) (clone $baseTx)->where('created_at', '>=', $todayStart)->sum('driver_compensation');
        $earningsWeek = (float) (clone $baseTx)->where('created_at', '>=', $weekStart)->sum('driver_compensation');
        $earningsMonth = (float) (clone $baseTx)->where('created_at', '>=', $monthStart)->sum('driver_compensation');

        $pendingComp = (float) (clone $baseTx)
            ->where('reconciliation_status', '!=', 'reconciled')
            ->selectRaw('COALESCE(SUM(driver_compensation + adjustment_amount), 0) as total')
            ->value('total');
        $paidComp = (float) (clone $baseTx)
            ->where('reconciliation_status', 'reconciled')
            ->selectRaw('COALESCE(SUM(driver_compensation + adjustment_amount), 0) as total')
            ->value('total');

        $cashCollectedTotal = (float) (clone $baseTx)
            ->where('handoff_status', '!=', 'settled')
            ->sum('cash_collected');
        $cashHandedOverTotal = (float) (clone $baseTx)
            ->where('handoff_status', '!=', 'settled')
            ->sum('cash_handed_over');
        $cashHeld = max(0.0, round($cashCollectedTotal - $cashHandedOverTotal, 2));

        $completedDeliveries = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->where('status', 'delivered')
            ->count();

        $pendingSubmission = DriverReconciliation::query()
            ->where('driver_id', $driver->id)
            ->where('status', 'submitted')
            ->latest('id')
            ->first();

        $openDiscrepanciesCount = FinancialDiscrepancy::query()
            ->where('source_type', DriverReconciliation::class)
            ->whereIn('source_id', DriverReconciliation::query()->select('id')->where('driver_id', $driver->id))
            ->where('status', '!=', 'resolved')
            ->count();

        $holdingLimit = app(PlatformSettingsService::class)->getFloat('driver.max_cash_holding_limit', 5000.00);

        return response()->json([
            'data' => [
                'currency' => 'EGP',
                'is_read_only' => true,
                'earnings_today' => round($earningsToday, 2),
                'earnings_7d' => round($earningsWeek, 2),
                'earnings_30d' => round($earningsMonth, 2),
                'pending_compensation' => round($pendingComp, 2),
                'paid_compensation' => round($paidComp, 2),
                'cash_collected_total' => round($cashCollectedTotal, 2),
                'cash_handed_over_total' => round($cashHandedOverTotal, 2),
                'outstanding_cash_held' => $cashHeld,
                'max_cash_holding_limit' => $holdingLimit,
                'exceeds_holding_limit' => $cashHeld > $holdingLimit,
                'open_discrepancies_count' => $openDiscrepanciesCount,
                'completed_deliveries' => $completedDeliveries,
                'active_handoff_submission' => $pendingSubmission ? $this->serializeReconciliation($pendingSubmission) : null,
            ],
        ]);
    }

    /**
     * Paginated delivery transactions for the authenticated driver.
     */
    public function transactions(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);

        $paginator = DeliveryTransaction::query()
            ->where('driver_id', $driver->id)
            ->with('suborder')
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => collect($paginator->items())->map(fn (DeliveryTransaction $tx): array => [
                'id' => $tx->public_id,
                'suborder_number' => $tx->suborder?->suborder_number,
                'driver_compensation' => (float) $tx->driver_compensation,
                'cash_collected' => (float) $tx->cash_collected,
                'cash_handed_over' => (float) $tx->cash_handed_over,
                'adjustment_amount' => (float) $tx->adjustment_amount,
                'reconciliation_status' => $tx->reconciliation_status,
                'created_at' => $tx->created_at?->toIso8601String(),
            ])->values()->all(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    /**
     * List driver reconciliation history and handoff submissions.
     */
    public function reconciliations(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);

        $items = DriverReconciliation::query()
            ->where('driver_id', $driver->id)
            ->latest('id')
            ->get()
            ->map(fn (DriverReconciliation $rec): array => $this->serializeReconciliation($rec))
            ->values()
            ->all();

        return response()->json(['data' => $items]);
    }

    /**
     * Initiate a cash handoff submission with a server-generated confirmation code for admin/cashier verification.
     */
    public function submitReconciliation(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorize('update', $driver);

        $validated = $request->validate([
            'meeting_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $rec = DB::transaction(function () use ($driver, $validated): DriverReconciliation {
            Driver::query()->whereKey($driver->id)->lockForUpdate()->firstOrFail();

            $hasPending = DriverReconciliation::query()
                ->where('driver_id', $driver->id)
                ->where('status', 'submitted')
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'reconciliation' => ['You already have a pending cash handoff awaiting admin confirmation.'],
                ]);
            }

            $pendingTxs = DeliveryTransaction::query()
                ->where('driver_id', $driver->id)
                ->where('handoff_status', '!=', 'settled')
                ->lockForUpdate()
                ->get();

            if ($pendingTxs->isEmpty()) {
                throw ValidationException::withMessages([
                    'reconciliation' => ['No unreconciled delivery transactions are pending handoff.'],
                ]);
            }

            $totalComp = (float) $pendingTxs->sum('driver_compensation') + (float) $pendingTxs->sum('adjustment_amount');
            $totalCashCollected = (float) $pendingTxs->sum('cash_collected');
            $totalCashHandedOver = (float) $pendingTxs->sum('cash_handed_over');
            $expectedPiasters = $pendingTxs->sum(fn (DeliveryTransaction $tx): int => $tx->outstandingPiasters());
            $outstandingCash = Money::toFloat($expectedPiasters);

            if ($expectedPiasters <= 0 && $totalComp <= 0) {
                throw ValidationException::withMessages([
                    'reconciliation' => ['Outstanding cash and pending balance are both zero.'],
                ]);
            }

            $handoffCode = 'HND-'.strtoupper(Str::random(6));
            $notes = "Handoff Code: {$handoffCode}";
            if (! empty($validated['notes'])) {
                $notes .= ' | '.$validated['notes'];
            }

            $periodStart = ($pendingTxs->min('created_at') ?? now())->toDateString();
            $periodEnd = ($pendingTxs->max('created_at') ?? now())->toDateString();

            return DriverReconciliation::create([
                'driver_id' => $driver->id,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'total_compensation' => round($totalComp, 4),
                'total_cash_collected' => round($totalCashCollected, 4),
                'total_cash_handed_over' => round($totalCashHandedOver, 4),
                'net_balance' => round($totalComp - $outstandingCash, 4),
                'expected_amount_piasters' => $expectedPiasters,
                'status' => 'submitted',
                'handoff_code' => $handoffCode,
                'meeting_location' => $validated['meeting_location'] ?? null,
                'notes' => $notes,
                'reconciled_by' => null,
                'reconciled_at' => null,
            ]);
        });

        return response()->json([
            'data' => $this->serializeReconciliation($rec),
            'message' => 'Cash handoff submitted. Present confirmation code to admin.',
        ], 201);
    }

    /**
     * Return a detailed handoff receipt scoped strictly to the owning driver.
     */
    public function receipt(DriverReconciliation $reconciliation, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        if ($reconciliation->driver_id !== $driver->id) {
            abort(403);
        }

        $reconciliation->load(['allocations.transaction.suborder', 'reconciler']);

        return response()->json([
            'data' => array_merge(
                $this->serializeReconciliation($reconciliation),
                [
                    'receipt_reference' => $reconciliation->receipt_reference,
                    'handoff_type' => $reconciliation->handoff_type,
                    'meeting_location' => $reconciliation->meeting_location,
                    'expected_amount' => $reconciliation->expected_amount_piasters !== null
                        ? Money::toFloat($reconciliation->expected_amount_piasters)
                        : (float) $reconciliation->total_cash_collected,
                    'actual_received' => $reconciliation->actual_received_piasters !== null
                        ? Money::toFloat($reconciliation->actual_received_piasters)
                        : (float) $reconciliation->total_cash_handed_over,
                    'difference' => $reconciliation->difference_piasters !== null
                        ? Money::toFloat($reconciliation->difference_piasters)
                        : 0.0,
                    'reconciled_by_name' => $reconciliation->reconciler
                        ? trim(($reconciliation->reconciler->first_name ?? '').' '.($reconciliation->reconciler->last_name ?? ''))
                        : null,
                    'allocations' => $reconciliation->allocations->map(fn ($alloc): array => [
                        'suborder_number' => $alloc->transaction?->suborder?->suborder_number,
                        'allocated_amount' => Money::toFloat($alloc->allocated_piasters),
                    ])->values()->all(),
                ]
            ),
        ]);
    }

    private function requireDriver(Request $request): Driver
    {
        return $request->user()->driver()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeReconciliation(DriverReconciliation $rec): array
    {
        $handoffCode = $rec->handoff_code;
        if (empty($handoffCode) && is_string($rec->notes) && preg_match('/Handoff Code:\s*(HND-[A-Z0-9]+)/i', $rec->notes, $m)) {
            $handoffCode = strtoupper($m[1]);
        }

        return [
            'id' => $rec->public_id,
            'period_start' => $rec->period_start?->toDateString(),
            'period_end' => $rec->period_end?->toDateString(),
            'total_compensation' => (float) $rec->total_compensation,
            'total_cash_collected' => (float) $rec->total_cash_collected,
            'total_cash_handed_over' => (float) $rec->total_cash_handed_over,
            'handoff_type' => $rec->handoff_type,
            'receipt_reference' => $rec->receipt_reference,
            'meeting_location' => $rec->meeting_location,
            'net_balance' => (float) $rec->net_balance,
            'status' => $rec->status,
            'handoff_code' => $handoffCode,
            'notes' => $rec->notes,
            'reconciled_at' => $rec->reconciled_at?->toIso8601String(),
            'created_at' => $rec->created_at?->toIso8601String(),
        ];
    }
}
