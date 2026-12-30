<?php

namespace App\Modules\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Services\DriverDispatchService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DriverDispatchController extends Controller
{
    public function __construct(
        private readonly DriverDispatchService $dispatchService,
    ) {}

    /**
     * Driver home dashboard: eligibility, availability, daily summary, active delivery & pending offers.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $driver = $request->user()->driver()->first();
        if (! $driver) {
            return response()->json([
                'data' => [
                    'driver' => null,
                    'onboarding_required' => true,
                    'location' => [
                        'lat' => null,
                        'lng' => null,
                        'accuracy_m' => null,
                        'last_location_at' => null,
                    ],
                    'daily_summary' => [
                        'currency' => 'EGP',
                        'completed_today' => 0,
                        'failed_or_cancelled_today' => 0,
                        'earnings_today' => 0.0,
                        'cash_held' => 0.0,
                        'pending_reconciliation_amount' => 0.0,
                    ],
                    'active_assignment' => null,
                    'pending_offers_count' => 0,
                ],
            ]);
        }

        $driver->load(['vehicles.vehicleType', 'activeVehicle.vehicleType']);

        $this->dispatchService->syncOpenOrdersForDriver($driver);

        $todayStart = Carbon::today();

        $completedToday = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->where('status', 'delivered')
            ->where('completed_at', '>=', $todayStart)
            ->count();

        $failedOrCancelledToday = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->whereIn('status', ['cancelled', 'rejected'])
            ->where('updated_at', '>=', $todayStart)
            ->count();

        $earningsToday = (float) DeliveryTransaction::query()
            ->where('driver_id', $driver->id)
            ->where('created_at', '>=', $todayStart)
            ->sum('driver_compensation');

        $pendingTxs = DeliveryTransaction::query()
            ->where('driver_id', $driver->id)
            ->where('reconciliation_status', '!=', 'reconciled')
            ->get();

        $cashCollectedPending = (float) $pendingTxs->sum('cash_collected');
        $cashHandedOverPending = (float) $pendingTxs->sum('cash_handed_over');
        $cashHeld = max(0.0, round($cashCollectedPending - $cashHandedOverPending, 2));

        $activeAssignment = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->whereIn('status', ['accepted', 'arrived_pickup', 'collected', 'in_transit', 'arrived_destination'])
            ->with(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer'])
            ->latest('id')
            ->first();

        $pendingOffersCount = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->where('status', 'offered')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();

        return response()->json([
            'data' => [
                'driver' => DriverAuthController::serializeDriver($driver),
                'location' => [
                    'lat' => $driver->current_lat,
                    'lng' => $driver->current_lng,
                    'accuracy_m' => $driver->location_accuracy_m,
                    'last_location_at' => $driver->last_location_at?->toIso8601String(),
                ],
                'daily_summary' => [
                    'currency' => 'EGP',
                    'completed_today' => $completedToday,
                    'failed_or_cancelled_today' => $failedOrCancelledToday,
                    'earnings_today' => round($earningsToday, 2),
                    'cash_held' => $cashHeld,
                    'pending_reconciliation_amount' => $cashHeld,
                ],
                'active_assignment' => $activeAssignment ? $this->serializeAssignment($activeAssignment) : null,
                'pending_offers_count' => $pendingOffersCount,
            ],
        ]);
    }

    /**
     * Get current availability status.
     */
    public function availability(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);

        return response()->json([
            'data' => [
                'availability_status' => $driver->availability_status ?? 'offline',
                'can_go_online' => $this->dispatchService->canDriverGoOnline($driver),
            ],
        ]);
    }

    /**
     * Update driver availability (offline | online | paused).
     */
    public function updateAvailability(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorize('update', $driver);

        $validated = $request->validate([
            'availability_status' => ['required', 'string', 'in:offline,online,paused'],
        ]);

        $target = $validated['availability_status'];
        if ($target === 'online' && ! $this->dispatchService->canDriverGoOnline($driver)) {
            throw ValidationException::withMessages([
                'availability_status' => ['Your account and at least one vehicle must be verified and active before going online.'],
            ]);
        }

        $driver->update(['availability_status' => $target]);
        $driver->load(['vehicles.vehicleType', 'activeVehicle.vehicleType']);

        if ($target === 'online') {
            $this->dispatchService->syncOpenOrdersForDriver($driver);
        }

        return response()->json([
            'data' => DriverAuthController::serializeDriver($driver),
            'message' => 'Availability updated successfully.',
        ]);
    }

    /**
     * Record fresh GPS coordinates for proximity matching and active delivery tracking.
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorize('update', $driver);

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        if (! empty($validated['recorded_at'])) {
            $recordedAt = Carbon::parse($validated['recorded_at']);
            if ($recordedAt->lt(now()->subMinutes(5)) || $recordedAt->gt(now()->addMinutes(2))) {
                throw ValidationException::withMessages([
                    'recorded_at' => ['Stale or invalid location timestamp.'],
                ]);
            }
        }

        $driver->update([
            'current_lat' => (float) $validated['lat'],
            'current_lng' => (float) $validated['lng'],
            'location_accuracy_m' => isset($validated['accuracy_m']) ? (float) $validated['accuracy_m'] : null,
            'last_location_at' => now(),
        ]);

        if (in_array($driver->availability_status, ['online', 'available'], true)) {
            $this->dispatchService->syncOpenOrdersForDriver($driver);
        }

        return response()->json([
            'data' => [
                'lat' => (float) $driver->current_lat,
                'lng' => (float) $driver->current_lng,
                'last_location_at' => $driver->last_location_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * List active non-expired delivery offers for the authenticated driver.
     */
    public function assignments(Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);

        $this->dispatchService->syncOpenOrdersForDriver($driver);

        $offers = DeliveryAssignment::query()
            ->where('driver_id', $driver->id)
            ->where('status', 'offered')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer'])
            ->latest('id')
            ->get()
            ->map(fn (DeliveryAssignment $a): array => $this->serializeAssignment($a))
            ->values()
            ->all();

        return response()->json(['data' => $offers]);
    }

    /**
     * Show details of a specific assignment owned by the authenticated driver.
     */
    public function showAssignment(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        if ($assignment->driver_id !== $driver->id) {
            abort(403);
        }

        $assignment->loadMissing(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer']);

        return response()->json([
            'data' => $this->serializeAssignment($assignment),
        ]);
    }

    /**
     * Atomically accept an offered assignment (first-driver-to-accept wins).
     */
    public function acceptAssignment(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorize('update', $driver);

        $accepted = $this->dispatchService->acceptAssignment($driver, $assignment);
        $accepted->loadMissing(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items', 'suborder.store.location', 'suborder.store.market', 'suborder.order.customer']);

        return response()->json([
            'data' => $this->serializeAssignment($accepted),
            'message' => 'Delivery assignment accepted.',
        ]);
    }

    /**
     * Reject an offered assignment.
     */
    public function rejectAssignment(DeliveryAssignment $assignment, Request $request): JsonResponse
    {
        $driver = $this->requireDriver($request);
        $this->authorize('update', $driver);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $rejected = $this->dispatchService->rejectAssignment($driver, $assignment, $validated['reason'] ?? null);

        return response()->json([
            'data' => ['id' => $rejected->public_id, 'status' => $rejected->status],
            'message' => 'Delivery assignment rejected.',
        ]);
    }

    private function requireDriver(Request $request): Driver
    {
        return $request->user()->driver()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeAssignment(DeliveryAssignment $assignment): array
    {
        $assignment->loadMissing(['order.customer', 'stops.suborder.store.location', 'stops.suborder.store.market', 'stops.suborder.items']);

        $suborder = $assignment->suborder;
        $store = $suborder?->store;
        $storeLoc = $store?->location;
        $order = $assignment->order ?? $suborder?->order;
        $customer = $order?->customer;
        $isAccepted = $assignment->isActiveDelivery() || $assignment->status === 'delivered';

        $stopsPayload = $assignment->stops->map(function ($stop) use ($isAccepted): array {
            $sub = $stop->suborder;
            $loc = $sub?->store?->location;

            return [
                'stop_id' => $stop->public_id,
                'stop_sequence' => $stop->stop_sequence,
                'suborder_id' => $sub?->public_id,
                'suborder_number' => $sub?->suborder_number,
                'store_name' => $sub?->store?->name_en ?? $sub?->store?->name_ar,
                'store_name_ar' => $sub?->store?->name_ar,
                'address' => $loc?->address_text,
                'lat' => $loc?->latitude !== null ? (float) $loc->latitude : null,
                'lng' => $loc?->longitude !== null ? (float) $loc->longitude : null,
                'phone' => $isAccepted ? $sub?->store?->phone : null,
                'notes' => $sub?->notes,
                'status' => $stop->status,
                'collected_at' => $stop->collected_at?->toIso8601String(),
                'items_count' => $sub?->items?->sum('quantity') ?? 0,
                'items' => $sub?->items?->map(fn ($item): array => [
                    'title' => $item->product_name_en ?: ($item->product_name_ar ?: 'Item'),
                    'title_ar' => $item->product_name_ar,
                    'title_en' => $item->product_name_en,
                    'quantity' => (int) $item->quantity,
                ])->values()->all() ?? [],
            ];
        })->values()->all();

        return [
            'id' => $assignment->public_id,
            'order_number' => $order?->order_number,
            'status' => $assignment->status,
            'ring' => (int) $assignment->ring,
            'distance_to_pickup_km' => (float) $assignment->distance_to_pickup_km,
            'estimated_compensation' => (float) $assignment->estimated_compensation,
            'cash_to_collect' => (float) $assignment->cash_to_collect,
            'currency' => 'EGP',
            'expires_at' => $assignment->expires_at?->toIso8601String(),
            'offered_at' => $assignment->offered_at?->toIso8601String(),
            'pickup_stops' => $stopsPayload,
            'pickup_stops_count' => count($stopsPayload),
            'suborder' => $suborder ? [
                'id' => $suborder->public_id,
                'suborder_number' => $suborder->suborder_number,
                'status' => $suborder->status,
                'fulfillment_type' => $suborder->fulfillment_type,
                'weight_range' => $suborder->weight_range,
                'estimated_weight_kg' => $suborder->estimated_weight_kg !== null ? (float) $suborder->estimated_weight_kg : null,
                'notes' => $suborder->notes,
            ] : null,
            'pickup' => [
                'store_name_ar' => $store?->name_ar,
                'store_name_en' => $store?->name_en,
                'market_name' => $store?->market?->name,
                'address' => $storeLoc?->address_text,
                'lat' => $storeLoc?->latitude !== null ? (float) $storeLoc->latitude : null,
                'lng' => $storeLoc?->longitude !== null ? (float) $storeLoc->longitude : null,
                'phone' => $isAccepted ? $store?->phone : null,
            ],
            'dropoff' => [
                'address' => $order?->shipping_address,
                'lat' => is_array($order?->shipping_address) && is_numeric($order->shipping_address['latitude'] ?? $order->shipping_address['lat'] ?? null)
                    ? (float) ($order->shipping_address['latitude'] ?? $order->shipping_address['lat'])
                    : null,
                'lng' => is_array($order?->shipping_address) && is_numeric($order->shipping_address['longitude'] ?? $order->shipping_address['lng'] ?? null)
                    ? (float) ($order->shipping_address['longitude'] ?? $order->shipping_address['lng'])
                    : null,
                'customer_name' => $isAccepted && $customer ? trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')) : null,
                'customer_phone' => $isAccepted ? $customer?->phone : null,
            ],
        ];
    }
}
