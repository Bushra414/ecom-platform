<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Http\Requests\StoreRefundRequest;
use App\Modules\Orders\Http\Resources\RefundRequestResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\CustomerOrderActionService;
use Illuminate\Http\JsonResponse;

class RefundRequestController extends Controller
{
    public function __construct(
        private readonly CustomerOrderActionService $orderActionService,
    ) {}

    public function store(StoreRefundRequest $request, string $order, string $suborder): JsonResponse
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

        $refund = $this->orderActionService->requestRefund(
            $orderRecord,
            $suborderRecord,
            $request->user(),
            $request->safe()->only(['reason', 'description', 'amount']),
            $request->file('evidence', [])
        );

        return response()->json([
            'data' => new RefundRequestResource($refund->load(['order', 'suborder'])),
            'message' => 'Refund request submitted successfully.',
        ], 201);
    }
}
