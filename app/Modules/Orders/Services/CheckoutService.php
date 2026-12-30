<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Delivery\Services\CustomerDeliveryPricingService;
use App\Modules\Delivery\Services\DeliveryPricingService;
use App\Modules\Delivery\Services\RouteDistanceService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Negotiations\Enums\NegotiationStatus;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Negotiations\Services\NegotiationService;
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
use App\Notifications\CustomerOrderPlaced;
use App\Services\Settings\PlatformSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public const MAX_CUSTOMER_DELIVERY_FEE = 30.0;

    public const COD_FEE = 12.0;

    public const FREE_SHIPPING_THRESHOLD = 2000.0;

    public function __construct(
        private readonly CartService $cartService,
        private readonly RouteDistanceService $routeDistanceService,
        private readonly DeliveryPricingService $deliveryPricingService,
        private readonly CustomerAddressService $addressService,
        private readonly CustomerDeliveryPricingService $customerDeliveryPricingService,
        private readonly PlatformSettingsService $platformSettings,
    ) {}

    /**
     * Compute multi-store checkout quote integrating the customer delivery pricing model
     * (11 EGP/km configurable rate, 20 kg configurable weight limit, and active platform subsidy rules).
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
        $ratePerKm = $this->platformSettings->getFloat('delivery.rate_per_km', 11.00);
        $maxWeightKg = $this->platformSettings->getFloat('delivery.max_weight_kg', 20.00);
        $subsidiesEnabled = $this->platformSettings->getBool('delivery.subsidies_enabled', true);

        $selectedTypes = [];
        $courierGroups = [];

        $preparedStores = $summary['stores']->map(function (array $storeGroup) use (
            $storeFulfillments,
            &$selectedTypes,
            &$courierGroups
        ): array {
            $store = $storeGroup['store'];
            $storePublicId = (string) ($storeGroup['store_id'] ?? '');
            $storeNumericId = (string) ($storeGroup['store_numeric_id'] ?? '');

            $rawChoice = $storeFulfillments[$storePublicId]
                ?? $storeFulfillments[$storeNumericId]
                ?? FulfillmentType::CourierDelivery->value;

            $fulfillment = FulfillmentType::tryFrom((string) $rawChoice) ?? FulfillmentType::CourierDelivery;
            $selectedTypes[] = $fulfillment;

            $prepared = array_merge($storeGroup, [
                'fulfillment_enum' => $fulfillment,
                'fulfillment_type' => $fulfillment->value,
                'fulfillment_label' => $fulfillment->label(),
            ]);

            if ($fulfillment === FulfillmentType::CourierDelivery) {
                $courierGroups[] = $prepared;
            }

            return $prepared;
        })->values();

        $courierCount = count($courierGroups);
        $courierWeightKg = round((float) collect($courierGroups)->sum('estimated_weight_kg'), 3);
        $courierSubtotal = round((float) collect($courierGroups)->sum('subtotal'), 2);
        $totalCartWeightKg = round((float) ($summary['estimated_weight_kg'] ?? 0), 3);

        $weightEligible = $courierCount === 0 || $courierWeightKg <= $maxWeightKg;
        $weightViolationMessage = null;
        if (! $weightEligible) {
            $weightViolationMessage = app()->getLocale() === 'ar'
                ? "إجمالي وزن شحنات التوصيل ({$courierWeightKg} كجم) يتجاوز الحد الأقصى المسموح به للتوصيل ({$maxWeightKg} كجم). يرجى تقسيم الطلب أو اختيار الاستلام من الفرع لأحد المتاجر."
                : "Total courier delivery weight ({$courierWeightKg} kg) exceeds the maximum allowed weight ({$maxWeightKg} kg). Please split the order or switch a shipment to In-Store Pickup.";
        }

        $grossDeliveryCost = 0.0;
        $platformSubsidy = 0.0;
        $customerContribution = 0.0;
        $deliveryDistanceKm = null;
        $distanceSource = $courierCount === 0 ? 'store_pickup' : 'standard_flat_rate';
        $appliedRule = null;
        $appliedSubsidyRuleId = null;
        $subsidyPercentage = 0.0;
        $subsidyCap = null;
        $capApplied = false;
        $missingTier = false;
        $configVersion = $this->customerDeliveryPricingService->currentConfigVersion();

        $allCourierStoresHaveCoords = $courierCount > 0
            && $address !== null
            && $address->hasCoordinates()
            && collect($courierGroups)->every(function (array $group): bool {
                $loc = $group['store']?->location;

                return $loc !== null && $loc->latitude !== null && $loc->longitude !== null;
            });

        $storePricingMap = [];

        if ($allCourierStoresHaveCoords) {
            $pickupLocations = collect($courierGroups)->map(function (array $group): array {
                $loc = $group['store']->location;

                return [
                    'store_id' => (string) $group['store_id'],
                    'lat' => (float) $loc->latitude,
                    'lng' => (float) $loc->longitude,
                    'label' => (string) ($group['store_name_en'] ?? $group['store_name_ar'] ?? 'Store'),
                ];
            })->values()->all();

            $pricing = $this->customerDeliveryPricingService->calculate(
                pickupLocations: $pickupLocations,
                customerLat: (float) $address->latitude,
                customerLng: (float) $address->longitude,
                merchandiseSubtotal: $courierSubtotal > 0 ? $courierSubtotal : (float) $summary['subtotal'],
                totalWeightKg: $courierWeightKg,
            );

            $grossDeliveryCost = (float) $pricing['gross_delivery_cost'];
            $platformSubsidy = (float) $pricing['platform_subsidy'];
            $customerContribution = (float) $pricing['customer_contribution'];
            $deliveryDistanceKm = (float) $pricing['delivery_distance_km'];
            $distanceSource = (string) $pricing['distance_source'];
            $appliedRule = $pricing['applied_rule'];
            $appliedSubsidyRuleId = $pricing['applied_subsidy_rule_id'] ?? null;
            $subsidyPercentage = (float) ($pricing['subsidy_percentage'] ?? 0.0);
            $subsidyCap = $pricing['subsidy_cap'] ?? null;
            $capApplied = (bool) ($pricing['cap_applied'] ?? false);
            $missingTier = (bool) ($pricing['missing_tier'] ?? false);
            $configVersion = (string) ($pricing['config_version'] ?? $configVersion);

            $remainingCustomerFee = $customerContribution;
            $distanceEntries = $pricing['store_distances'] ?? [];
            $totalDistForSplit = max(0.0001, (float) collect($distanceEntries)->sum('distance_km'));

            foreach ($courierGroups as $idx => $group) {
                $sid = (string) $group['store_id'];
                $storeDistKm = (float) ($distanceEntries[$idx]['distance_km'] ?? 0.0);
                $isLast = $idx === ($courierCount - 1);

                $storeFee = $isLast
                    ? round(max(0.0, $remainingCustomerFee), 2)
                    : round($customerContribution * ($storeDistKm / $totalDistForSplit), 2);
                $remainingCustomerFee = round($remainingCustomerFee - $storeFee, 2);

                $loc = $group['store']->location;
                $durationMinutes = $this->routeDistanceService->estimateDurationMinutes($storeDistKm);

                $storePricingMap[$sid] = [
                    'shipping_fee' => 0.0,
                    'quote_mode' => 'customer_distance_model',
                    'distance_km' => round($storeDistKm, 3),
                    'duration_minutes' => $durationMinutes,
                    'delivery_breakdown' => [
                        'rate_per_km' => $ratePerKm,
                        'gross_share' => round($storeDistKm * $ratePerKm, 2),
                        'distance_source' => $distanceSource,
                    ],
                    'estimate_params' => [
                        'distance_km' => $storeDistKm,
                        'duration_minutes' => $durationMinutes,
                        'coordinates' => [
                            'merchant_lat' => (float) $loc->latitude,
                            'merchant_lng' => (float) $loc->longitude,
                            'customer_lat' => (float) $address->latitude,
                            'customer_lng' => (float) $address->longitude,
                        ],
                    ],
                ];
            }
        } elseif ($courierCount > 0) {
            $grossDeliveryCost = round($fallbackCourierFee, 2);
            $tierResult = $this->customerDeliveryPricingService->applyTierToGrossCost(
                $grossDeliveryCost,
                $courierSubtotal
            );
            $platformSubsidy = (float) $tierResult['platform_subsidy'];
            $customerContribution = (float) $tierResult['customer_contribution'];
            $appliedRule = $tierResult['applied_rule'];
            $appliedSubsidyRuleId = $tierResult['applied_subsidy_rule_id'] ?? null;
            $subsidyPercentage = (float) ($tierResult['subsidy_percentage'] ?? 0.0);
            $subsidyCap = $tierResult['subsidy_cap'] ?? null;
            $capApplied = (bool) ($tierResult['cap_applied'] ?? false);
            $missingTier = (bool) ($tierResult['missing_tier'] ?? false);

            $remainingFee = $customerContribution;
            foreach ($courierGroups as $idx => $group) {
                $sid = (string) $group['store_id'];
                $isLast = $idx === ($courierCount - 1);
                $storeFee = $isLast
                    ? round(max(0.0, $remainingFee), 2)
                    : round($customerContribution / $courierCount, 2);
                $remainingFee = round($remainingFee - $storeFee, 2);

                $storePricingMap[$sid] = [
                    'shipping_fee' => 0.0,
                    'quote_mode' => 'standard_flat_rate',
                    'distance_km' => null,
                    'duration_minutes' => null,
                    'delivery_breakdown' => null,
                    'estimate_params' => null,
                ];
            }
        }

        $quotedStores = $preparedStores->map(function (array $group) use ($storePricingMap): array {
            $sid = (string) ($group['store_id'] ?? '');
            $pricing = $storePricingMap[$sid] ?? [
                'shipping_fee' => 0.0,
                'quote_mode' => 'store_pickup',
                'distance_km' => null,
                'duration_minutes' => null,
                'delivery_breakdown' => null,
                'estimate_params' => null,
            ];

            unset($group['fulfillment_enum']);

            return array_merge($group, [
                'shipping_fee' => $pricing['shipping_fee'],
                'store_total' => round((float) $group['subtotal'] + $pricing['shipping_fee'], 2),
                'quote_mode' => $pricing['quote_mode'],
                'distance_km' => $pricing['distance_km'],
                'duration_minutes' => $pricing['duration_minutes'],
                'delivery_breakdown' => $pricing['delivery_breakdown'],
                'estimate_params' => $pricing['estimate_params'],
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

        $settings = app(PlatformSettingsService::class);
        $maxCustomerFee = (float) $settings->get('delivery.max_customer_fee', self::MAX_CUSTOMER_DELIVERY_FEE);
        $codFeeRate = (float) $settings->get('delivery.cod_fee', self::COD_FEE);
        $freeShippingThreshold = (float) $settings->get('delivery.free_shipping_threshold', self::FREE_SHIPPING_THRESHOLD);

        $subtotal = (float) $summary['subtotal'];
        $courierSubtotal = (float) $quotedStores
            ->where('fulfillment_type', FulfillmentType::CourierDelivery->value)
            ->sum('subtotal');
        $freeShippingApplied = $courierCount > 0 && $freeShippingThreshold > 0 && $courierSubtotal >= $freeShippingThreshold;
        $shippingTotal = $freeShippingApplied
            ? 0.0
            : ($maxCustomerFee > 0
                ? round(min($customerContribution, $maxCustomerFee), 2)
                : round($customerContribution, 2));
        if ($courierCount > 0 && $grossDeliveryCost > $shippingTotal) {
            $platformSubsidy = round($grossDeliveryCost - $shippingTotal, 2);
        }
        $quoteToken = (string) Str::ulid();
        $fingerprint = $this->buildQuoteFingerprint($quotedStores->all(), $address, $configVersion);

        Cache::put("checkout_quote:{$quoteToken}", [
            'user_id' => $cart->user_id,
            'config_version' => $configVersion,
            'fingerprint' => $fingerprint,
        ], now()->addMinutes(15));

        return [
            'cart' => $cart,
            'cart_id' => $summary['cart_id'],
            'quote_token' => $quoteToken,
            'config_version' => $configVersion,
            'currency' => $summary['currency'],
            'item_count' => $summary['item_count'],
            'unique_count' => $summary['unique_count'],
            'has_blocking_issues' => $summary['has_blocking_issues'] || ! $weightEligible,
            'requires_shipping_address' => $courierCount > 0,
            'stores' => $quotedStores,
            'subtotal' => $subtotal,
            'merchandise_subtotal' => $subtotal,
            'shipping_fee' => $shippingTotal,
            'delivery_distance_km' => $deliveryDistanceKm,
            'distance_source' => $distanceSource,
            'rate_per_km' => round($ratePerKm, 2),
            'delivery_rate_per_km' => round($ratePerKm, 2),
            'gross_delivery_cost' => round($grossDeliveryCost, 2),
            'subsidy_applied' => $platformSubsidy > 0,
            'platform_subsidy' => round($platformSubsidy, 2),
            'subsidy_amount' => round($platformSubsidy, 2),
            'customer_contribution' => $shippingTotal,
            'customer_delivery_contribution' => $shippingTotal,
            'applied_subsidy_rule_id' => $appliedSubsidyRuleId,
            'applied_subsidy_rule' => $appliedRule,
            'subsidy_tier' => $appliedRule,
            'subsidy_percentage' => $subsidyPercentage,
            'subsidy_cap' => $subsidyCap,
            'cap_applied' => $capApplied,
            'missing_tier' => $missingTier,
            'total_weight_kg' => $courierCount > 0 ? $courierWeightKg : $totalCartWeightKg,
            'courier_weight_kg' => $courierWeightKg,
            'max_weight_kg' => round($maxWeightKg, 2),
            'weight_eligible' => $weightEligible,
            'weight_violation_message' => $weightViolationMessage,
            'discount_amount' => 0.0,
            'total_amount' => round($subtotal + $shippingTotal, 2),
            'cod_fee' => round(max(0.0, $codFeeRate), 2),
            'customer_delivery_fee_cap' => round(max(0.0, $maxCustomerFee), 2),
            'free_shipping_threshold' => round(max(0.0, $freeShippingThreshold), 2),
            'free_shipping_applied' => $freeShippingApplied,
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
        ?array $newAddressData = null,
        ?string $quoteToken = null,
    ): Order {
        return DB::transaction(function () use (
            $customer,
            $cart,
            $address,
            $storeFulfillments,
            $paymentMethod,
            $customerNotes,
            $ipAddress,
            $newAddressData,
            $quoteToken
        ): Order {
            $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();

            if ($address === null && ! empty($newAddressData)) {
                $address = $this->addressService->createForUser($customer, $newAddressData);
            }

            $quote = $this->quote($lockedCart, $address, $storeFulfillments);

            if ($quoteToken !== null && $quoteToken !== '') {
                $cachedQuote = Cache::get("checkout_quote:{$quoteToken}");
                if (! is_array($cachedQuote) || (int) ($cachedQuote['user_id'] ?? 0) !== $customer->id) {
                    throw ValidationException::withMessages([
                        'quote_token' => [app()->getLocale() === 'ar'
                            ? 'انتهت صلاحية عرض التوصيل. يرجى تحديث صفحة الدفع والمحاولة مرة أخرى.'
                            : 'Your delivery quote has expired. Please refresh checkout and try again.'],
                    ]);
                }

                $expectedFingerprint = $this->buildQuoteFingerprint(
                    $quote['stores']->all(),
                    $address,
                    (string) $quote['config_version']
                );

                if (
                    ($cachedQuote['config_version'] ?? '') !== $quote['config_version']
                    || ($cachedQuote['fingerprint'] ?? '') !== $expectedFingerprint
                ) {
                    throw ValidationException::withMessages([
                        'quote_token' => [app()->getLocale() === 'ar'
                            ? 'تغيرت تسعيرة التوصيل أو محتويات السلة منذ عرض السعر. يرجى مراجعة الإجمالي المحدث.'
                            : 'Delivery pricing or cart contents changed since your quote was generated. Please review the updated total and submit again.'],
                    ]);
                }

                Cache::forget("checkout_quote:{$quoteToken}");
            }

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

            if (! $quote['weight_eligible']) {
                throw ValidationException::withMessages([
                    'weight' => [$quote['weight_violation_message'] ?? 'Order exceeds maximum allowed delivery weight.'],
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

            $negotiationIds = $quote['stores']
                ->flatMap(fn (array $group) => collect($group['items'])->pluck('cart_item.negotiation_id'))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $lockedNegotiations = ! empty($negotiationIds)
                ? Negotiation::query()->whereIn('id', $negotiationIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id')
                : collect();

            $negotiationService = app(NegotiationService::class);
            $convertedNegotiations = [];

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

                    $pricingSource = 'catalog';
                    $negotiationId = null;
                    if ($cartItem->negotiation_id !== null) {
                        $negotiation = $lockedNegotiations->get($cartItem->negotiation_id);
                        if ($negotiation === null) {
                            throw ValidationException::withMessages([
                                'negotiation' => [app()->getLocale() === 'ar'
                                    ? 'اتفاق التفاوض غير موجود.'
                                    : 'Referenced negotiation agreement could not be found.'],
                            ]);
                        }
                        $negotiationService->validateAcceptedForCheckout($negotiation, $customer, $listing, $cartItem->quantity);
                        $unitPrice = round((float) $negotiation->accepted_unit_price, 4);
                        $pricingSource = 'negotiated';
                        $negotiationId = $negotiation->id;
                        $convertedNegotiations[$negotiation->id] = $negotiation;
                    } else {
                        $unitPrice = round((float) $listing->effective_price, 4);
                    }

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
                        'negotiation_id' => $negotiationId,
                        'pricing_source' => $pricingSource,
                    ];
                }

                $shippingFee = round((float) $group['shipping_fee'], 4);
                $estimateId = null;

                if (! empty($group['estimate_params'])) {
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
                    }
                }

                $orderSubtotal += $storeSubtotal;

                $preparedStores[] = [
                    'store' => $group['store'],
                    'fulfillment_type' => $group['fulfillment_type'],
                    'subtotal' => round($storeSubtotal, 4),
                    'shipping_fee' => $shippingFee,
                    'estimated_weight_kg' => round((float) ($group['estimated_weight_kg'] ?? 0), 2),
                    'delivery_price_estimate_id' => $estimateId,
                    'total_amount' => round($storeSubtotal + $shippingFee, 4),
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

            $orderShipping = round((float) ($quote['shipping_fee'] ?? 0.0), 4);
            $codFee = $paymentMethod === PaymentMethod::CashOnDelivery ? (float) ($quote['cod_fee'] ?? self::COD_FEE) : 0.0;

            $deliverySnapshot = [
                'distance_source' => $quote['distance_source'],
                'rate_per_km' => $quote['rate_per_km'],
                'delivery_distance_km' => $quote['delivery_distance_km'],
                'gross_delivery_cost' => $quote['gross_delivery_cost'],
                'merchandise_subtotal' => round($orderSubtotal, 2),
                'platform_subsidy' => $quote['platform_subsidy'],
                'subsidy_amount' => $quote['subsidy_amount'],
                'customer_contribution' => $quote['customer_contribution'],
                'customer_delivery_contribution' => $quote['customer_delivery_contribution'],
                'customer_delivery_fee_cap' => (float) ($quote['customer_delivery_fee_cap'] ?? self::MAX_CUSTOMER_DELIVERY_FEE),
                'free_shipping_threshold' => (float) ($quote['free_shipping_threshold'] ?? self::FREE_SHIPPING_THRESHOLD),
                'free_shipping_applied' => (bool) ($quote['free_shipping_applied'] ?? false),
                'cod_fee' => $codFee,
                'total_weight_kg' => $quote['total_weight_kg'],
                'max_weight_kg' => $quote['max_weight_kg'],
                'applied_subsidy_rule' => $quote['applied_subsidy_rule'],
                'subsidy_tier_id' => $quote['applied_subsidy_rule_id'],
                'subsidy_tier_name_en' => $quote['applied_subsidy_rule']['name_en'] ?? null,
                'subsidy_tier_name_ar' => $quote['applied_subsidy_rule']['name_ar'] ?? null,
                'subsidy_percentage' => $quote['subsidy_percentage'],
                'subsidy_cap' => $quote['subsidy_cap'],
                'cap_applied' => $quote['cap_applied'],
                'missing_tier' => $quote['missing_tier'],
                'config_version' => $quote['config_version'],
                'calculated_at' => now()->toIso8601String(),
            ];

            $order = Order::create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'status' => OrderStatus::Pending,
                'payment_status' => 'pending',
                'payment_method' => $paymentMethod->value,
                'subtotal' => round($orderSubtotal, 4),
                'shipping_fee' => round($orderShipping, 4),
                'delivery_distance_km' => $quote['delivery_distance_km'],
                'gross_delivery_cost' => round((float) $quote['gross_delivery_cost'], 4),
                'platform_delivery_subsidy' => round((float) $quote['platform_subsidy'], 4),
                'customer_delivery_contribution' => round((float) $quote['customer_contribution'], 4),
                'applied_subsidy_rule_id' => $quote['applied_subsidy_rule_id'],
                'delivery_pricing_snapshot_json' => $deliverySnapshot,
                'discount_amount' => 0,
                'total_amount' => round($orderSubtotal + $orderShipping + $codFee, 4),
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
                    'estimated_weight_kg' => $storeData['estimated_weight_kg'],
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
                        'negotiation_id' => $itemData['negotiation_id'] ?? null,
                        'pricing_source' => $itemData['pricing_source'] ?? 'catalog',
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

            foreach ($convertedNegotiations as $negotiation) {
                $negotiation->update([
                    'status' => NegotiationStatus::Converted,
                    'converted_order_id' => $order->id,
                ]);
            }

            $this->cartService->clear($cart);

            $freshOrder = $order->fresh(['suborders.store.market', 'suborders.items', 'suborders.deliveryPriceEstimate']);

            DB::afterCommit(function () use ($customer, $freshOrder): void {
                if ($freshOrder !== null) {
                    $customer->notify(new CustomerOrderPlaced($freshOrder));
                }
            });

            return $freshOrder;
        });
    }

    private function generateUniqueOrderNumber(): string
    {
        do {
            $number = 'ORD-SHB-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * @param  array<int, array<string, mixed>>  $quotedStores
     */
    private function buildQuoteFingerprint(
        array $quotedStores,
        ?CustomerAddress $address,
        string $configVersion,
    ): string {
        $storeSignature = collect($quotedStores)->map(function (array $store): array {
            $items = collect($store['items'] ?? [])->map(function (array $item): string {
                $cartItem = $item['cart_item'] ?? null;

                return sprintf(
                    '%s:%s:%s',
                    (string) ($cartItem->listing_id ?? ''),
                    (string) ($cartItem->quantity ?? ''),
                    (string) ($cartItem->unit_price_snapshot ?? ''),
                );
            })->sort()->values()->all();

            return [
                'store_id' => (string) ($store['store_id'] ?? ''),
                'fulfillment_type' => (string) ($store['fulfillment_type'] ?? ''),
                'items' => $items,
            ];
        })->sortBy('store_id')->values()->all();

        return sha1((string) json_encode([
            'address_id' => $address?->id,
            'address_lat' => $address?->latitude,
            'address_lng' => $address?->longitude,
            'config_version' => $configVersion,
            'stores' => $storeSignature,
        ]));
    }
}
