<?php

namespace App\View\Composers;

use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Services\CartService;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Services\ShoppingModeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StoreHeaderComposer
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $memoized = null;

    public function __construct(
        private readonly CartService $cartService,
        private readonly ShoppingModeService $modeService,
        private readonly Request $request,
    ) {}

    public function compose(View $view): void
    {
        if ($this->memoized !== null) {
            $view->with($this->memoized);

            return;
        }

        $user = Auth::guard('web')->user();

        $cartCount = 0;
        $cartSubtotal = 0.0;

        if (Schema::hasTable('carts') && Schema::hasTable('cart_items')) {
            $sessionToken = session(CartService::SESSION_TOKEN_KEY);

            $cart = null;
            if ($user !== null) {
                $cart = Cart::query()->where('user_id', $user->id)->first();
            } elseif (is_string($sessionToken) && $sessionToken !== '') {
                $cart = Cart::query()
                    ->whereNull('user_id')
                    ->where('session_token', $sessionToken)
                    ->first();
            }

            if ($cart !== null) {
                $summary = $this->cartService->summarize($cart);
                $cartCount = $summary['item_count'];
                $cartSubtotal = $summary['subtotal'];
            }
        }

        $wishlistCount = 0;
        if ($user !== null && Schema::hasTable('wishlists')) {
            $wishlistCount = Wishlist::query()->where('user_id', $user->id)->count();
        }

        $deliveryLocation = session('delivery_location');
        if (! is_array($deliveryLocation) && $user !== null && Schema::hasTable('customer_addresses')) {
            $defaultAddress = CustomerAddress::query()
                ->where('user_id', $user->id)
                ->with(['governorate', 'city'])
                ->orderByDesc('is_default')
                ->latest('id')
                ->first();

            if ($defaultAddress !== null) {
                $deliveryLocation = [
                    'governorate_id' => $defaultAddress->governorate_id,
                    'city_id' => $defaultAddress->city_id,
                    'address_id' => $defaultAddress->id,
                    'label_en' => implode(', ', array_filter([
                        $defaultAddress->governorate?->name_en,
                        $defaultAddress->city?->name_en,
                    ])) ?: ($defaultAddress->title ?? 'Saved Address'),
                    'label_ar' => implode('، ', array_filter([
                        $defaultAddress->governorate?->name_ar,
                        $defaultAddress->city?->name_ar,
                    ])) ?: ($defaultAddress->title ?? 'عنوان محفوظ'),
                ];
            }
        }

        if (! is_array($deliveryLocation)) {
            $deliveryLocation = [
                'governorate_id' => null,
                'city_id' => null,
                'address_id' => null,
                'label_en' => 'Cairo, Egypt',
                'label_ar' => 'القاهرة، مصر',
            ];
        }

        $governorates = Schema::hasTable('governorates') && Schema::hasTable('cities')
            ? Governorate::query()->with('cities')->orderBy('id')->get()
            : collect();

        $savedAddresses = ($user !== null && Schema::hasTable('customer_addresses'))
            ? CustomerAddress::query()->where('user_id', $user->id)->with(['governorate', 'city'])->orderByDesc('is_default')->get()
            : collect();

        $shoppingMode = $this->modeService->determineMode($this->request);
        $activeDistrict = $this->modeService->getActiveDistrict($this->request);
        $activeShop = $this->modeService->getActiveShop($this->request);
        $availableDistricts = $this->modeService->getAvailableDistricts();
        $featuredShops = $this->modeService->getAvailableShops(6);
        $derivedDistrict = $this->modeService->deriveDistrictFromCustomerLocation($this->request);

        $this->memoized = [
            'headerCartSummary' => [
                'count' => $cartCount,
                'subtotal' => $cartSubtotal,
            ],
            'headerWishlistCount' => $wishlistCount,
            'headerDeliveryLocation' => $deliveryLocation,
            'headerGovernorates' => $governorates,
            'headerSavedAddresses' => $savedAddresses,
            'shoppingMode' => $shoppingMode,
            'activeDistrict' => $activeDistrict,
            'activeShop' => $activeShop,
            'availableDistricts' => $availableDistricts,
            'featuredShops' => $featuredShops,
            'derivedDistrict' => $derivedDistrict,
        ];

        $view->with($this->memoized);
    }
}
