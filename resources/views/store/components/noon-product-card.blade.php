@props([
    'listing',
    'badgeText' => null,
    'storeCount' => 1,
])

{{-- Backwards-compatibility alias for express-product-card --}}
@include('store.components.express-product-card', [
    'listing' => $listing,
    'badgeText' => $badgeText,
    'storeCount' => $storeCount,
])
