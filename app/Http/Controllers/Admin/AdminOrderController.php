<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $query = Order::query()->with(['customer', 'suborders.store', 'suborders.merchant', 'items']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search): void {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('suborders', fn ($sq) => $sq->where('suborder_number', 'like', "%{$search}%"));
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        $statusCounts = Order::query()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $counts = [
            'all' => (int) $statusCounts->sum(),
            'pending' => (int) ($statusCounts[OrderStatus::Pending->value] ?? 0),
            'processing' => (int) ($statusCounts[OrderStatus::Processing->value] ?? 0),
            'completed' => (int) ($statusCounts[OrderStatus::Completed->value] ?? 0),
            'cancelled' => (int) ($statusCounts[OrderStatus::Cancelled->value] ?? 0),
        ];

        return view('admin.orders.index', compact('orders', 'status', 'search', 'counts'));
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer',
            'suborders.store.market',
            'suborders.merchant',
            'suborders.items.listing.variant.product',
            'suborders.statusHistory.actor',
            'suborders.refundRequests.customer',
            'suborders.deliveryPriceEstimate',
            'suborders.negotiations' => fn ($q) => $q->withTrashed()->with([
                'offers.sender:id,public_id,first_name,last_name',
                'messages.sender:id,public_id,first_name,last_name',
                'messages.attachedOrder',
                'messages.attachedSuborder',
                'messages.attachedListing.variant.product',
            ]),
        ]);

        return view('admin.orders.show', compact('order'));
    }

    public function cancelSuborder(
        Request $request,
        Order $order,
        Suborder $suborder,
        OrderFulfillmentService $fulfillmentService
    ): RedirectResponse {
        abort_if($suborder->order_id !== $order->id, 404);

        $request->validate([
            'notes' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $reason = $request->string('notes')->toString();

        $fulfillmentService->transitionStatus(
            $suborder,
            'cancelled',
            $request->user(),
            'admin',
            $reason,
            $request->ip()
        );

        $suborder->update([
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()->id,
            'cancellation_reason' => $reason,
        ]);

        return redirect()->back()->with(
            'success',
            app()->getLocale() === 'ar'
                ? 'تم إلغاء الشحنة وإرجاع المخزون بنجاح.'
                : 'Suborder cancelled by admin and stock restored.'
        );
    }
}
