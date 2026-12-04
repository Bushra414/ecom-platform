<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CustomerAddressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly CustomerAddressService $addressService,
    ) {}

    /**
     * Display the customer account hub (C-17).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $orders = Order::query()
            ->ownedBy($user)
            ->with(['suborders.store.market', 'items', 'refundRequests'])
            ->latest('id')
            ->take(5)
            ->get();

        $addresses = $this->addressService->listForUser($user);

        $ordersCount = Order::query()->ownedBy($user)->count();
        $activeOrdersCount = Order::query()
            ->ownedBy($user)
            ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])
            ->count();
        $totalSpent = round((float) Order::query()
            ->ownedBy($user)
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->sum('total_amount'), 2);
        $wishlistCount = Wishlist::query()->ownedBy($user)->count();
        $reviewsCount = ProductReview::query()->ownedBy($user)->count();

        return view('customer.dashboard', [
            'user' => $user,
            'orders' => $orders,
            'addresses' => $addresses,
            'ordersCount' => $ordersCount,
            'activeOrdersCount' => $activeOrdersCount,
            'totalSpent' => $totalSpent,
            'wishlistCount' => $wishlistCount,
            'reviewsCount' => $reviewsCount,
        ]);
    }
}
