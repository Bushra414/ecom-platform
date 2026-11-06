<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the customer account hub (C-17).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $orders = Order::where('customer_id', $user->id)
            ->with(['suborders.store'])
            ->latest()
            ->take(5)
            ->get();

        $addresses = CustomerAddress::where('user_id', $user->id)->get();

        return view('customer.dashboard', [
            'user' => $user,
            'orders' => $orders,
            'addresses' => $addresses,
            'walletBalance' => 250.00,
        ]);
    }
}
