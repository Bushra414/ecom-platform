<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function cart(Request $request): View
    {
        return view('store.checkout.cart');
    }

    public function checkout(Request $request): View
    {
        return view('store.checkout.checkout');
    }

    public function confirmation(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['suborders.store', 'suborders.merchant', 'items'])
            ->first();

        return view('store.checkout.confirmation', compact('order', 'orderNumber'));
    }
}
