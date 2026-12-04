<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Delivery\Services\DeliveryPricingService;
use App\Modules\Delivery\Services\RouteDistanceService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Enums\FulfillmentType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Models\SuborderStatusHistory;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly RouteDistanceService $routeDistanceService,
        private readonly DeliveryPricingService $deliveryPricingService,
        private readonly CustomerAddressService $addressService,
    ) {}

    /**
     * Compute multi-store checkout quote integrating Phase 3 delivery pricing when coordinates are available.
     *
     * @param  array<string, string>  $storeFulfillments  Map of store public_id (or id) => fulfillment type value
     * @return array<string, mixed>
     */
    public function quote(Cart $cart, ?CustomerAddress $address = null, array $storeFulfillments = []): array
    {
        $summary = $this->cartService->summarize($cart);

        $activePricingConfig = DeliveryPricingConfig::query()->where('is_active', true)->latest('id')->first();
        $activeVehicleType = VehicleType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->first();

        $fallbackCourierFee = (float) config('storefront.fallback_courier_fee', 50.00);
        $selectedTypes = [];
        $totalShipping = 0.0;

        $quotedStores = $summary['stores']->map(function (array $storeGroup) use (
            $address,
            $storeFulfillments,
            $fallbackCourierFee,
            $activePricingConfig,
            $activeVehicleType,
            &$selectedTypes,
            &$totalShipping
        ): array {
            $store = $storeGroup['store'];
            $storePublicId = (string) ($storeGroup['store_id'] ?? '');
            $storeNumericId = (string) ($storeGroup['store_numeric_id'] ?? '');

            $rawChoice = $storeFulfillments[$storePublicId]
                ?? $storeFulfillments[$storeNumericId]
                ?? FulfillmentType::CourierDelivery->value;

            $fulfillment = FulfillmentType::tryFrom((string) $rawChoice) ?? FulfillmentType::CourierDelivery;
            $selectedTypes[] = $fulfillment;

            $shippingFee = 0.0;
            $quoteMode = 'store_pickup';
            $distanceKm = null;
            $durationMinutes = null;
            $breakdown = null;
            $estimateParams = null;

            if ($fulfillment === FulfillmentType::CourierDelivery) {
                $storeLocation = $store?->location;
                $canComputeDistance = $storeLocation !== null
                    && $storeLocation->latitude !== null
                    && $storeLocation->longitude !== null
                    && $address !== null
                    && $address->hasCoordinates();

                if ($canComputeDistance) {
                    $distanceKm = $this->routeDistanceService->calculateDistanceKm(
                        (float) $storeLocation->latitude,
                        (float) $storeLocation->longitude,
                        (float) $address->latitude,
                        (float) $address->longitude
                    );
                    $durationMinutes = $this->routeDistanceService->estimateDurationMinutes($distanceKm);

                    $coords = [
                        'merchant_lat' => (float) $storeLocation->latitude,
                        'merchant_lng' => (float) $storeLocation->longitude,
                        'customer_lat' => (float) $address->latitude,
                        'customer_lng' => (float) $address->longitude,
                    ];

                    $estimate = $this->deliveryPricingService->estimateForDistance(
                        distanceKm: $distanceKm,
                        durationMinutes: $durationMinutes,
                        coordinates: $coords,
                        vehicleType: $activeVehicleType,
                        pricingConfig: $activePricingConfig,
                        persist: false
                    );

                    if ($estimate !== null) {
                        $shippingFee = round((float) $estimate->suggested_price, 2);
                        $quoteMode = 'distance_pricing';
                        $breakdown = $estimate->breakdown_json;
                        $estimateParams = [
                            'distance_km' => $distanceKm,
                            'duration_minutes' => $durationMinutes,
                            'coordinates' => $coords,
                        ];
                    } else {
                        $shippingFee = round($fallbackCourierFee, 2);
                        $quoteMode = 'standard_flat_rate';
                    }
                } else {
                    $shippingFee = round($fallbackCourierFee, 2);
                    $quoteMode = 'standard_flat_rate';
                }
            }

            $totalShipping += $shippingFee;

            return array_merge($storeGroup, [
                'fulfillment_type' => $fulfillment->value,
                'fulfillment_label' => $fulfillment->label(),
                'shipping_fee' => $shippingFee,
                'store_total' => round((float) $storeGroup['subtotal'] + $shippingFee, 2),
                'quote_mode' => $quoteMode,
                'distance_km' => $distanceKm,
                'duration_minutes' => $durationMinutes,
                'delivery_breakdown' => $breakdown,
                'estimate_params' => $estimateParams,
            ]);
        })->values();

        $allowedPaymentMethods = collect(PaymentMethod::cases())
            ->filter(fn (PaymentMethod $method): bool => $method->supportsFulfillments($selectedTypes))
            ->map(fn (PaymentMethod $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
            ])
            ->values()
            ->all();

        $subtotal = (float) $summary['subtotal'];
        $shippingTotal = round($totalShipping, 2);

        return [
            'cart' => $cart,
            'cart_id' => $summary['cart_id'],
            'currency' => $summary['currency'],
            'item_count' => $summary['item_count'],
            'unique_count' => $summary['unique_count'],
            'has_blocking_issues' => $summary['has_blocking_issues'],
            'requires_shipping_address' => collect($selectedTypes)->contains(
                fn (FulfillmentType $type): bool => $type === FulfillmentType::CourierDelivery
            ),
            'stores' => $quotedStores,
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingTotal,
            'discount_amount' => 0.0,
            'total_amount' => round($subtotal + $shippingTotal, 2),
            'allowed_payment_methods' => $allowedPaymentMethods,
            'active_pricing_config' => $activePricingConfig,
            'active_vehicle_type' => $activeVehicleType,
        ];
    }

    /**
     * Atomically place a multi-store order, locking inventory and logging audit/stock movements.
     *
     * @param  array<string, string>  $storeFulfillments
     * @param  array<string, mixed>|null  $newAddressData
     */
    public function placeOrder(
        User $customer,
        Cart $cart,
        ?CustomerAddress $address,
        array $storeFulfillments,
        PaymentMethod $paymentMethod,
        ?string $customerNotes = null,
        ?string $ipAddress = null,
        ?array $newAddressData = null
    ): Order {
        return DB::transaction(function () use (
            $customer,
            $cart,
            $address,
            $storeFulfillments,
            $paymentMethod,
            $customerNotes,
            $ipAddress,
            $newAddressData
        ): Order {
            $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            if ($address === null && ! empty($newAddressData)) {
                $address = $this->addressService->createForUser($customer, $newAddressData);
            }

            $quote = $this->quote($lockedCart, $address, $storeFulfillments);

            if ($quote['stores']->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => [app()->getLocale() === 'ar'
                        ? 'سلة التسوق فارغة.'
                        : 'Your shopping cart is empty.'],
                ]);
            }

            if ($quote['requires_shipping_address'] && ($address === null || $address->user_id !== $customer->id)) {
                throw ValidationException::withMessages([
                    'address_id' => [app()->getLocale() === 'ar'
                        ? 'يرجى اختيار عنوان توصيل صحيح لطلبات الشحن المنزلي.'
                        : 'Please select a valid delivery address for courier delivery orders.'],
                ]);
            }

            $selectedFulfillments = $quote['stores']
                ->map(fn (array $group): FulfillmentType => FulfillmentType::from($group['fulfillment_type']))
                ->all();

            if (! $paymentMethod->supportsFulfillments($selectedFulfillments)) {
                throw ValidationException::withMessages([
                    'payment_method' => [app()->getLocale() === 'ar'
                        ? 'الدفع داخل المحل متاح فقط عندما تكون جميع الشحنات استلاماً من الفرع.'
                        : 'Cash at Store Counter is only available when every store branch uses In-Store Pickup.'],
                ]);
            }

            $listingIds = $quote['stores']
                ->flatMap(fn (array $group) => collect($group['items'])->pluck('cart_item.listing_id'))
                ->unique()
                ->sort()
                ->values()
                ->all();

            $lockedListings = Listing::query()
                ->with('discounts')
                ->whereIn('id', $listingIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validate inventory and re-price lines inside the lock before writing
            $orderSubtotal = 0.0;
            $orderShipping = 0.0;
            $preparedStores = [];

            foreach ($quote['stores'] as $group) {
                $store = $group['store'];
                if (
                    $store === null
                    || $store->status !== StoreStatus::Active
                    || $store->verification_status !== StoreVerificationStatus::Verified
                ) {
                    $storeTitle = $store?->name_en ?? $store?->name_ar ?? 'Store';
                    throw ValidationException::withMessages([
                        'cart' => [app()->getLocale() === 'ar'
                            ? "المتجر ({$storeTitle}) غير متاح حالياً لاستقبال الطلبات."
                            : "Store ({$storeTitle}) is currently unavailable to accept orders."],
                    ]);
                }

                $storeSubtotal = 0.0;
                $preparedItems = [];

                foreach ($group['items'] as $line) {
                    $cartItem = $line['cart_item'];
                    $listing = $lockedListings->get($cartItem->listing_id);

                    if ($listing === null || $listing->status !== ListingStatus::Active || $listing->visibility !== ListingVisibility::Public) {
                        $title = $line['product']?->name ?? 'Product';
                        throw ValidationException::withMessages([
                            'cart' => [app()->getLocale() === 'ar'
                                ? "المنتج ({$title}) لم يعد متاحاً للشراء."
                                : "Product ({$title}) is no longer active for purchase."],
                        ]);
                    }

                    if ($listing->stock_quantity < $cartItem->quantity) {
                        $title = $line['product']?->name ?? 'Product';
                        throw ValidationException::withMessages([
                            'cart' => [app()->getLocale() === 'ar'
                                ? "الكمية المطلوبة من ({$title}) غير متوفرة. المتاح: {$listing->stock_quantity}."
                                : "Insufficient stock for ({$title}). Available: {$listing->stock_quantity}."],
                        ]);
                    }

                    $unitPrice = round((float) $listing->effective_price, 4);
                    $lineTotal = round($unitPrice * $cartItem->quantity, 2);
                    $storeSubtotal += $lineTotal;

                    $preparedItems[] = [
                        'listing' => $listing,
                        'variant' => $line['listing']?->variant,
                        'product' => $line['product'],
                        'quantity' => $cartItem->quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $lineTotal,
                        'selected_color' => $cartItem->selected_color,
                    ];
                }

                $shippingFee = round((float) $group['shipping_fee'], 4);
                $estimateId = null;

                if ($group['quote_mode'] === 'distance_pricing' && ! empty($group['estimate_params'])) {
                    $params = $group['estimate_params'];
                    $persistedEstimate = $this->deliveryPricingService->estimateForDistance(
                        distanceKm: (float) $params['distance_km'],
                        durationMinutes: (float) $params['duration_minutes'],
                        coordinates: $params['coordinates'],
                        vehicleType: $quote['active_vehicle_type'] ?? null,
                        pricingConfig: $quote['active_pricing_config'] ?? null,
                        persist: true
                    );
                    if ($persistedEstimate !== null) {
                        $estimateId = $persistedEstimate->id;
                        $shippingFee = round((float) $persistedEstimate->suggested_price, 4);
                    }
                }

                $orderSubtotal += $storeSubtotal;
                $orderShipping += $shippingFee;

                $preparedStores[] = [
                    'store' => $group['store'],
                    'fulfillment_type' => $group['fulfillment_type'],
                    'subtotal' => round($storeSubtotal, 4),
                    'shipping_fee' => $shippingFee,
                    'total_amount' => round($storeSubtotal + $shippingFee, 4),
                    'delivery_price_estimate_id' => $estimateId,
                    'items' => $preparedItems,
                ];
            }

            $addressSnapshot = null;
            if ($address !== null) {
                $address->loadMissing(['governorate', 'city']);
                $addressSnapshot = [
                    'title' => $address->title,
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'governorate' => $address->governorate?->name_en,
                    'governorate_ar' => $address->governorate?->name_ar,
                    'city' => $address->city?->name_en,
                    'city_ar' => $address->city?->name_ar,
                    'street_address' => $address->street_address,
                    'building_no' => $address->building_no,
                    'floor_no' => $address->floor_no,
                    'apartment_no' => $address->apartment_no,
                    'landmark' => $address->landmark,
                    'latitude' => $address->latitude,
                    'longitude' => $address->longitude,
                ];
            }

            $order = Order::create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'status' => OrderStatus::Pending,
                'payment_status' => 'pending',
                'payment_method' => $paymentMethod->value,
                'subtotal' => round($orderSubtotal, 4),
                'shipping_fee' => round($orderShipping, 4),
                'discount_amount' => 0,
                'total_amount' => round($orderSubtotal + $orderShipping, 4),
                'shipping_address' => $addressSnapshot,
                'customer_notes' => $customerNotes,
            ]);

            foreach ($preparedStores as $storeData) {
                $store = $storeData['store'];
                $fulfillment = $storeData['fulfillment_type'];

                $suborder = Suborder::create([
                    'order_id' => $order->id,
                    'merchant_id' => $store->merchant_id,
                    'store_id' => $store->id,
                    'status' => 'pending',
                    'fulfillment_type' => $fulfillment,
                    'pickup_code' => $fulfillment === FulfillmentType::StorePickup->value
                        ? 'PK-'.strtoupper(Str::random(6))
                        : null,
                    'subtotal' => $storeData['subtotal'],
                    'shipping_fee' => $storeData['shipping_fee'],
                    'delivery_price_estimate_id' => $storeData['delivery_price_estimate_id'],
                    'total_amount' => $storeData['total_amount'],
                ]);

                SuborderStatusHistory::create([
                    'suborder_id' => $suborder->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'actor_id' => $customer->id,
                    'actor_type' => 'customer',
                    'notes' => $fulfillment === FulfillmentType::StorePickup->value
                        ? 'Order placed for in-store counter pickup.'
                        : 'Order placed for courier delivery.',
                    'ip_address' => $ipAddress,
                    'created_at' => now(),
                ]);

                foreach ($storeData['items'] as $itemData) {
                    /** @var Listing $listing */
                    $listing = $itemData['listing'];
                    $product = $itemData['product'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'suborder_id' => $suborder->id,
                        'listing_id' => $listing->id,
                        'product_variant_id' => $listing->product_variant_id,
                        'product_name_ar' => $product?->name_ar ?? 'منتج',
                        'product_name_en' => $product?->name_en ?? $product?->name_ar,
                        'unit_price' => $itemData['unit_price'],
                        'quantity' => $itemData['quantity'],
                        'total_price' => $itemData['total_price'],
                        'selected_color' => $itemData['selected_color'] ?? null,
                    ]);

                    $before = $listing->stock_quantity;
                    $after = $before - $itemData['quantity'];

                    $listing->update([
                        'stock_quantity' => $after,
                    ]);

                    InventoryMovement::create([
                        'listing_id' => $listing->id,
                        'store_id' => $listing->store_id,
                        'merchant_id' => $listing->merchant_id,
                        'user_id' => $customer->id,
                        'change_type' => 'sale',
                        'quantity_before' => $before,
                        'quantity_delta' => -$itemData['quantity'],
                        'quantity_after' => $after,
                        'reason' => 'Customer checkout order #'.$order->order_number.' ('.$suborder->suborder_number.')',
                        'reference_id' => $suborder->public_id,
                        'reference_type' => Suborder::class,
                    ]);
                }
            }

            $this->cartService->clear($cart);

            return $order->fresh(['suborders.store.market', 'suborders.items', 'suborders.deliveryPriceEstimate']);
        });
    }

    private function generateUniqueOrderNumber(): string
    {
        do {
            $number = 'ORD-SHB-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
