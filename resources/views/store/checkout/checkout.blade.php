@extends('store.layout.app')

@section('title', app()->getLocale() === 'ar' ? 'إتمام الطلب — شعبياتي' : 'Checkout — Shaabyati')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';
    $govCitiesMap = $governorates->mapWithKeys(fn ($gov) => [
        $gov->id => $gov->cities->map(fn ($city) => [
            'id' => $city->id,
            'name' => $isAr ? $city->name_ar : ($city->name_en ?? $city->name_ar),
        ])->values()->all(),
    ])->all();
    $allowedMethods = collect($quote['allowed_payment_methods'])->pluck('value')->all();
    $selectedPayment = old('payment_method', 'cash_on_delivery');
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-outline-variant/30">
        <div>
            <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1.5">
                <a href="{{ route($lp.'store.index') }}" class="hover:text-primary font-semibold">{{ $isAr ? 'الرئيسية' : 'Home' }}</a>
                <span>/</span>
                <a href="{{ route($lp.'cart.index') }}" class="hover:text-primary font-semibold">{{ $isAr ? 'السلة' : 'Cart' }}</a>
                <span>/</span>
                <span class="text-on-surface font-semibold">{{ $isAr ? 'إتمام الطلب' : 'Checkout' }}</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0E1B2E]">
                {{ $isAr ? 'إتمام الطلب متعدد المتاجر' : 'Multi-Store Checkout' }}
            </h1>
        </div>
        <a href="{{ route($lp.'cart.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0E1B2E] hover:text-[#E89725]">
            <span class="material-symbols-outlined text-base rtl-flip">arrow_back</span>
            <span>{{ $isAr ? 'تعديل السلة' : 'Back to Cart' }}</span>
        </a>
    </div>

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1">
            @foreach($errors->all() as $error)
                <p class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-rose-600">error</span>
                    <span>{{ $error }}</span>
                </p>
            @endforeach
        </div>
    @endif

    <form id="checkout-form" method="POST" action="{{ route($lp.'checkout.store') }}" data-quote-url="{{ route($lp.'checkout.quote') }}">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-6">
                <!-- 1. Delivery Address -->
                <div id="checkout-address-section" class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-extrabold text-[#0E1B2E] flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-[#0E1B2E] text-[#E89725] text-xs font-bold flex items-center justify-center">1</span>
                            <span>{{ $isAr ? 'عنوان التوصيل' : 'Delivery Address' }}</span>
                        </h2>
                        <a href="{{ route($lp.'customer.addresses.index') }}" class="text-xs font-bold text-[#E89725] hover:underline">
                            {{ $isAr ? 'إدارة العناوين' : 'Manage Address Book' }}
                        </a>
                    </div>

                    @if($addresses->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($addresses as $address)
                                @php
                                    $isSelected = (int) old('address_id', $selectedAddress?->id) === $address->id;
                                @endphp
                                <label class="p-4 rounded-2xl border-2 cursor-pointer transition flex items-start gap-3 {{ $isSelected ? 'border-[#E89725] bg-[#E89725]/5' : 'border-outline-variant/30 hover:border-[#0E1B2E]/30' }}">
                                    <input type="radio" name="address_id" value="{{ $address->id }}" {{ $isSelected ? 'checked' : '' }}
                                           class="mt-1 text-[#E89725] focus:ring-[#E89725]">
                                    <div class="min-w-0 flex-1 text-xs space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-sm text-[#0E1B2E]">{{ $address->title }}</span>
                                            @if($address->is_default)
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                                    {{ $isAr ? 'افتراضي' : 'Default' }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="font-semibold text-on-surface">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                                        <p class="text-on-surface-variant">{{ $address->formattedLocation() }}</p>
                                        <p class="text-on-surface-variant truncate">{{ $address->street_address }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-bold text-[#0E1B2E] cursor-pointer pt-1">
                            <input type="radio" id="use-new-address-radio" name="use_new_address" value="1" {{ old('new_address') ? 'checked' : '' }}
                                   class="text-[#E89725] focus:ring-[#E89725]">
                            <span>{{ $isAr ? 'استخدام عنوان توصيل جديد وحفظه في دفتري' : 'Ship to a new address (also saved to your Address Book)' }}</span>
                        </label>
                    @endif

                    <div id="new-address-panel" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-outline-variant/20 {{ $addresses->isNotEmpty() && ! old('new_address') ? 'hidden' : '' }}" data-governorate-cities='@json($govCitiesMap)'>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'تسمية العنوان (مثلاً: المنزل، العمل)' : 'Address Label (e.g. Home, Office)' }} *</label>
                            <input type="text" name="new_address[title]" value="{{ old('new_address.title') }}" placeholder="{{ $isAr ? 'المنزل' : 'Home' }}"
                                   class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'اسم المستلم' : 'Recipient Full Name' }} *</label>
                            <input type="text" name="new_address[recipient_name]" value="{{ old('new_address.recipient_name', auth()->user()->name) }}"
                                   class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'رقم الهاتف المصري' : 'Egyptian Mobile Number' }} *</label>
                            <input type="text" name="new_address[phone]" value="{{ old('new_address.phone', auth()->user()->phone) }}" placeholder="01012345678" dir="ltr"
                                   class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'المحافظة' : 'Governorate' }} *</label>
                            <select name="new_address[governorate_id]" class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                                <option value="">{{ $isAr ? 'اختر المحافظة...' : 'Select Governorate...' }}</option>
                                @foreach($governorates as $gov)
                                    <option value="{{ $gov->id }}" {{ (int) old('new_address.governorate_id') === $gov->id ? 'selected' : '' }}>
                                        {{ $isAr ? $gov->name_ar : ($gov->name_en ?? $gov->name_ar) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'المدينة / الحي' : 'City / Area' }}</label>
                            <select name="new_address[city_id]" data-selected-city="{{ old('new_address.city_id') }}" class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                                <option value="">{{ $isAr ? 'اختر المدينة...' : 'Select City...' }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'علامة مميزة (اختياري)' : 'Nearby Landmark (Optional)' }}</label>
                            <input type="text" name="new_address[landmark]" value="{{ old('new_address.landmark') }}"
                                   class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-on-surface-variant mb-1">{{ $isAr ? 'العنوان بالتفصيل (الشارع، رقم المبنى)' : 'Street Address & Building Details' }} *</label>
                            <input type="text" name="new_address[street_address]" value="{{ old('new_address.street_address') }}"
                                   class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">
                        </div>
                    </div>
                </div>

                <!-- 2. Unified Delivery Method & Order Items -->
                @php
                    $unifiedFulfillment = old('unified_fulfillment');
                    if (! $unifiedFulfillment) {
                        $firstStore = collect($quote['stores'])->first();
                        $unifiedFulfillment = $firstStore ? old("fulfillments.{$firstStore['store_id']}", $firstStore['fulfillment_type']) : 'courier_delivery';
                    }
                    $allStorePickup = collect($quote['stores'])->isNotEmpty()
                        && collect($quote['stores'])->every(fn ($sg): bool => old("fulfillments.{$sg['store_id']}", $sg['fulfillment_type']) === 'store_pickup');
                    if ($allStorePickup) {
                        $unifiedFulfillment = 'store_pickup';
                    }
                @endphp
                <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-6 shadow-sm space-y-5">
                    <h2 class="text-lg font-extrabold text-[#0E1B2E] flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-[#0E1B2E] text-[#E89725] text-xs font-bold flex items-center justify-center">2</span>
                        <span>{{ $isAr ? 'طريقة الاستلام' : 'Delivery Method' }}</span>
                    </h2>

                    <!-- Single Unified Choice for All Stores -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border-2 bg-white cursor-pointer hover:border-[#E89725] transition {{ $unifiedFulfillment === 'courier_delivery' ? 'border-[#E89725] bg-[#E89725]/5' : 'border-outline-variant/40' }}" data-unified-card="courier_delivery">
                            <input type="radio"
                                   name="unified_fulfillment"
                                   value="courier_delivery"
                                   class="checkout-unified-fulfillment mt-1 text-[#E89725] focus:ring-[#E89725]"
                                   {{ $unifiedFulfillment === 'courier_delivery' ? 'checked' : '' }}>
                            <div class="text-xs">
                                <span class="font-bold text-[#0E1B2E] block">{{ $isAr ? 'توصيل لباب المنزل' : 'Courier Doorstep Delivery' }}</span>
                                <span class="text-on-surface-variant">{{ $isAr ? 'رسوم توصيل واحدة لجميع المتاجر في طلبك' : 'One delivery fee for all stores in this order' }}</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border-2 bg-white cursor-pointer hover:border-[#E89725] transition {{ $unifiedFulfillment === 'store_pickup' ? 'border-[#E89725] bg-[#E89725]/5' : 'border-outline-variant/40' }}" data-unified-card="store_pickup">
                            <input type="radio"
                                   name="unified_fulfillment"
                                   value="store_pickup"
                                   class="checkout-unified-fulfillment mt-1 text-[#E89725] focus:ring-[#E89725]"
                                   {{ $unifiedFulfillment === 'store_pickup' ? 'checked' : '' }}>
                            <div class="text-xs">
                                <span class="font-bold text-[#0E1B2E] block">{{ $isAr ? 'استلام مجاني من المحل' : 'Free Store Counter Pickup' }}</span>
                                <span class="text-on-surface-variant">{{ $isAr ? 'استلم برمز الاستلام بدون رسوم توصيل' : 'Collect directly in market with pickup code (EGP 0 shipping)' }}</span>
                            </div>
                        </label>
                    </div>

                    <!-- Stores & Items Summary -->
                    <div class="space-y-3 pt-1">
                        @foreach($quote['stores'] as $storeGroup)
                            @php
                                $storeId = $storeGroup['store_id'];
                                $storeName = $isAr ? $storeGroup['store_name_ar'] : $storeGroup['store_name_en'];
                            @endphp
                            <input type="hidden"
                                   name="fulfillments[{{ $storeId }}]"
                                   value="{{ $unifiedFulfillment }}"
                                   data-store-id="{{ $storeId }}"
                                   class="checkout-store-fulfillment">

                            <div class="rounded-2xl border border-outline-variant/30 p-4 space-y-2.5 bg-surface-container-low/30">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="font-bold text-sm text-[#0E1B2E]">{{ $storeName }}</p>
                                        <p class="text-xs text-on-surface-variant">
                                            {{ $storeGroup['items']->sum('quantity') }} {{ $isAr ? 'منتج' : 'item(s)' }} · {{ $quote['currency'] }} {{ number_format($storeGroup['subtotal'], 2) }}
                                        </p>
                                    </div>
                                    @if($unifiedFulfillment === 'store_pickup')
                                        <span data-store-shipping="{{ $storeId }}" class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700">
                                            {{ $isAr ? 'مجاني (استلام من المتجر)' : 'FREE (Store Pickup)' }}
                                        </span>
                                    @endif
                                </div>

                                <div class="space-y-1.5 pt-2 border-t border-outline-variant/20">
                                    @foreach($storeGroup['items'] as $it)
                                        @php
                                            $prod = $it['product'];
                                            $itColor = $it['selected_color'] ?? $it['cart_item']?->selected_color;
                                            $pName = $prod ? ($isAr ? ($prod->name_ar ?: $prod->name_en) : ($prod->name_en ?: $prod->name_ar)) : 'Product';
                                        @endphp
                                        <div class="flex items-center justify-between text-xs text-on-surface">
                                            <div class="flex items-center gap-2 truncate max-w-[70%]">
                                                <span class="font-bold text-[#E89725]">{{ $it['quantity'] }}x</span>
                                                <span class="truncate">{{ $pName }}</span>
                                                @if(!empty($itColor) && (!empty($itColor['name']) || !empty($itColor['hex'])))
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-white border border-outline-variant/30 text-[10px]">
                                                        @if(!empty($itColor['hex']))
                                                            <span class="w-2.5 h-2.5 rounded-full border border-black/10" style="background-color: {{ $itColor['hex'] }}"></span>
                                                        @endif
                                                        <span>{{ $itColor['name'] ?? '' }}</span>
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="font-semibold">{{ $quote['currency'] }} {{ number_format($it['line_total'], 2) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- 3. Payment Method & Notes -->
                <div class="bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-6 shadow-sm space-y-4">
                    <h2 class="text-lg font-extrabold text-[#0E1B2E] flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-[#0E1B2E] text-[#E89725] text-xs font-bold flex items-center justify-center">3</span>
                        <span>{{ $isAr ? 'وسيلة الدفع' : 'Payment Method' }}</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition {{ $selectedPayment === 'cash_on_delivery' ? 'border-[#E89725] bg-[#E89725]/5' : 'border-outline-variant/30' }}">
                            <input type="radio" name="payment_method" value="cash_on_delivery" {{ $selectedPayment === 'cash_on_delivery' ? 'checked' : '' }}
                                   class="mt-1 text-[#E89725] focus:ring-[#E89725]">
                            <div class="text-xs">
                                <span class="font-bold text-sm text-[#0E1B2E] block">{{ $isAr ? 'الدفع عند الاستلام (نقداً)' : 'Cash on Delivery (COD)' }}</span>
                                <span class="text-on-surface-variant mt-0.5 block">{{ $isAr ? 'ادفع نقداً عند استلام شحناتك أو مع التحقق برمز التسليم OTP.' : 'Pay in cash when your shipments arrive with 6-digit OTP verification.' }}</span>
                            </div>
                        </label>

                        @php
                            $canCashInStore = in_array('cash_in_store', $allowedMethods, true);
                        @endphp
                        <label class="flex items-start gap-3 p-4 rounded-2xl border-2 transition {{ $canCashInStore ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }} {{ $selectedPayment === 'cash_in_store' ? 'border-[#E89725] bg-[#E89725]/5' : 'border-outline-variant/30' }}">
                            <input type="radio" name="payment_method" value="cash_in_store" {{ $canCashInStore ? '' : 'disabled' }} {{ $selectedPayment === 'cash_in_store' ? 'checked' : '' }}
                                   class="mt-1 text-[#E89725] focus:ring-[#E89725]">
                            <div class="text-xs">
                                <span class="font-bold text-sm text-[#0E1B2E] block">{{ $isAr ? 'الدفع نقداً في المتجر' : 'Pay Cash at Store Counter' }}</span>
                                <span class="text-on-surface-variant mt-0.5 block">{{ $isAr ? 'متاح عند اختيار الاستلام من المتجر لجميع الشحنات.' : 'Available when every store shipment is set to Store Counter Pickup.' }}</span>
                            </div>
                        </label>
                    </div>

                    <div>
                        <label for="customer_notes" class="block text-xs font-bold text-on-surface-variant mb-1.5">
                            {{ $isAr ? 'ملاحظات إضافية للمندوب أو المتجر (اختياري)' : 'Delivery or Store Notes (Optional)' }}
                        </label>
                        <textarea id="customer_notes" name="customer_notes" rows="2" placeholder="{{ $isAr ? 'مثال: الاتصال قبل الوصول، الطابق الثالث...' : 'e.g. Call upon arrival, gate code...' }}"
                                  class="w-full rounded-xl border-outline-variant/50 text-sm focus:ring-[#E89725] focus:border-[#E89725]">{{ old('customer_notes') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Sticky Order Total -->
            <div class="lg:col-span-4 bg-surface-container-lowest border border-outline-variant/30 rounded-3xl p-6 shadow-sm space-y-5 lg:sticky lg:top-24">
                <h2 class="text-lg font-extrabold text-[#0E1B2E] pb-3 border-b border-outline-variant/20">
                    {{ $isAr ? 'مراجعة الطلب النهائية' : 'Order Review' }}
                </h2>

                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-on-surface-variant">{{ $isAr ? 'إجمالي المنتجات' : 'Subtotal' }}</span>
                        <span id="checkout-subtotal" class="font-bold text-[#0E1B2E]">{{ $quote['currency'] }} {{ number_format($quote['subtotal'], 2) }}</span>
                    </div>

                    @if(($quote['delivery_distance_km'] ?? null) !== null)
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-on-surface-variant">{{ $isAr ? 'المسافة التقديرية (خط مستقيم)' : 'Est. Straight-Line Distance' }}</span>
                            <span id="checkout-distance" class="font-mono font-semibold text-[#0E1B2E]">{{ number_format((float) $quote['delivery_distance_km'], 2) }} km</span>
                        </div>
                    @else
                        <div class="hidden flex items-center justify-between text-xs" id="checkout-distance-row">
                            <span class="text-on-surface-variant">{{ $isAr ? 'المسافة التقديرية (خط مستقيم)' : 'Est. Straight-Line Distance' }}</span>
                            <span id="checkout-distance" class="font-mono font-semibold text-[#0E1B2E]">-</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between text-xs">
                        <span class="text-on-surface-variant">{{ $isAr ? 'الوزن التقديري للشحنات' : 'Estimated Parcel Weight' }}</span>
                        <span id="checkout-weight" class="font-mono font-semibold {{ ($quote['weight_eligible'] ?? true) ? 'text-[#0E1B2E]' : 'text-rose-600' }}">
                            {{ number_format((float) ($quote['total_weight_kg'] ?? 0), 2) }} / {{ number_format((float) ($quote['max_weight_kg'] ?? 20), 0) }} kg
                        </span>
                    </div>

                    <div id="checkout-rate-row" class="{{ ($quote['delivery_distance_km'] ?? null) !== null ? '' : 'hidden' }} flex items-center justify-between text-xs">
                        <span class="text-on-surface-variant">{{ $isAr ? 'سعر التوصيل لكل كم' : 'Delivery Rate' }}</span>
                        <span id="checkout-rate" class="font-mono font-semibold text-[#0E1B2E]">{{ number_format((float) ($quote['rate_per_km'] ?? 11), 2) }} {{ $quote['currency'] }}/km</span>
                    </div>

                    <div id="checkout-subsidy-row" class="{{ ($quote['platform_subsidy'] ?? 0) > 0 ? '' : 'hidden' }} flex items-center justify-between text-xs text-emerald-700">
                        <span>
                            {{ $isAr ? 'دعم شعبياتي للتوصيل' : 'Shaabyati Delivery Subsidy' }}
                            <span id="checkout-subsidy-tier" class="text-[11px] font-semibold">
                                @if(!empty($quote['subsidy_tier']))
                                    ({{ $isAr ? ($quote['subsidy_tier']['name_ar'] ?? $quote['subsidy_tier']['name_en']) : ($quote['subsidy_tier']['name_en'] ?? '') }} · {{ number_format((float) ($quote['subsidy_percentage'] ?? 0), 0) }}%)
                                @endif
                            </span>
                        </span>
                        <span id="checkout-subsidy" class="font-bold">-{{ $quote['currency'] }} {{ number_format((float) ($quote['platform_subsidy'] ?? 0), 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-on-surface-variant">{{ $isAr ? 'مساهمة العميل في التوصيل' : 'Your Delivery Fee' }}</span>
                        <span id="checkout-shipping" class="font-bold {{ $quote['shipping_fee'] == 0 ? 'text-emerald-700' : 'text-[#0E1B2E]' }}">
                            @if($quote['shipping_fee'] == 0)
                                {{ !empty($quote['free_shipping_applied']) ? ($isAr ? 'مجاني' : 'FREE') : ($isAr ? 'مجاني (استلام من المتجر)' : 'FREE (Store Pickup)') }}
                            @else
                                {{ $quote['currency'].' '.number_format($quote['shipping_fee'], 2) }}
                            @endif
                        </span>
                    </div>
                    @php
                        $codFeeAmount = (float) ($quote['cod_fee'] ?? 12.0);
                        $appliedCodFee = $selectedPayment === 'cash_on_delivery' ? $codFeeAmount : 0.0;
                    @endphp
                    <div id="checkout-cod-row" data-cod-fee="{{ $codFeeAmount }}" class="flex items-center justify-between text-sm {{ $appliedCodFee > 0 ? '' : 'hidden' }}">
                        <span class="text-on-surface-variant">{{ $isAr ? 'رسوم الدفع عند الاستلام' : 'COD Fee' }}</span>
                        <span id="checkout-cod-fee" class="font-bold text-[#0E1B2E]">{{ $quote['currency'] }} {{ number_format($codFeeAmount, 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-outline-variant/30 text-base">
                        <span class="font-extrabold text-[#0E1B2E]">{{ $isAr ? 'الإجمالي المستحق' : 'Grand Total' }}</span>
                        <span id="checkout-total" data-base-total="{{ $quote['total_amount'] }}" class="font-extrabold text-[#E89725] text-xl">{{ $quote['currency'] }} {{ number_format($quote['total_amount'] + $appliedCodFee, 2) }}</span>
                    </div>
                </div>

                <div id="checkout-weight-warning" class="{{ ! ($quote['weight_eligible'] ?? true) ? '' : 'hidden' }} p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium leading-relaxed">
                    {{ $quote['weight_violation_message'] ?? '' }}
                </div>

                <input type="hidden" id="checkout-quote-token" name="quote_token" value="{{ $quote['quote_token'] ?? '' }}">

                <button id="place-order-btn" type="submit" {{ ! ($quote['weight_eligible'] ?? true) ? 'disabled' : '' }}
                        class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm bg-[#E89725] hover:bg-[#f5a438] disabled:opacity-50 disabled:cursor-not-allowed text-[#0E1B2E] transition shadow-md flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-lg">verified</span>
                    <span>{{ $isAr ? 'تأكيد وإرسال الطلب' : 'Confirm & Place Order' }}</span>
                </button>

                <p class="text-[11px] text-on-surface-variant text-center">
                    {{ $isAr ? 'يحق لك إلغاء الشحنة قبل التأكيد، أو طلب استرجاع خلال ١٤ يوماً بعد التسليم.' : 'Free cancellation while pending merchant confirmation & 14-day post-delivery return protection.' }}
                </p>
            </div>
        </div>
    </form>
</div>
@endsection
