<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Http\Requests\CancelSuborderRequest;
use App\Modules\Orders\Http\Requests\StoreRefundRequest;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\CustomerOrderActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function __construct(
        private readonly CustomerOrderActionService $orderActionService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status', 'all')->toString();

        $orders = Order::query()
            ->ownedBy($request->user())
            ->when($statusFilter === 'active', fn ($q) => $q->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value]))
            ->when($statusFilter === 'completed', fn ($q) => $q->where('status', OrderStatus::Completed->value))
            ->when($statusFilter === 'cancelled', fn ($q) => $q->where('status', OrderStatus::Cancelled->value))
            ->with(['suborders.store.market', 'items', 'refundRequests'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('customer.orders.index', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(Request $request, string $publicId): View
    {
        $order = $this->findCustomerOrder($request, $publicId);
        $order->load([
            'suborders.store.market',
            'suborders.merchant',
            'suborders.items.listing.variant.product',
            'suborders.statusHistory',
            'suborders.refundRequests',
            'suborders.deliveryPriceEstimate',
            'items',
        ]);

        $reviewedItemIds = ProductReview::query()
            ->ownedBy($request->user())
            ->whereIn('order_item_id', $order->items->pluck('id'))
            ->pluck('order_item_id')
            ->all();

        return view('customer.orders.show', compact('order', 'reviewedItemIds'));
    }

    public function cancelSuborder(CancelSuborderRequest $request, string $orderPublicId, string $suborderPublicId): RedirectResponse
    {
        $order = $this->findCustomerOrder($request, $orderPublicId);
        $suborder = $this->findOrderSuborder($order, $suborderPublicId);

        $this->orderActionService->cancelSuborder(
            $order,
            $suborder,
            $request->user(),
            $request->string('reason')->toString(),
            $request->ip()
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم إلغاء الشحنة وإرجاع الكميات للمخزون بنجاح.'
            : 'Shipment cancelled and inventory released successfully.');
    }

    public function storeRefund(StoreRefundRequest $request, string $orderPublicId, string $suborderPublicId): RedirectResponse
    {
        $order = $this->findCustomerOrder($request, $orderPublicId);
        $suborder = $this->findOrderSuborder($order, $suborderPublicId);

        $this->orderActionService->requestRefund(
            $order,
            $suborder,
            $request->user(),
            $request->safe()->only(['reason', 'description', 'amount']),
            $request->file('evidence', [])
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم إرسال طلب الاسترجاع القانوني بنجاح، وسيتم مراجعته من المتجر.'
            : 'Your 14-day return request has been submitted and sent to the store merchant for review.');
    }

    private function findCustomerOrder(Request $request, string $identifier): Order
    {
        return Order::query()
            ->ownedBy($request->user())
            ->where(function ($q) use ($identifier): void {
                $q->where('public_id', $identifier)
                    ->orWhere('order_number', $identifier);
            })
            ->firstOrFail();
    }

    private function findOrderSuborder(Order $order, string $suborderIdentifier): Suborder
    {
        return Suborder::query()
            ->where('order_id', $order->id)
            ->where(function ($q) use ($suborderIdentifier): void {
                $q->where('public_id', $suborderIdentifier)
                    ->orWhere('suborder_number', $suborderIdentifier);
            })
            ->firstOrFail();
    }
}
