<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Http\Requests\PlaceCheckoutRequest;
use App\Modules\Orders\Http\Requests\QuoteCheckoutRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Services\CartService;
use App\Modules\Orders\Services\CheckoutService;
use App\Modules\Orders\Services\CustomerAddressService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
        private readonly CustomerAddressService $addressService,
    ) {}

    public function quote(QuoteCheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $cart = $this->cartService->resolveCart($user);

        $address = $request->filled('address_id')
            ? CustomerAddress::query()->ownedBy($user)->find($request->integer('address_id'))
            : CustomerAddress::query()->ownedBy($user)->orderByDesc('is_default')->first();

        $quote = $this->checkoutService->quote(
            $cart,
            $address,
            (array) $request->input('fulfillments', [])
        );

        return response()->json([
            'data' => [
                'currency' => $quote['currency'],
                'subtotal' => $quote['subtotal'],
                'shipping_fee' => $quote['shipping_fee'],
                'discount_amount' => $quote['discount_amount'],
                'total_amount' => $quote['total_amount'],
                'requires_shipping_address' => $quote['requires_shipping_address'],
                'allowed_payment_methods' => $quote['allowed_payment_methods'],
                'stores' => $quote['stores']->map(fn (array $s): array => [
                    'store_id' => $s['store_id'],
                    'store_name_ar' => $s['store_name_ar'],
                    'store_name_en' => $s['store_name_en'],
                    'fulfillment_type' => $s['fulfillment_type'],
                    'subtotal' => $s['subtotal'],
                    'shipping_fee' => $s['shipping_fee'],
                    'store_total' => $s['store_total'],
                    'quote_mode' => $s['quote_mode'],
                    'distance_km' => $s['distance_km'],
                ])->all(),
            ],
            'message' => 'Checkout quote calculated successfully.',
        ]);
    }

    public function store(PlaceCheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $cart = $this->cartService->resolveCart($user);

        $address = null;
        $newAddressData = null;
        if ($request->filled('address_id')) {
            $address = CustomerAddress::query()->ownedBy($user)->findOrFail($request->integer('address_id'));
        } elseif ($request->filled('new_address')) {
            $newAddressData = (array) $request->input('new_address');
        }

        $paymentMethod = PaymentMethod::from($request->string('payment_method')->toString());

        $order = $this->checkoutService->placeOrder(
            $user,
            $cart,
            $address,
            (array) $request->input('fulfillments', []),
            $paymentMethod,
            $request->input('customer_notes'),
            $request->ip(),
            $newAddressData
        );

        return response()->json([
            'data' => new OrderResource($order->load([
                'suborders.store.market',
                'suborders.items.listing.media',
                'suborders.items.listing.variant.product',
                'suborders.deliveryPriceEstimate',
            ])),
            'message' => 'Order placed successfully.',
        ], 201);
    }
}
