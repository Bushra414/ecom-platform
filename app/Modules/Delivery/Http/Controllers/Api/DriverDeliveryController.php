<?php

namespace App\Modules\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryAssignmentStop;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\Money;
use App\Services\Settings\PlatformSettingsService;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriverDeliveryController extends Controller
{
    use PaginationMeta;

    public function __construct(
        private readonly OrderFulfillmentService $fulfillmentService,
        private readonly DriverDispatchController $dispatchController,
    ) {}

    /**
     * Get the driver's currently active delivery assignment.
     */
    public function active(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);

        $active = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->whereIn('status', ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination'])
            ->with(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer'])
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $active ? $this->serializeFullAssignment($active) : null,
        ]);
    }

    /**
     * Paginated delivery history for the authenticated driver.
     */
    public function history(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $status = trim((string) $request->query('status', 'all'));

        $query = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->with(['suborder.store.location', 'suborder.store.market', 'suborder.order.customer']);

        if ($status !== '' && $status !== 'all') {
            if ($status === 'completed') {
                $query->where('status', 'delivered');
            } else {
                $query->where('status', $status);
            }
        }

        $paginator = $query->latest('id')->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => collect($paginator->items())
                ->map(fn (DeliveryAssignment $a): array => $this->serializeFullAssignment($a))
                ->values()
                ->all(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    /**
     * Show detailed assignment & timeline for the owning driver.
     */
    public function show(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        if ($assignment->driver_id !== $driver->id) {
            abort(403);
        }

        $assignment->loadMissing(['suborder.store.location', 'suborder.store.market', 'suborder.order.customer']);

        return response()->json([
            'data' => $this->serializeFullAssignment($assignment),
        ]);
    }

    /**
     * Stage 2: Driver arrives at merchant pickup location.
     */
    public function arrivePickup(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorizeOwner($driver, $assignment, 'accepted');

        $assignment->update([
            'status' => 'arrived_pickup',
            'arrived_pickup_at' => now(),
        ]);

        return $this->jsonAssignment($assignment, 'Arrived at merchant pickup location.');
    }

    /**
     * Stage 3: Driver confirms package collection from merchant.
     */
    public function confirmCollection(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorizeOwner($driver, $assignment, ['accepted', 'arrived_pickup']);

        $validated = $request->validate([
            'pickup_code' => ['required', 'string', 'size:6'],
            'stop_id' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $assignment->loadMissing(['stops.suborder', 'suborder']);
        $activeStops = $assignment->stops->where('status', '!=', 'cancelled')->values();

        if ($activeStops->isNotEmpty()) {
            $stop = ! empty($validated['stop_id'])
                ? $activeStops->firstWhere('public_id', $validated['stop_id'])
                : $activeStops->firstWhere('status', 'pending');

            if ($stop === null) {
                throw ValidationException::withMessages([
                    'stop_id' => ['Pickup stop not found or already collected.'],
                ]);
            }

            if ($stop->status === 'collected') {
                throw ValidationException::withMessages([
                    'stop_id' => ['This stop has already been collected.'],
                ]);
            }

            $stopStatus = $stop->suborder?->status;
            if (! in_array($stopStatus, ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery'], true)) {
                throw ValidationException::withMessages([
                    'suborder' => ['Stop order is not yet marked ready for courier handover by the merchant.'],
                ]);
            }

            if (! $stop->verifyPickupCode($validated['pickup_code'])) {
                throw ValidationException::withMessages([
                    'pickup_code' => ['Invalid merchant pickup handoff code for this stop.'],
                ]);
            }

            $stop->update([
                'status' => 'collected',
                'collected_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $allCollected = $assignment->allStopsCollected();
            $assignment->update([
                'status' => $allCollected ? 'collected' : 'arrived_pickup',
                'arrived_pickup_at' => $assignment->arrived_pickup_at ?? now(),
                'collected_at' => $allCollected ? now() : $assignment->collected_at,
                'collection_notes' => $validated['notes'] ?? $assignment->collection_notes,
            ]);

            return $this->jsonAssignment(
                $assignment,
                $allCollected ? 'All stops collected. Ready to start delivery.' : 'Stop collected. Proceed to remaining stops.'
            );
        }

        $subStatus = $assignment->suborder?->status;
        if (! in_array($subStatus, ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery'], true)) {
            throw ValidationException::withMessages([
                'suborder' => ['Order is not yet marked ready for courier handover by the merchant.'],
            ]);
        }

        if (! $assignment->verifyPickupCode($validated['pickup_code'])) {
            throw ValidationException::withMessages([
                'pickup_code' => ['Invalid merchant pickup handoff code.'],
            ]);
        }

        $assignment->update([
            'status' => 'collected',
            'arrived_pickup_at' => $assignment->arrived_pickup_at ?? now(),
            'collected_at' => now(),
            'collection_notes' => $validated['notes'] ?? null,
        ]);

        return $this->jsonAssignment($assignment, 'Package collection confirmed.');
    }

    /**
     * Stage 4: Driver starts delivery transit to customer.
     */
    public function start(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorizeOwner($driver, $assignment, 'collected');

        $assignment->loadMissing(['stops.suborder', 'suborder']);
        if ($assignment->stops->where('status', '!=', 'cancelled')->isNotEmpty() && ! $assignment->allStopsCollected()) {
            throw ValidationException::withMessages([
                'stops' => ['All merchant pickup stops must be collected before starting delivery.'],
            ]);
        }

        $subordersToAdvance = $assignment->stops
            ->where('status', 'collected')
            ->map(fn (DeliveryAssignmentStop $stop): ?Suborder => $stop->suborder)
            ->filter()
            ->values();

        if ($subordersToAdvance->isEmpty() && $assignment->suborder !== null) {
            $subordersToAdvance = collect([$assignment->suborder]);
        }

        foreach ($subordersToAdvance as $sub) {
            if ($sub->status !== 'out_for_delivery') {
                $this->fulfillmentService->transitionStatus(
                    suborder: $sub,
                    newStatus: 'out_for_delivery',
                    actor: $request->user(),
                    actorType: 'driver',
                    notes: 'Driver started unified delivery transit.',
                    ipAddress: $request->ip(),
                );
            }
        }

        $assignment->loadMissing('order');
        if ($assignment->order !== null && ! $assignment->order->hasDeliveryOtp()) {
            $assignment->order->generateDeliveryOtp();
        }

        $assignment->update([
            'status' => 'in_transit',
            'started_at' => now(),
        ]);

        return $this->jsonAssignment($assignment, 'Delivery started.');
    }

    /**
     * Stage 5: Driver arrives at customer destination.
     */
    public function arriveDestination(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorizeOwner($driver, $assignment, ['collected', 'in_transit']);

        $assignment->update([
            'status' => 'arrived_destination',
            'started_at' => $assignment->started_at ?? now(),
            'arrived_destination_at' => now(),
        ]);

        return $this->jsonAssignment($assignment, 'Arrived at customer destination.');
    }

    /**
     * Stage 6: Verify customer 6-digit handover OTP, complete delivery, and record DeliveryTransaction.
     */
    public function verifyHandover(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorize('update', $driver);

        $validated = $request->validate([
            'delivery_otp' => ['required', 'string', 'size:6'],
            'cash_collected' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $completed = DB::transaction(function () use ($driver, $assignment, $validated, $request): DeliveryAssignment {
            /** @var DeliveryAssignment $locked */
            $locked = DeliveryAssignment::query()
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->driver_id !== $driver->id) {
                abort(403);
            }

            if ($locked->status === 'delivered') {
                throw ValidationException::withMessages([
                    'assignment' => ['This delivery has already been completed.'],
                ]);
            }

            if (! in_array($locked->status, ['in_transit', 'arrived_destination'], true)) {
                throw ValidationException::withMessages([
                    'assignment' => ['Start the delivery before verifying customer handover OTP.'],
                ]);
            }

            $locked->loadMissing(['order', 'stops.suborder.order', 'suborder.order']);
            $parentOrder = $locked->order ?? $locked->suborder?->order;
            $suborder = $locked->suborder;
            $activeStops = $locked->stops->where('status', '!=', 'cancelled')->values();
            $deliverySuborders = $activeStops->isNotEmpty()
                ? $activeStops->map(fn (DeliveryAssignmentStop $s): ?Suborder => $s->suborder)->filter()->values()
                : ($suborder !== null ? collect([$suborder]) : collect());

            if ($deliverySuborders->isEmpty()) {
                throw ValidationException::withMessages([
                    'suborder' => ['Associated suborder could not be found.'],
                ]);
            }

            // Unified parent OTP verification (strictly single owner when parent Order exists)
            if ($parentOrder !== null) {
                if (! $parentOrder->hasDeliveryOtp() || ! $parentOrder->verifyDeliveryOtp($validated['delivery_otp'])) {
                    throw ValidationException::withMessages([
                        'delivery_otp' => ['رمز التحقق (OTP) غير صحيح أو منتهي الصلاحية.'],
                    ]);
                }

                foreach ($deliverySuborders as $sub) {
                    $sub->update(['delivery_otp_verified_at' => now()]);
                    $this->fulfillmentService->transitionStatus(
                        suborder: $sub,
                        newStatus: 'delivered',
                        actor: $request->user(),
                        actorType: 'driver',
                        notes: $validated['notes'] ?? 'Unified parent delivery OTP verified by driver at handover.',
                        ipAddress: $request->ip(),
                    );
                }
            } else {
                $this->fulfillmentService->verifyDeliveryOtpAndComplete(
                    suborder: $deliverySuborders->first(),
                    otp: $validated['delivery_otp'],
                    actor: $request->user(),
                    notes: $validated['notes'] ?? 'Customer delivery OTP verified by driver at handover.',
                    ipAddress: $request->ip(),
                    actorType: 'driver',
                );
            }

            $primarySuborder = $deliverySuborders->first();
            $pickupCount = max(1, $deliverySuborders->count());
            $cashDue = (float) $locked->cash_to_collect;
            $cashCollected = $cashDue > 0 ? $cashDue : 0.0;
            $cashCollectedPiasters = Money::toPiasters($cashCollected);

            $settings = app(PlatformSettingsService::class);
            $basePayPiasters = Money::toPiasters($settings->getFloat('driver.base_route_pay', 40.00));
            $distRatePiasters = Money::toPiasters($settings->getFloat('driver.distance_rate_per_km', 2.00));
            $extraPickupRatePiasters = Money::toPiasters($settings->getFloat('driver.extra_merchant_pickup_pay', 10.00));
            $extraPickupPayPiasters = ($pickupCount - 1) * $extraPickupRatePiasters;
            $driverCompPiasters = Money::toPiasters($locked->estimated_compensation);
            $distancePayPiasters = max(0, $driverCompPiasters - $basePayPiasters - $extraPickupPayPiasters);
            $orderShippingFee = (float) ($parentOrder?->shipping_fee ?? $primarySuborder->shipping_fee ?? 0.0);

            $locked->update([
                'status' => 'delivered',
                'arrived_destination_at' => $locked->arrived_destination_at ?? now(),
                'completed_at' => now(),
            ]);

            $tx = DeliveryTransaction::firstOrCreate(
                ['delivery_assignment_id' => $locked->id],
                [
                    'order_id' => $primarySuborder->order_id,
                    'suborder_id' => $primarySuborder->id,
                    'driver_id' => $driver->id,
                    'gross_delivery_cost' => $orderShippingFee > 0 ? $orderShippingFee : (float) $locked->estimated_compensation,
                    'platform_subsidy' => (float) ($parentOrder?->platform_delivery_subsidy ?? 0.0),
                    'customer_contribution' => $orderShippingFee,
                    'driver_compensation' => Money::fromPiasters($driverCompPiasters),
                    'cash_collected' => Money::fromPiasters($cashCollectedPiasters),
                    'cash_handed_over' => 0.0,
                    'expected_cod_piasters' => $cashCollectedPiasters,
                    'actual_cod_piasters' => $cashCollectedPiasters,
                    'base_pay_piasters' => $basePayPiasters,
                    'distance_pay_piasters' => $distancePayPiasters,
                    'extra_pickup_pay_piasters' => $extraPickupPayPiasters,
                    'pickup_count' => $pickupCount,
                    'rate_snapshot_json' => [
                        'base_route_pay_piasters' => $basePayPiasters,
                        'distance_rate_per_km_piasters' => $distRatePiasters,
                        'extra_merchant_pickup_pay_piasters' => $extraPickupRatePiasters,
                        'model' => 'hybrid',
                    ],
                    'adjustment_amount' => 0.0,
                    'reconciliation_status' => 'pending',
                    'handoff_status' => $cashCollectedPiasters > 0 ? 'outstanding' : 'settled',
                ]
            );

            $ledgerService = app(LedgerService::class);

            if ($cashCollectedPiasters > 0) {
                $codFeePiasters = Money::toPiasters($parentOrder?->delivery_pricing_snapshot_json['cod_fee'] ?? 0.0);
                $deliveryFeePiasters = min($cashCollectedPiasters, Money::toPiasters($orderShippingFee) + $codFeePiasters);
                $totalMerchantNetPiasters = 0;
                $totalCommissionPiasters = 0;
                $remainingMerch = max(0, $cashCollectedPiasters - $deliveryFeePiasters);

                foreach ($deliverySuborders as $idx => $sub) {
                    $rate = $this->fulfillmentService->resolveCommissionRate($sub);
                    $isLast = $idx === ($deliverySuborders->count() - 1);
                    $subGrossPiasters = $isLast
                        ? $remainingMerch
                        : min($remainingMerch, Money::toPiasters($sub->subtotal > 0 ? $sub->subtotal : $sub->total_amount));
                    $remainingMerch = max(0, $remainingMerch - $subGrossPiasters);

                    $subComm = (int) round($subGrossPiasters * ($rate / 100));
                    $totalCommissionPiasters += $subComm;
                    $totalMerchantNetPiasters += max(0, $subGrossPiasters - $subComm);
                }

                $lines = [
                    [
                        'account' => LedgerService::ACC_DRIVER_CASH_HELD,
                        'direction' => 'debit',
                        'amount_piasters' => $cashCollectedPiasters,
                    ],
                ];
                if ($totalMerchantNetPiasters > 0) {
                    $lines[] = [
                        'account' => LedgerService::ACC_MERCHANT_PAYABLE,
                        'direction' => 'credit',
                        'amount_piasters' => $totalMerchantNetPiasters,
                    ];
                }
                if ($totalCommissionPiasters > 0) {
                    $lines[] = [
                        'account' => LedgerService::ACC_COMMISSION_REVENUE,
                        'direction' => 'credit',
                        'amount_piasters' => $totalCommissionPiasters,
                    ];
                }
                if ($deliveryFeePiasters > 0) {
                    $lines[] = [
                        'account' => LedgerService::ACC_DELIVERY_REVENUE,
                        'direction' => 'credit',
                        'amount_piasters' => $deliveryFeePiasters,
                    ];
                }

                $ledgerService->post(
                    eventType: 'cod_collected',
                    lines: $lines,
                    sourceType: DeliveryTransaction::class,
                    sourceId: $tx->id,
                    actor: $request->user(),
                    idempotencyKey: "cod_collected:assignment:{$locked->id}",
                    metadata: [
                        'order_id' => $primarySuborder->order_id,
                        'suborder_ids' => $deliverySuborders->pluck('id')->all(),
                        'driver_id' => $driver->id,
                        'pickup_count' => $pickupCount,
                    ],
                );
            }

            if ($driverCompPiasters > 0) {
                $ledgerService->post(
                    eventType: 'driver_comp_earned',
                    lines: [
                        [
                            'account' => LedgerService::ACC_DELIVERY_EXPENSE,
                            'direction' => 'debit',
                            'amount_piasters' => $driverCompPiasters,
                        ],
                        [
                            'account' => LedgerService::ACC_DRIVER_PAYABLE,
                            'direction' => 'credit',
                            'amount_piasters' => $driverCompPiasters,
                        ],
                    ],
                    sourceType: DeliveryTransaction::class,
                    sourceId: $tx->id,
                    actor: $request->user(),
                    idempotencyKey: "driver_comp_earned:assignment:{$locked->id}",
                    metadata: ['driver_id' => $driver->id, 'pickup_count' => $pickupCount],
                );
            }

            return $locked->fresh(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer']);
        });

        return response()->json([
            'data' => $this->serializeFullAssignment($completed),
            'message' => 'Delivery verified and completed successfully.',
        ]);
    }

    private function requireDriver(Request $request): Driver
    {
        return $request->user()->driver()->firstOrFail();
    }

    /**
     * @param  string|array<int, string>  $allowedStatuses
     */
    private function authorizeOwner(Driver $driver, DeliveryAssignment $assignment, string|array $allowedStatuses): void
    {
        if ($assignment->driver_id !== $driver->id) {
            abort(403);
        }

        $allowed = is_array($allowedStatuses) ? $allowedStatuses : [$allowedStatuses];
        if (! in_array($assignment->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Invalid delivery transition from '{$assignment->status}'."],
            ]);
        }
    }

    private function jsonAssignment(DeliveryAssignment $assignment, string $message): JsonResponse
    {
        $assignment->load(['suborder.store.location', 'suborder.store.market', 'suborder.order.customer']);

        return response()->json([
            'data' => $this->serializeFullAssignment($assignment),
            'message' => $message,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeFullAssignment(DeliveryAssignment $assignment): array
    {
        return array_merge(
            $this->dispatchController->serializeAssignment($assignment),
            [
                'timeline' => [
                    'offered_at' => $assignment->offered_at?->toIso8601String(),
                    'responded_at' => $assignment->responded_at?->toIso8601String(),
                    'arrived_pickup_at' => $assignment->arrived_pickup_at?->toIso8601String(),
                    'collected_at' => $assignment->collected_at?->toIso8601String(),
                    'started_at' => $assignment->started_at?->toIso8601String(),
                    'arrived_destination_at' => $assignment->arrived_destination_at?->toIso8601String(),
                    'completed_at' => $assignment->completed_at?->toIso8601String(),
                ],
                'collection_notes' => $assignment->collection_notes,
            ]
        );
    }
}
