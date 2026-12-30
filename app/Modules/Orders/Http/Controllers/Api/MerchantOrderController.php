<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\WeightRange;
use App\Modules\Orders\Http\Resources\MerchantSuborderResource;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Models\Store;
use App\Support\Traits\PaginationMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantOrderController extends Controller
{
    use PaginationMeta;

    public function __construct(
        private readonly OrderFulfillmentService $fulfillmentService,
    ) {}

    /**
     * List incoming & historical suborders across all stores of a merchant business.
     */
    public function businessIndex(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $baseQuery = Suborder::query()->where('merchant_id', $merchant->id);

        return $this->buildIndexResponse($baseQuery, $request);
    }

    /**
     * List incoming & historical suborders for a specific store.
     */
    public function index(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $baseQuery = Suborder::query()->where('store_id', $store->id);

        return $this->buildIndexResponse($baseQuery, $request);
    }

    /**
     * Show detailed suborder view for the owning merchant.
     */
    public function show(Suborder $suborder, Request $request): JsonResponse
    {
        $suborder->loadMissing('store');
        $this->authorize('view', $suborder->store);

        $suborder->load([
            'order.customer',
            'store',
            'items.listing',
            'statusHistory.actor',
            'refundRequests',
            'negotiations',
            'driver.activeVehicle',
            'deliveryAssignments.stops',
        ]);

        return response()->json([
            'data' => new MerchantSuborderResource($suborder),
            'weight_ranges' => $this->weightRangesPayload(),
            'message' => 'Order details retrieved successfully.',
        ]);
    }

    /**
     * Transition suborder operational status via the authoritative OrderFulfillmentService.
     */
    public function updateStatus(Suborder $suborder, Request $request): JsonResponse
    {
        $suborder->loadMissing('store');
        $this->authorize('update', $suborder->store);

        $targetStatus = (string) $request->input('status');
        $requiresWeightRange = $targetStatus === 'confirmed'
            && $suborder->fulfillment_type === 'courier_delivery';

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:confirmed,in_preparation,ready_for_pickup,handed_to_courier,out_for_delivery,cancelled'],
            'notes' => ['nullable', 'string', 'max:500'],
            'weight_range' => [
                $requiresWeightRange ? 'required' : 'nullable',
                'string',
                'in:'.implode(',', WeightRange::values()),
            ],
        ]);

        $updated = $this->fulfillmentService->transitionStatus(
            suborder: $suborder,
            newStatus: $validated['status'],
            actor: $request->user(),
            actorType: 'merchant',
            notes: $validated['notes'] ?? null,
            ipAddress: $request->ip(),
            weightRange: $validated['weight_range'] ?? null,
        );

        $updated->load([
            'order.customer',
            'store',
            'items.listing',
            'statusHistory.actor',
            'refundRequests',
            'driver.activeVehicle',
            'deliveryAssignments.stops',
        ]);

        return response()->json([
            'data' => new MerchantSuborderResource($updated),
            'message' => 'Order status updated successfully.',
        ]);
    }

    /**
     * Verify store pickup OTP (delivery OTP for courier deliveries is handled by the driver app).
     */
    public function verifyDeliveryOtp(Suborder $suborder, Request $request): JsonResponse
    {
        $suborder->loadMissing('store');
        $this->authorize('update', $suborder->store);

        if ($suborder->fulfillment_type !== 'store_pickup') {
            return response()->json([
                'message' => 'Delivery OTP verification for courier orders must be completed by the driver.',
                'errors' => [
                    'fulfillment_type' => ['Only store pickup orders can be verified by the merchant.'],
                ],
            ], 422);
        }

        $validated = $request->validate([
            'delivery_otp' => ['required', 'string', 'size:6'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $completed = $this->fulfillmentService->verifyDeliveryOtpAndComplete(
            suborder: $suborder,
            otp: $validated['delivery_otp'],
            actor: $request->user(),
            notes: $validated['notes'] ?? null,
            ipAddress: $request->ip(),
        );

        $completed->load([
            'order.customer',
            'store',
            'items.listing',
            'statusHistory.actor',
            'refundRequests',
            'driver.activeVehicle',
            'deliveryAssignments.stops',
        ]);

        return response()->json([
            'data' => new MerchantSuborderResource($completed),
            'message' => 'Order pickup verified and completed successfully.',
        ]);
    }

    private function buildIndexResponse(Builder $baseQuery, Request $request): JsonResponse
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'confirmed' => (clone $baseQuery)->where('status', 'confirmed')->count(),
            'preparing' => (clone $baseQuery)->whereIn('status', ['in_preparation', 'preparing'])->count(),
            'ready' => (clone $baseQuery)->whereIn('status', ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery'])->count(),
            'delivered' => (clone $baseQuery)->whereIn('status', ['delivered', 'completed'])->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
            'disputed' => (clone $baseQuery)->where(function (Builder $q): void {
                $q->where('status', 'disputed')
                    ->orWhereHas('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'under_review']));
            })->count(),
        ];

        $query = (clone $baseQuery)->with([
            'order.customer',
            'store',
            'items.listing',
            'refundRequests',
            'negotiations',
        ]);

        if ($status === 'disputed') {
            $query->where(function (Builder $q): void {
                $q->where('status', 'disputed')
                    ->orWhereHas('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'under_review']));
            });
        } elseif ($status === 'preparing') {
            $query->whereIn('status', ['in_preparation', 'preparing']);
        } elseif ($status === 'ready') {
            $query->whereIn('status', ['ready_for_pickup', 'handed_to_courier', 'out_for_delivery']);
        } elseif ($status === 'delivered') {
            $query->whereIn('status', ['delivered', 'completed']);
        } elseif ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('suborder_number', 'like', $like)
                    ->orWhereHas('order', function (Builder $oq) use ($like): void {
                        $oq->where('order_number', 'like', $like)
                            ->orWhereHas('customer', function (Builder $cq) use ($like): void {
                                $cq->where('first_name', 'like', $like)
                                    ->orWhere('last_name', 'like', $like)
                                    ->orWhere('phone', 'like', $like);
                            });
                    });
            });
        }

        $paginator = $query->latest('id')->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => MerchantSuborderResource::collection($paginator->items()),
            'counts' => $counts,
            'weight_ranges' => $this->weightRangesPayload(),
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Merchant orders retrieved successfully.',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function weightRangesPayload(): array
    {
        return array_map(static fn (WeightRange $range): array => [
            'value' => $range->value,
            'label_ar' => $range->label('ar'),
            'label_en' => $range->label('en'),
            'estimated_kg' => $range->estimatedKg(),
            'exceeds_courier_limit' => $range->exceedsCourierLimit(),
        ], WeightRange::cases());
    }
}
