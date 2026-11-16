<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Http\Requests\PlaceCheckoutRequest;
use App\Modules\Orders\Http\Requests\QuoteCheckoutRequest;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CartService;
use App\Modules\Orders\Services\CheckoutService;
use App\Modules\Orders\Services\CustomerAddressService;
use App\Modules\Stores\Models\Governorate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
        private readonly CustomerAddressService $addressService,
    ) {}

    public function checkout(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        $cart = $this->cartService->resolveCart($user, $this->cartService->resolveSessionToken($request));
        $addresses = $this->addressService->listForUser($user);
        $selectedAddress = $addresses->first();

        $quote = $this->checkoutService->quote($cart, $selectedAddress);

        if ($quote['stores']->isEmpty()) {
            return localized_redirect('cart.index')->with(
                'error',
                app()->getLocale() === 'ar'
                    ? 'سلة التسوق فارغة، أضف منتجات أولاً للمتابعة.'
                    : 'Your shopping cart is empty. Add products before proceeding to checkout.'
            );
        }

        $governorates = Governorate::query()->with('cities')->orderBy('id')->get();

        return view('store.checkout.checkout', [
            'quote' => $quote,
            'addresses' => $addresses,
            'selectedAddress' => $selectedAddress,
            'governorates' => $governorates,
        ]);
    }

    public function quote(QuoteCheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $cart = $this->cartService->resolveCart($user);

        $address = $request->filled('address_id')
            ? CustomerAddress::query()->ownedBy($user)->find($request->integer('address_id'))
            : null;

        $quote = $this->checkoutService->quote(
            $cart,
            $address,
            (array) $request->input('fulfillments', [])
        );

        return response()->json([
            'data' => [
                'subtotal' => $quote['subtotal'],
                'shipping_fee' => $quote['shipping_fee'],
                'total_amount' => $quote['total_amount'],
                'requires_shipping_address' => $quote['requires_shipping_address'],
                'allowed_payment_methods' => $quote['allowed_payment_methods'],
                'stores' => $quote['stores']->map(fn (array $s): array => [
                    'store_id' => $s['store_id'],
                    'fulfillment_type' => $s['fulfillment_type'],
                    'shipping_fee' => $s['shipping_fee'],
                    'store_total' => $s['store_total'],
                    'quote_mode' => $s['quote_mode'],
                    'distance_km' => $s['distance_km'],
                ])->all(),
            ],
            'message' => 'Checkout quote calculated.',
        ]);
    }

    public function store(PlaceCheckoutRequest $request): RedirectResponse
    {
        $user = $request->user();
        $cart = $this->cartService->resolveCart($user);

        $address = null;
        if ($request->filled('address_id')) {
            $address = CustomerAddress::query()
                ->ownedBy($user)
                ->findOrFail($request->integer('address_id'));
        } elseif ($request->filled('new_address')) {
            $address = $this->addressService->createForUser(
                $user,
                (array) $request->input('new_address')
            );
        }

        $paymentMethod = PaymentMethod::from($request->string('payment_method')->toString());

        $order = $this->checkoutService->placeOrder(
            $user,
            $cart,
            $address,
            (array) $request->input('fulfillments', []),
            $paymentMethod,
            $request->input('customer_notes'),
            $request->ip()
        );

        return localized_redirect('checkout.confirmation', $order->public_id)
            ->with('success', app()->getLocale() === 'ar'
                ? 'تم تأكيد واستلام طلبك بنجاح!'
                : 'Your order has been placed successfully!');
    }

    public function confirmation(Request $request, string $orderNumber): View
    {
        $order = Order::query()
            ->ownedBy($request->user())
            ->where(function ($q) use ($orderNumber): void {
                $q->where('public_id', $orderNumber)
                    ->orWhere('order_number', $orderNumber);
            })
            ->with(['suborders.store.market', 'suborders.merchant', 'suborders.items', 'suborders.deliveryPriceEstimate'])
            ->firstOrFail();

        return view('store.checkout.confirmation', [
            'order' => $order,
            'orderNumber' => $order->order_number,
        ]);
    }
}
