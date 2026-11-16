<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Http\Requests\CancelSuborderRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Http\Resources\SuborderResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\CustomerOrderActionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly CustomerOrderActionService $orderActionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $statusFilter = $request->string('status', 'all')->toString();

        $orders = Order::query()
            ->ownedBy($request->user())
            ->when($statusFilter === 'active', fn ($q) => $q->whereNotIn('status', ['completed', 'cancelled']))
            ->when($statusFilter === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when($statusFilter === 'cancelled', fn ($q) => $q->where('status', 'cancelled'))
            ->with(['suborders.store.market', 'suborders.items'])
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 15), 50));

        return response()->json([
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
            'message' => 'Orders retrieved successfully.',
        ]);
    }

    public function show(Request $request, string $order): JsonResponse
    {
        $record = Order::query()
            ->ownedBy($request->user())
            ->where(function ($q) use ($order): void {
                $q->where('public_id', $order)
                    ->orWhere('order_number', $order);
            })
            ->with([
                'suborders.store.market',
                'suborders.items.listing.variant.product',
                'suborders.statusHistory',
                'suborders.refundRequests',
                'suborders.deliveryPriceEstimate',
            ])
            ->firstOrFail();

        return response()->json([
            'data' => new OrderResource($record),
            'message' => 'Order details retrieved successfully.',
        ]);
    }

    public function cancelSuborder(CancelSuborderRequest $request, string $order, string $suborder): JsonResponse
    {
        $orderRecord = Order::query()
            ->ownedBy($request->user())
            ->where(function ($q) use ($order): void {
                $q->where('public_id', $order)->orWhere('order_number', $order);
            })
            ->firstOrFail();

        $suborderRecord = Suborder::query()
            ->where('order_id', $orderRecord->id)
            ->where(function ($q) use ($suborder): void {
                $q->where('public_id', $suborder)->orWhere('suborder_number', $suborder);
            })
            ->firstOrFail();

        $updated = $this->orderActionService->cancelSuborder(
            $orderRecord,
            $suborderRecord,
            $request->user(),
            $request->string('reason')->toString(),
            $request->ip()
        );

        return response()->json([
            'data' => new SuborderResource($updated),
            'message' => 'Suborder cancelled successfully.',
        ]);
    }
}
