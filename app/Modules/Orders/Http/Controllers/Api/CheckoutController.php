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
                'quote_token' => $quote['quote_token'],
                'config_version' => $quote['config_version'],
                'subtotal' => $quote['subtotal'],
                'merchandise_subtotal' => $quote['merchandise_subtotal'],
                'shipping_fee' => $quote['shipping_fee'],
                'delivery_distance_km' => $quote['delivery_distance_km'],
                'distance_source' => $quote['distance_source'],
                'rate_per_km' => $quote['rate_per_km'],
                'delivery_rate_per_km' => $quote['delivery_rate_per_km'],
                'gross_delivery_cost' => $quote['gross_delivery_cost'],
                'subsidy_applied' => $quote['subsidy_applied'],
                'platform_subsidy' => $quote['platform_subsidy'],
                'subsidy_amount' => $quote['subsidy_amount'],
                'customer_contribution' => $quote['customer_contribution'],
                'customer_delivery_contribution' => $quote['customer_delivery_contribution'],
                'applied_subsidy_rule' => $quote['applied_subsidy_rule'],
                'subsidy_tier' => $quote['subsidy_tier'],
                'subsidy_percentage' => $quote['subsidy_percentage'],
                'subsidy_cap' => $quote['subsidy_cap'],
                'cap_applied' => $quote['cap_applied'],
                'missing_tier' => $quote['missing_tier'],
                'total_weight' => $quote['total_weight_kg'],
                'total_weight_kg' => $quote['total_weight_kg'],
                'courier_weight_kg' => $quote['courier_weight_kg'],
                'max_weight_kg' => $quote['max_weight_kg'],
                'weight_eligible' => $quote['weight_eligible'],
                'weight_violation_message' => $quote['weight_violation_message'],
                'discount_amount' => $quote['discount_amount'],
                'total_amount' => $quote['total_amount'],
                'total_payable' => $quote['total_amount'],
                'requires_shipping_address' => $quote['requires_shipping_address'],
                'allowed_payment_methods' => $quote['allowed_payment_methods'],
                'stores' => $quote['stores']->map(fn (array $s): array => [
                    'store_id' => $s['store_id'],
                    'store_name_ar' => $s['store_name_ar'],
                    'store_name_en' => $s['store_name_en'],
                    'fulfillment_type' => $s['fulfillment_type'],
                    'subtotal' => $s['subtotal'],
                    'shipping_fee' => $s['shipping_fee'],
                    'estimated_weight_kg' => $s['estimated_weight_kg'] ?? 0,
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
            $newAddressData,
            $request->input('quote_token')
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
