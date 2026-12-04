<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Delivery Fee & Return Policy Configuration
    |--------------------------------------------------------------------------
    */
    'fallback_courier_fee' => (float) env('STOREFRONT_FALLBACK_COURIER_FEE', 50.00),

    'free_delivery_threshold' => env('STOREFRONT_FREE_DELIVERY_THRESHOLD') !== null
        ? (float) env('STOREFRONT_FREE_DELIVERY_THRESHOLD')
        : null,

    'return_window_days' => (int) env('STOREFRONT_RETURN_WINDOW_DAYS', 14),

    'cart_guest_ttl_days' => (int) env('STOREFRONT_CART_GUEST_TTL_DAYS', 30),

    'currency' => (string) env('MARKETPLACE_CURRENCY', 'EGP'),

    'mobile_home_cache_minutes' => (int) env('STOREFRONT_MOBILE_HOME_CACHE_MINUTES', 5),
];
