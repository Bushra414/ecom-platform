<?php

namespace App\View\Composers;

use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CustomerPortalComposer
{
    /**
     * Request-scoped memoized stats keyed by user id to avoid duplicate queries across mobile/desktop sidebars.
     *
     * @var array<int, array<string, int|float>>
     */
    private array $memoized = [];

    public function compose(View $view): void
    {
        $user = Auth::guard('web')->user();

        if ($user === null) {
            return;
        }

        if (! isset($this->memoized[$user->id])) {
            $ordersCount = Schema::hasTable('orders')
                ? Order::query()->where('customer_id', $user->id)->count()
                : 0;

            $activeOrdersCount = Schema::hasTable('orders')
                ? Order::query()
                    ->where('customer_id', $user->id)
                    ->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])
                    ->count()
                : 0;

            $totalSpent = Schema::hasTable('orders')
                ? (float) Order::query()
                    ->where('customer_id', $user->id)
                    ->where('status', '!=', OrderStatus::Cancelled->value)
                    ->sum('total_amount')
                : 0.0;

            $addressesCount = Schema::hasTable('customer_addresses')
                ? CustomerAddress::query()->where('user_id', $user->id)->count()
                : 0;

            $wishlistCount = Schema::hasTable('wishlists')
                ? Wishlist::query()->where('user_id', $user->id)->count()
                : 0;

            $reviewsCount = Schema::hasTable('product_reviews')
                ? ProductReview::query()->where('user_id', $user->id)->count()
                : 0;

            $this->memoized[$user->id] = [
                'ordersCount' => $ordersCount,
                'activeOrdersCount' => $activeOrdersCount,
                'totalSpent' => round($totalSpent, 2),
                'addressesCount' => $addressesCount,
                'wishlistCount' => $wishlistCount,
                'reviewsCount' => $reviewsCount,
            ];
        }

        $view->with($this->memoized[$user->id]);
    }
}
