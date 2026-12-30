<?php

declare(strict_types=1);

namespace App\Modules\Delivery\Services;

use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Events\DeliveryAssignmentOffered;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryAssignmentStop;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Delivery\Notifications\DriverAssignmentOfferedNotification;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Services\Settings\PlatformSettingsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class DriverDispatchService
{
    public function __construct(
        private readonly ProximityMatchingService $matchingService,
        private readonly DeliveryPricingService $pricingService,
        private readonly RouteDistanceService $distanceService,
    ) {}

    /**
     * Dispatch ONE unified Uber-style delivery assignment for a parent Order whose
     * active courier suborders are ALL ready for pickup.
     *
     * @return Collection<int, DeliveryAssignment>
     */
    public function dispatchParentOrder(Order $order): Collection
    {
        return DB::transaction(function () use ($order): Collection {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $activeSuborders = $lockedOrder->suborders()
                ->where('fulfillment_type', 'courier_delivery')
                ->whereNotIn('status', ['cancelled', 'rejected', 'refunded'])
                ->with(['store.location', 'store.market'])
                ->orderBy('id')
                ->get();

            if ($activeSuborders->isEmpty()) {
                return collect();
            }

            // Do not dispatch until EVERY active courier suborder is ready for driver pickup
            $allReady = $activeSuborders->every(
                fn (Suborder $s): bool => in_array($s->status, ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery'], true)
            );
            if (! $allReady) {
                return collect();
            }

            // Idempotency: if a driver already accepted an assignment for this parent order, do nothing
            $alreadyAccepted = DeliveryAssignment::query()
                ->where('order_id', $lockedOrder->id)
                ->whereIn('status', ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination', 'delivered'])
                ->exists();
            if ($alreadyAccepted) {
                return collect();
            }

            $primarySuborder = $activeSuborders->first();
            $primaryLoc = $primarySuborder->store?->location;
            $hasCoords = $primaryLoc !== null && $primaryLoc->latitude !== null && $primaryLoc->longitude !== null;
            $pickupLat = $hasCoords ? (float) $primaryLoc->latitude : 0.0;
            $pickupLng = $hasCoords ? (float) $primaryLoc->longitude : 0.0;

            $totalWeight = (float) $activeSuborders->sum(fn (Suborder $s): float => (float) ($s->estimated_weight_kg ?? 0));
            $requiredWeight = $totalWeight > 0 ? $totalWeight : null;

            $candidates = $hasCoords
                ? $this->matchingService->findEligibleDrivers(
                    merchantLat: $pickupLat,
                    merchantLng: $pickupLng,
                    requiredWeightKg: $requiredWeight,
                    allowSyntheticFallback: false,
                )
                : collect();

            $matchedDriverIds = $candidates->map(fn (array $c): int => $c['driver']->id)->all();

            $fallbackDrivers = Driver::query()
                ->where('verification_status', DriverVerificationStatus::Verified)
                ->where('account_status', DriverAccountStatus::Active)
                ->whereIn('availability_status', ['online', 'available'])
                ->when($matchedDriverIds !== [], fn ($q) => $q->whereNotIn('id', $matchedDriverIds))
                ->with(['user', 'vehicles' => function ($vq) use ($requiredWeight): void {
                    $vq->where('verification_status', VehicleVerificationStatus::Verified)
                        ->whereHas('vehicleType', function ($tq) use ($requiredWeight): void {
                            $tq->where('is_active', true);
                            if ($requiredWeight !== null) {
                                $tq->where('max_weight_kg', '>=', $requiredWeight);
                            }
                        })
                        ->with('vehicleType');
                }])
                ->get()
                ->filter(fn (Driver $d): bool => $d->vehicles->isNotEmpty());

            foreach ($fallbackDrivers as $driver) {
                $candidates->push([
                    'driver' => $driver,
                    'vehicle' => $driver->vehicles->first(),
                    'ring' => 1,
                    'distance_km' => 0.0,
                ]);
            }

            if ($candidates->isEmpty()) {
                return collect();
            }

            $pricingConfig = $this->activePricingConfig();
            $shippingAddr = is_array($lockedOrder->shipping_address) ? $lockedOrder->shipping_address : [];
            $dropLatRaw = $shippingAddr['latitude'] ?? $shippingAddr['lat'] ?? null;
            $dropLngRaw = $shippingAddr['longitude'] ?? $shippingAddr['lng'] ?? null;
            $dropLat = is_numeric($dropLatRaw) ? (float) $dropLatRaw : ($hasCoords ? $pickupLat : null);
            $dropLng = is_numeric($dropLngRaw) ? (float) $dropLngRaw : ($hasCoords ? $pickupLng : null);

            $waypoints = [];
            foreach ($activeSuborders as $sub) {
                $loc = $sub->store?->location;
                if ($loc !== null && $loc->latitude !== null && $loc->longitude !== null) {
                    $waypoints[] = [(float) $loc->latitude, (float) $loc->longitude];
                }
            }
            if ($dropLat !== null && $dropLng !== null) {
                $waypoints[] = [$dropLat, $dropLng];
            }

            $totalRouteKm = 0.0;
            for ($i = 0; $i < count($waypoints) - 1; $i++) {
                $totalRouteKm += $this->distanceService->calculateDistanceKm(
                    $waypoints[$i][0],
                    $waypoints[$i][1],
                    $waypoints[$i + 1][0],
                    $waypoints[$i + 1][1],
                );
            }
            $routeKm = count($waypoints) >= 2 ? max(1.0, $totalRouteKm) : 1.0;
            $durationMin = $this->distanceService->estimateDurationMinutes($routeKm);

            $pm = $lockedOrder->payment_method;
            $isCod = $pm === PaymentMethod::CashOnDelivery || $pm === PaymentMethod::CashOnDelivery->value;
            $codFee = (float) ($lockedOrder->delivery_pricing_snapshot_json['cod_fee'] ?? 0.0);
            $activeMerchTotal = (float) $activeSuborders->sum(
                fn (Suborder $s): float => (float) ($s->subtotal > 0 ? $s->subtotal : $s->total_amount)
            );
            $cashToCollect = $isCod
                ? max(0.0, round($activeMerchTotal + (float) $lockedOrder->shipping_fee + $codFee - (float) $lockedOrder->discount_amount, 2))
                : 0.0;
            $extraPickupPay = app(PlatformSettingsService::class)->getFloat('driver.extra_merchant_pickup_pay', 10.00);
            $extraStops = max(0, $activeSuborders->count() - 1);

            $created = collect();

            foreach ($candidates as $candidate) {
                /** @var Driver $driver */
                $driver = $candidate['driver'];
                /** @var DriverVehicle $vehicle */
                $vehicle = $candidate['vehicle'];

                $alreadyOffered = DeliveryAssignment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('driver_id', $driver->id)
                    ->where(function ($q): void {
                        $q->where('status', 'rejected')
                            ->orWhere(function ($oq): void {
                                $oq->where('status', 'offered')
                                    ->where(fn ($eq) => $eq->whereNull('expires_at')->orWhere('expires_at', '>', now()));
                            });
                    })
                    ->exists();

                if ($alreadyOffered) {
                    continue;
                }

                $vehicleType = $vehicle->vehicleType;
                $baseComp = $vehicleType !== null
                    ? (float) $this->pricingService->calculate(
                        vehicleType: $vehicleType,
                        pricingConfig: $pricingConfig,
                        distanceKm: $routeKm,
                        durationMinutes: $durationMin,
                    )->suggested_price
                    : 40.00;
                $totalComp = round($baseComp + ($extraStops * $extraPickupPay), 2);

                $assignment = DeliveryAssignment::create([
                    'order_id' => $lockedOrder->id,
                    'suborder_id' => $primarySuborder->id,
                    'driver_id' => $driver->id,
                    'driver_vehicle_id' => $vehicle->id,
                    'status' => 'offered',
                    'ring' => (int) ($candidate['ring'] ?? 1),
                    'distance_to_pickup_km' => round((float) ($candidate['distance_km'] ?? 0.0), 3),
                    'estimated_compensation' => $totalComp,
                    'cash_to_collect' => $cashToCollect,
                    'expires_at' => now()->addMinutes(15),
                ]);

                foreach ($activeSuborders as $idx => $sub) {
                    DeliveryAssignmentStop::create([
                        'delivery_assignment_id' => $assignment->id,
                        'suborder_id' => $sub->id,
                        'stop_sequence' => $idx + 1,
                        'status' => 'pending',
                    ]);
                }

                $assignment->setRelation('suborder', $primarySuborder);
                $assignment->setRelation('order', $lockedOrder);

                try {
                    event(new DeliveryAssignmentOffered($driver->public_id, $assignment));
                } catch (Throwable) {
                }

                if ($driver->user !== null) {
                    try {
                        $driver->user->notify(new DriverAssignmentOfferedNotification($assignment));
                    } catch (Throwable) {
                    }
                }

                $created->push($assignment->load('stops'));
            }

            return $created;
        });
    }

    /**
     * Dispatch wrapper that enforces parent-order readiness before offering to drivers.
     *
     * @return Collection<int, DeliveryAssignment>
     */
    public function dispatchSuborder(Suborder $suborder): Collection
    {
        $suborder->loadMissing('order');
        if ($suborder->order === null) {
            return collect();
        }

        return $this->dispatchParentOrder($suborder->order);
    }

    /**
     * Ensure all open unassigned ready parent orders appear as unified offers for an online driver.
     */
    public function syncOpenOrdersForDriver(Driver $driver): int
    {
        if (! $this->canDriverGoOnline($driver)
            || ! in_array($driver->availability_status, ['online', 'available'], true)) {
            return 0;
        }

        $openOrderIds = Suborder::query()
            ->where('fulfillment_type', 'courier_delivery')
            ->whereNull('driver_id')
            ->whereIn('status', ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery'])
            ->distinct()
            ->pluck('order_id');

        if ($openOrderIds->isEmpty()) {
            return 0;
        }

        $orders = Order::query()
            ->whereIn('id', $openOrderIds)
            ->get();

        $createdCount = 0;
        foreach ($orders as $order) {
            $createdCount += $this->dispatchParentOrder($order)->where('driver_id', $driver->id)->count();
        }

        return $createdCount;
    }

    private function activePricingConfig(): DeliveryPricingConfig
    {
        return DeliveryPricingConfig::query()->where('is_active', true)->first()
            ?? new DeliveryPricingConfig([
                'name' => 'Default Driver Pricing',
                'fuel_type' => 'petrol',
                'fuel_price_per_liter' => 15.00,
                'base_charge' => 25.00,
                'time_compensation_per_minute' => 0.50,
                'handling_charge' => 5.00,
                'min_suggested_price' => 30.00,
            ]);
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function computeOrderMetrics(Suborder $suborder, ?float $pickupLat, ?float $pickupLng): array
    {
        $dropLat = $suborder->order?->delivery_lat !== null ? (float) $suborder->order->delivery_lat : $pickupLat;
        $dropLng = $suborder->order?->delivery_lng !== null ? (float) $suborder->order->delivery_lng : $pickupLng;

        $routeKm = ($pickupLat !== null && $pickupLng !== null && $dropLat !== null && $dropLng !== null)
            ? max(1.0, $this->distanceService->calculateDistanceKm($pickupLat, $pickupLng, $dropLat, $dropLng))
            : 1.0;

        $durationMin = $this->distanceService->estimateDurationMinutes($routeKm);

        $pm = $suborder->order?->payment_method;
        $isCod = $pm === PaymentMethod::CashOnDelivery || $pm === PaymentMethod::CashOnDelivery->value;
        $cashToCollect = $isCod ? round((float) $suborder->total_amount, 2) : 0.0;

        return [$routeKm, $durationMin, $cashToCollect];
    }

    private function createOfferForDriver(
        Suborder $suborder,
        Driver $driver,
        DriverVehicle $vehicle,
        DeliveryPricingConfig $pricingConfig,
        float $routeKm,
        float $durationMin,
        float $cashToCollect,
        float $distanceToPickupKm = 0.0,
        int $ring = 1,
        bool $notify = true,
    ): ?DeliveryAssignment {
        $alreadyHandled = DeliveryAssignment::query()
            ->where('suborder_id', $suborder->id)
            ->where('driver_id', $driver->id)
            ->where(function ($q): void {
                $q->where('status', 'rejected')
                    ->orWhere(function ($oq): void {
                        $oq->where('status', 'offered')
                            ->where(function ($eq): void {
                                $eq->whereNull('expires_at')->orWhere('expires_at', '>', now());
                            });
                    });
            })
            ->exists();

        if ($alreadyHandled) {
            return null;
        }

        /** @var VehicleType|null $vehicleType */
        $vehicleType = $vehicle->vehicleType;
        $compensation = $vehicleType !== null
            ? (float) $this->pricingService->calculate(
                vehicleType: $vehicleType,
                pricingConfig: $pricingConfig,
                distanceKm: $routeKm,
                durationMinutes: $durationMin,
            )->suggested_price
            : 30.00;

        $assignment = DeliveryAssignment::create([
            'suborder_id' => $suborder->id,
            'driver_id' => $driver->id,
            'driver_vehicle_id' => $vehicle->id,
            'status' => 'offered',
            'ring' => $ring,
            'distance_to_pickup_km' => round($distanceToPickupKm, 3),
            'estimated_compensation' => round($compensation, 2),
            'cash_to_collect' => $cashToCollect,
            'expires_at' => now()->addMinutes(15),
        ]);

        $assignment->setRelation('suborder', $suborder);

        if ($notify) {
            try {
                event(new DeliveryAssignmentOffered($driver->public_id, $assignment));
            } catch (Throwable) {
                // Keep dispatch non-blocking if Reverb is offline
            }

            if ($driver->user !== null) {
                try {
                    $driver->user->notify(new DriverAssignmentOfferedNotification($assignment));
                } catch (Throwable) {
                    // Non-blocking notification failure
                }
            }
        }

        return $assignment;
    }

    /**
     * Atomically claim an offered assignment (first-driver-to-accept wins).
     */
    public function acceptAssignment(Driver $driver, DeliveryAssignment $assignment): DeliveryAssignment
    {
        if (! $driver->isVerified() || ! $driver->isActive()) {
            throw ValidationException::withMessages([
                'driver' => ['Only verified, active drivers can accept assignments.'],
            ]);
        }

        $verifiedVehicle = $driver->vehicles()
            ->where('verification_status', VehicleVerificationStatus::Verified)
            ->first();

        if (! $verifiedVehicle) {
            throw ValidationException::withMessages([
                'vehicle' => ['A verified active vehicle is required to accept assignments.'],
            ]);
        }

        return DB::transaction(function () use ($driver, $assignment, $verifiedVehicle): DeliveryAssignment {
            /** @var DeliveryAssignment $lockedAssignment */
            $lockedAssignment = DeliveryAssignment::query()
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAssignment->driver_id !== $driver->id) {
                abort(403);
            }

            /** @var Suborder $lockedSuborder */
            $lockedSuborder = Suborder::query()
                ->whereKey($lockedAssignment->suborder_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAssignment->status !== 'offered' || $lockedAssignment->isExpired() || $lockedSuborder->driver_id !== null) {
                if ($lockedAssignment->status === 'offered') {
                    $lockedAssignment->update(['status' => 'expired']);
                }

                throw new ConflictHttpException('This delivery assignment is no longer available.');
            }

            $parentOrderId = $lockedAssignment->order_id ?? $lockedSuborder->order_id;
            if ($parentOrderId !== null) {
                Suborder::query()
                    ->where('order_id', $parentOrderId)
                    ->where('fulfillment_type', 'courier_delivery')
                    ->whereNotIn('status', ['cancelled', 'rejected', 'refunded'])
                    ->update(['driver_id' => $driver->id]);
            } else {
                $lockedSuborder->update(['driver_id' => $driver->id]);
            }

            $lockedAssignment->update([
                'order_id' => $lockedAssignment->order_id ?? $parentOrderId,
                'driver_vehicle_id' => $lockedAssignment->driver_vehicle_id ?? $verifiedVehicle->id,
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            $lockedAssignment->generatePickupCode();
            foreach ($lockedAssignment->stops()->where('status', '!=', 'cancelled')->get() as $stop) {
                $stop->generatePickupCode();
            }

            DeliveryAssignment::query()
                ->where(function ($q) use ($lockedSuborder, $parentOrderId): void {
                    $q->where('suborder_id', $lockedSuborder->id);
                    if ($parentOrderId !== null) {
                        $q->orWhere('order_id', $parentOrderId);
                    }
                })
                ->where('id', '!=', $lockedAssignment->id)
                ->where('status', 'offered')
                ->update(['status' => 'expired']);

            return $lockedAssignment->fresh(['order', 'stops.suborder.store.location', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer', 'vehicle.vehicleType']);
        });
    }

    /**
     * Reject an offered assignment.
     */
    public function rejectAssignment(Driver $driver, DeliveryAssignment $assignment, ?string $reason = null): DeliveryAssignment
    {
        if ($assignment->driver_id !== $driver->id) {
            abort(403);
        }

        if ($assignment->status !== 'offered') {
            throw ValidationException::withMessages([
                'assignment' => ['Only pending offered assignments can be rejected.'],
            ]);
        }

        $assignment->update([
            'status' => 'rejected',
            'responded_at' => now(),
            'rejection_reason' => $reason,
        ]);

        return $assignment->fresh();
    }

    public function canDriverGoOnline(Driver $driver): bool
    {
        $driver->loadMissing('vehicles');

        return $driver->verification_status === DriverVerificationStatus::Verified
            && $driver->account_status === DriverAccountStatus::Active
            && $driver->vehicles->contains(
                fn (DriverVehicle $v): bool => $v->verification_status === VehicleVerificationStatus::Verified
            );
    }
}
