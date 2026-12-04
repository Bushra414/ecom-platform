<?php

use App\Modules\Catalog\Http\Controllers\Api\CatalogController;
use App\Modules\Catalog\Http\Controllers\Api\MobileHomeController;
use App\Modules\Catalog\Http\Controllers\Api\MobileProductDetailController;
use App\Modules\Catalog\Http\Controllers\Api\ProductReviewController;
use App\Modules\Catalog\Http\Controllers\Api\WishlistController;
use App\Modules\Identity\Http\Controllers\Api\AuthController;
use App\Modules\Identity\Http\Controllers\Api\CustomerNotificationController;
use App\Modules\Identity\Http\Controllers\Api\DeviceController;
use App\Modules\Identity\Http\Controllers\Api\ProfileController;
use App\Modules\Listings\Http\Controllers\Api\ListingController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantBusinessController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantOnboardingController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantVerificationController;
use App\Modules\Moderation\Http\Controllers\Api\ListingModerationController;
use App\Modules\Moderation\Http\Controllers\Api\VerificationDecisionController;
use App\Modules\Orders\Http\Controllers\Api\AddressController;
use App\Modules\Orders\Http\Controllers\Api\CartController;
use App\Modules\Orders\Http\Controllers\Api\CheckoutController;
use App\Modules\Orders\Http\Controllers\Api\OrderController;
use App\Modules\Orders\Http\Controllers\Api\RefundRequestController;
use App\Modules\Stores\Http\Controllers\Api\MarketController;
use App\Modules\Stores\Http\Controllers\Api\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Shopping Streets Marketplace v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {
    // Mobile Home Discovery Feed
    Route::get('/home', [MobileHomeController::class, 'index'])->name('api.v1.home');

    // Public Catalog & Market Discovery
    Route::get('/markets', [MarketController::class, 'index'])->name('api.v1.markets.index');
    Route::get('/markets/{market}', [MarketController::class, 'show'])->name('api.v1.markets.show');
    Route::get('/categories', [CatalogController::class, 'categories'])->name('api.v1.categories.index');
    Route::get('/brands', [CatalogController::class, 'brands'])->name('api.v1.brands.index');
    Route::get('/catalog/search', [CatalogController::class, 'search'])->name('api.v1.catalog.search');
    Route::get('/catalog/suggestions', [CatalogController::class, 'suggestions'])->name('api.v1.catalog.suggestions');
    Route::get('/products/{slug}', [MobileProductDetailController::class, 'show'])->name('api.v1.products.show');
    Route::get('/products/{product}/reviews', [ProductReviewController::class, 'publicIndex'])->name('api.v1.products.reviews.index');
    Route::get('/stores/{slug}/public', [StoreController::class, 'publicProfile'])->name('api.v1.stores.public');

    // Authenticated Customer Portal API
    Route::middleware(['auth:sanctum', 'role:customer|super_admin', 'throttle:60,1'])
        ->prefix('customer')
        ->name('api.v1.customer.')
        ->group(function (): void {
            Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
            Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
            Route::patch('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
            Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');
            Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

            Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
            Route::post('/cart/items', [CartController::class, 'storeItem'])->name('cart.items.store');
            Route::patch('/cart/items/{cartItem}', [CartController::class, 'updateItem'])->name('cart.items.update');
            Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroyItem'])->name('cart.items.destroy');
            Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

            Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name('checkout.quote');
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::post('/orders/{order}/suborders/{suborder}/cancel', [OrderController::class, 'cancelSuborder'])->name('orders.suborders.cancel');
            Route::post('/orders/{order}/suborders/{suborder}/refunds', [RefundRequestController::class, 'store'])->name('orders.suborders.refunds.store');

            Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
            Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

            Route::get('/reviews', [ProductReviewController::class, 'index'])->name('reviews.index');
            Route::post('/reviews', [ProductReviewController::class, 'store'])->name('reviews.store');
            Route::delete('/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('reviews.destroy');

            Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [CustomerNotificationController::class, 'markRead'])->name('notifications.read');
            Route::post('/notifications/read-all', [CustomerNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        });

    // Throttled auth endpoints (10 attempts per minute)
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'register'])->name('api.v1.auth.register');
        Route::post('/auth/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
    });

    // Authenticated routes via Sanctum revocable device tokens
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/me', [ProfileController::class, 'show'])->name('api.v1.me.show');
        Route::patch('/me', [ProfileController::class, 'update'])->name('api.v1.me.update');
        Route::post('/devices', [DeviceController::class, 'store'])->name('api.v1.devices.store');
        Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('api.v1.devices.destroy');

        // Merchant Business & Onboarding
        Route::prefix('merchant')->group(function (): void {
            Route::get('/businesses', [MerchantBusinessController::class, 'index'])->name('api.v1.merchant.businesses.index');
            Route::post('/businesses', [MerchantBusinessController::class, 'store'])->name('api.v1.merchant.businesses.store');
            Route::get('/businesses/{merchant}', [MerchantBusinessController::class, 'show'])->name('api.v1.merchant.businesses.show');
            Route::patch('/businesses/{merchant}', [MerchantBusinessController::class, 'update'])->name('api.v1.merchant.businesses.update');

            // Onboarding Progress & Selling Readiness
            Route::get('/businesses/{merchant}/onboarding-progress', [MerchantOnboardingController::class, 'progress'])->name('api.v1.merchant.onboarding.progress');
            Route::get('/businesses/{merchant}/selling-eligibility', [MerchantOnboardingController::class, 'sellingEligibility'])->name('api.v1.merchant.selling.eligibility');

            // Verification Documents
            Route::get('/businesses/{merchant}/verification', [MerchantVerificationController::class, 'status'])->name('api.v1.merchant.verification.status');
            Route::post('/businesses/{merchant}/verification-documents', [MerchantVerificationController::class, 'submit'])->name('api.v1.merchant.verification.submit');

            // Store Management
            Route::get('/businesses/{merchant}/stores', [StoreController::class, 'index'])->name('api.v1.merchant.stores.index');
            Route::post('/businesses/{merchant}/stores', [StoreController::class, 'store'])->name('api.v1.merchant.stores.store');
            Route::get('/stores/{store}', [StoreController::class, 'show'])->name('api.v1.merchant.stores.show');
            Route::patch('/stores/{store}', [StoreController::class, 'update'])->name('api.v1.merchant.stores.update');
            Route::post('/stores/{store}/location', [StoreController::class, 'saveLocation'])->name('api.v1.merchant.stores.location');
            Route::post('/stores/{store}/hours', [StoreController::class, 'saveHours'])->name('api.v1.merchant.stores.hours');
            Route::get('/stores/{store}/publication-eligibility', [StoreController::class, 'publicationEligibility'])->name('api.v1.merchant.stores.publication-eligibility');

            // Market Addition Request
            Route::post('/market-requests', [MarketController::class, 'requestAddition'])->name('api.v1.merchant.market-requests.store');

            // Catalog Matching & Proposals
            Route::post('/businesses/{merchant}/catalog/proposals', [CatalogController::class, 'propose'])->name('api.v1.merchant.catalog.proposals.store');

            // Listings Management
            Route::get('/stores/{store}/listings', [ListingController::class, 'index'])->name('api.v1.merchant.listings.index');
            Route::post('/stores/{store}/listings', [ListingController::class, 'store'])->name('api.v1.merchant.listings.store');
            Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('api.v1.merchant.listings.show');
            Route::patch('/listings/{listing}', [ListingController::class, 'update'])->name('api.v1.merchant.listings.update');
            Route::post('/listings/{listing}/publish', [ListingController::class, 'publish'])->name('api.v1.merchant.listings.publish');
            Route::get('/listings/{listing}/status-history', [ListingController::class, 'statusHistory'])->name('api.v1.merchant.listings.status-history');
        });

        // Admin Moderation & Verification Queues (Admin/Super Admin only)
        Route::prefix('admin')->middleware('role:super_admin|admin')->group(function (): void {
            Route::get('/listings-moderation', [ListingModerationController::class, 'index'])->name('api.v1.admin.listings.index');
            Route::post('/listings-moderation/{listing}/decisions', [ListingModerationController::class, 'decide'])->name('api.v1.admin.listings.decide');

            Route::get('/merchants-verification', [VerificationDecisionController::class, 'index'])->name('api.v1.admin.verification.index');
            Route::post('/merchants-verification/{merchant}/decisions', [VerificationDecisionController::class, 'decide'])->name('api.v1.admin.verification.decide');
        });
    });
});
