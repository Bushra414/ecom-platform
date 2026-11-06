<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->with(['suborders.store', 'items'])
            ->latest()
            ->paginate(10);

        return view('customer.orders.index', compact('orders'));
    }

    public function show(Request $request, string $publicId): View
    {
        $order = Order::query()
            ->where('customer_id', $request->user()->id)
            ->where(function ($q) use ($publicId) {
                $q->where('public_id', $publicId)
                    ->orWhere('order_number', $publicId);
            })
            ->with(['suborders.store.market', 'suborders.merchant', 'items'])
            ->firstOrFail();

        return view('customer.orders.show', compact('order'));
    }
}
