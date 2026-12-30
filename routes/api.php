<?php

use App\Modules\Catalog\Http\Controllers\Api\CatalogController;
use App\Modules\Catalog\Http\Controllers\Api\MerchantBulkImportController;
use App\Modules\Catalog\Http\Controllers\Api\MerchantCatalogController;
use App\Modules\Catalog\Http\Controllers\Api\MobileHomeController;
use App\Modules\Catalog\Http\Controllers\Api\MobileProductDetailController;
use App\Modules\Catalog\Http\Controllers\Api\ProductReviewController;
use App\Modules\Catalog\Http\Controllers\Api\WishlistController;
use App\Modules\Delivery\Http\Controllers\Api\DriverAuthController;
use App\Modules\Delivery\Http\Controllers\Api\DriverDeliveryController;
use App\Modules\Delivery\Http\Controllers\Api\DriverDispatchController;
use App\Modules\Delivery\Http\Controllers\Api\DriverFinanceController;
use App\Modules\Delivery\Http\Controllers\Api\DriverNotificationController;
use App\Modules\Delivery\Http\Controllers\Api\DriverOnboardingController;
use App\Modules\Identity\Http\Controllers\Api\AuthController;
use App\Modules\Identity\Http\Controllers\Api\CustomerNotificationController;
use App\Modules\Identity\Http\Controllers\Api\DeviceController;
use App\Modules\Identity\Http\Controllers\Api\PasswordResetController;
use App\Modules\Identity\Http\Controllers\Api\ProfileController;
use App\Modules\Listings\Http\Controllers\Api\ListingController;
use App\Modules\Listings\Http\Controllers\Api\MerchantInventoryController;
use App\Modules\Marketing\Http\Controllers\Api\MerchantDiscountController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantBusinessController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantOnboardingController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantTeamController;
use App\Modules\Merchants\Http\Controllers\Api\MerchantVerificationController;
use App\Modules\Moderation\Http\Controllers\Api\ListingModerationController;
use App\Modules\Moderation\Http\Controllers\Api\VerificationDecisionController;
use App\Modules\Negotiations\Http\Controllers\Api\CustomerNegotiationController;
use App\Modules\Negotiations\Http\Controllers\Api\MerchantNegotiationController;
use App\Modules\Orders\Http\Controllers\Api\AddressController;
use App\Modules\Orders\Http\Controllers\Api\CartController;
use App\Modules\Orders\Http\Controllers\Api\CheckoutController;
use App\Modules\Orders\Http\Controllers\Api\MerchantAnalyticsController;
use App\Modules\Orders\Http\Controllers\Api\MerchantDisputeController;
use App\Modules\Orders\Http\Controllers\Api\MerchantFinanceController;
use App\Modules\Orders\Http\Controllers\Api\MerchantOrderController;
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
            Route::patch('/reviews/{review}', [ProductReviewController::class, 'update'])->name('reviews.update');
            Route::delete('/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('reviews.destroy');

            Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [CustomerNotificationController::class, 'markRead'])->name('notifications.read');
            Route::post('/notifications/read-all', [CustomerNotificationController::class, 'markAllRead'])->name('notifications.read-all');
            Route::delete('/notifications', [CustomerNotificationController::class, 'clearAll'])->name('notifications.clear');

            Route::get('/negotiations', [CustomerNegotiationController::class, 'index'])->name('negotiations.index');
            Route::post('/negotiations', [CustomerNegotiationController::class, 'store'])->name('negotiations.store');
            Route::get('/negotiations/{negotiation}', [CustomerNegotiationController::class, 'show'])->name('negotiations.show');
            Route::get('/negotiations/{negotiation}/attachables', [CustomerNegotiationController::class, 'attachables'])->name('negotiations.attachables');
            Route::post('/negotiations/{negotiation}/messages', [CustomerNegotiationController::class, 'postMessage'])->name('negotiations.messages.store');
            Route::post('/negotiations/{negotiation}/offers', [CustomerNegotiationController::class, 'submitOffer'])->name('negotiations.offers.store');
            Route::post('/negotiations/{negotiation}/accept', [CustomerNegotiationController::class, 'accept'])->name('negotiations.accept');
            Route::post('/negotiations/{negotiation}/reject', [CustomerNegotiationController::class, 'reject'])->name('negotiations.reject');
            Route::post('/negotiations/{negotiation}/cancel', [CustomerNegotiationController::class, 'cancel'])->name('negotiations.cancel');
            Route::post('/negotiations/{negotiation}/add-to-cart', [CustomerNegotiationController::class, 'addToCart'])->name('negotiations.add-to-cart');
        });

    // Throttled auth endpoints (10 attempts per minute)
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'register'])->name('api.v1.auth.register');
        Route::post('/auth/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
        Route::post('/auth/google', [AuthController::class, 'google'])->name('api.v1.auth.google');
        Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot'])->name('api.v1.auth.forgot-password');
        Route::post('/auth/verify-reset-code', [PasswordResetController::class, 'verifyCode'])->name('api.v1.auth.verify-reset-code');
        Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->name('api.v1.auth.reset-password');
    });

    // Authenticated routes via Sanctum revocable device tokens
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/me', [ProfileController::class, 'show'])->name('api.v1.me.show');
        Route::patch('/me', [ProfileController::class, 'update'])->name('api.v1.me.update');
        Route::delete('/me', [ProfileController::class, 'destroy'])->name('api.v1.me.destroy');
        Route::post('/devices', [DeviceController::class, 'store'])->name('api.v1.devices.store');
        Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('api.v1.devices.destroy');
        Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('api.v1.notifications.index');
        Route::patch('/notifications/{notification}/read', [CustomerNotificationController::class, 'markRead'])->name('api.v1.notifications.read');
        Route::post('/notifications/read-all', [CustomerNotificationController::class, 'markAllRead'])->name('api.v1.notifications.read-all');
        Route::delete('/notifications', [CustomerNotificationController::class, 'clearAll'])->name('api.v1.notifications.clear');
        Route::get('/broadcasting/config', function () {
            return response()->json([
                'data' => [
                    'key' => (string) config('reverb.apps.apps.0.key', ''),
                    'port' => (int) config('reverb.apps.apps.0.options.port', 8080),
                    'scheme' => (string) config('reverb.apps.apps.0.options.scheme', 'http'),
                ],
            ]);
        })->name('api.v1.broadcasting.config');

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
            Route::get('/taxonomy/bootstrap', [StoreController::class, 'taxonomyBootstrap'])->name('api.v1.merchant.taxonomy.bootstrap');
            Route::get('/businesses/{merchant}/stores', [StoreController::class, 'index'])->name('api.v1.merchant.stores.index');
            Route::post('/businesses/{merchant}/stores', [StoreController::class, 'store'])->name('api.v1.merchant.stores.store');
            Route::get('/stores/{store}', [StoreController::class, 'show'])->name('api.v1.merchant.stores.show');
            Route::patch('/stores/{store}', [StoreController::class, 'update'])->name('api.v1.merchant.stores.update');
            Route::post('/stores/{store}/location', [StoreController::class, 'saveLocation'])->name('api.v1.merchant.stores.location');
            Route::post('/stores/{store}/hours', [StoreController::class, 'saveHours'])->name('api.v1.merchant.stores.hours');
            Route::post('/stores/{store}/photos', [StoreController::class, 'uploadPhotos'])->name('api.v1.merchant.stores.photos');
            Route::post('/stores/{store}/activate', [StoreController::class, 'activate'])->name('api.v1.merchant.stores.activate');
            Route::post('/stores/{store}/deactivate', [StoreController::class, 'deactivate'])->name('api.v1.merchant.stores.deactivate');
            Route::get('/stores/{store}/publication-eligibility', [StoreController::class, 'publicationEligibility'])->name('api.v1.merchant.stores.publication-eligibility');

            // Market Addition Request
            Route::post('/market-requests', [MarketController::class, 'requestAddition'])->name('api.v1.merchant.market-requests.store');

            // Catalog Matching & Proposals
            Route::get('/catalog/search', [MerchantCatalogController::class, 'search'])->name('api.v1.merchant.catalog.search');
            Route::post('/catalog/barcode-lookup', [MerchantCatalogController::class, 'barcodeLookup'])->name('api.v1.merchant.catalog.barcode-lookup');
            Route::get('/categories/{category}/attributes', [MerchantCatalogController::class, 'categoryAttributes'])->name('api.v1.merchant.categories.attributes');
            Route::get('/businesses/{merchant}/catalog/proposals', [MerchantCatalogController::class, 'proposals'])->name('api.v1.merchant.catalog.proposals.index');
            Route::post('/businesses/{merchant}/catalog/proposals', [CatalogController::class, 'propose'])->name('api.v1.merchant.catalog.proposals.store');

            // Add Products in Bulk (Excel/CSV)
            Route::get('/bulk-imports', [MerchantBulkImportController::class, 'index'])->name('api.v1.merchant.bulk-imports.index');
            Route::get('/stores/{store}/bulk-imports/template', [MerchantBulkImportController::class, 'template'])->name('api.v1.merchant.bulk-imports.template');
            Route::post('/stores/{store}/bulk-imports', [MerchantBulkImportController::class, 'store'])->name('api.v1.merchant.bulk-imports.store');
            Route::get('/bulk-imports/{import}', [MerchantBulkImportController::class, 'show'])->name('api.v1.merchant.bulk-imports.show');
            Route::patch('/bulk-imports/{import}/rows/{rowId}', [MerchantBulkImportController::class, 'updateRow'])->name('api.v1.merchant.bulk-imports.rows.update');
            Route::post('/bulk-imports/{import}/confirm', [MerchantBulkImportController::class, 'confirm'])->name('api.v1.merchant.bulk-imports.confirm');
            Route::get('/bulk-imports/{import}/error-report', [MerchantBulkImportController::class, 'errorReport'])->name('api.v1.merchant.bulk-imports.error-report');
            Route::delete('/bulk-imports/{import}', [MerchantBulkImportController::class, 'destroy'])->name('api.v1.merchant.bulk-imports.destroy');

            // Listings Management
            Route::get('/businesses/{merchant}/listings', [ListingController::class, 'businessIndex'])->name('api.v1.merchant.business-listings.index');
            Route::get('/stores/{store}/listings', [ListingController::class, 'index'])->name('api.v1.merchant.listings.index');
            Route::post('/stores/{store}/listings', [ListingController::class, 'store'])->name('api.v1.merchant.listings.store');
            Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('api.v1.merchant.listings.show');
            Route::patch('/listings/{listing}', [ListingController::class, 'update'])->name('api.v1.merchant.listings.update');
            Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->name('api.v1.merchant.listings.destroy');
            Route::post('/listings/{listing}/publish', [ListingController::class, 'publish'])->name('api.v1.merchant.listings.publish');
            Route::post('/listings/{listing}/duplicate', [ListingController::class, 'duplicate'])->name('api.v1.merchant.listings.duplicate');
            Route::post('/listings/{listing}/toggle-status', [ListingController::class, 'toggleStatus'])->name('api.v1.merchant.listings.toggle-status');
            Route::post('/listings/{listing}/media', [ListingController::class, 'uploadMedia'])->name('api.v1.merchant.listings.media.store');
            Route::patch('/listings/{listing}/media/reorder', [ListingController::class, 'reorderMedia'])->name('api.v1.merchant.listings.media.reorder');
            Route::delete('/listings/{listing}/media/{mediaId}', [ListingController::class, 'deleteMedia'])->name('api.v1.merchant.listings.media.destroy');
            Route::get('/listings/{listing}/status-history', [ListingController::class, 'statusHistory'])->name('api.v1.merchant.listings.status-history');

            // Audited Inventory Management
            Route::get('/stores/{store}/inventory', [MerchantInventoryController::class, 'index'])->name('api.v1.merchant.inventory.index');
            Route::get('/inventory/{listing}/movements', [MerchantInventoryController::class, 'movements'])->name('api.v1.merchant.inventory.movements');
            Route::post('/inventory/{listing}/adjust', [MerchantInventoryController::class, 'adjust'])->name('api.v1.merchant.inventory.adjust');

            // Merchant Promotional Discounts
            Route::get('/stores/{store}/discounts', [MerchantDiscountController::class, 'index'])->name('api.v1.merchant.discounts.index');
            Route::post('/stores/{store}/discounts', [MerchantDiscountController::class, 'store'])->name('api.v1.merchant.discounts.store');
            Route::patch('/discounts/{discountId}', [MerchantDiscountController::class, 'update'])->name('api.v1.merchant.discounts.update');
            Route::post('/discounts/{discountId}/toggle', [MerchantDiscountController::class, 'toggle'])->name('api.v1.merchant.discounts.toggle');
            Route::delete('/discounts/{discountId}', [MerchantDiscountController::class, 'destroy'])->name('api.v1.merchant.discounts.destroy');

            // Merchant Orders & Fulfillment
            Route::get('/businesses/{merchant}/orders', [MerchantOrderController::class, 'businessIndex'])->name('api.v1.merchant.business-orders.index');
            Route::get('/stores/{store}/orders', [MerchantOrderController::class, 'index'])->name('api.v1.merchant.orders.index');
            Route::get('/orders/{suborder}', [MerchantOrderController::class, 'show'])->name('api.v1.merchant.orders.show');
            Route::post('/orders/{suborder}/status', [MerchantOrderController::class, 'updateStatus'])->name('api.v1.merchant.orders.status');
            Route::post('/orders/{suborder}/verify-delivery-otp', [MerchantOrderController::class, 'verifyDeliveryOtp'])
                ->middleware('throttle:10,1')
                ->name('api.v1.merchant.orders.verify-delivery-otp');

            // Merchant Negotiations
            Route::get('/negotiations', [MerchantNegotiationController::class, 'index'])->name('api.v1.merchant.negotiations.index');
            Route::get('/negotiations/{negotiation}', [MerchantNegotiationController::class, 'show'])->name('api.v1.merchant.negotiations.show');
            Route::post('/negotiations/{negotiation}/messages', [MerchantNegotiationController::class, 'postMessage'])->name('api.v1.merchant.negotiations.messages.store');
            Route::post('/negotiations/{negotiation}/offers', [MerchantNegotiationController::class, 'submitOffer'])->name('api.v1.merchant.negotiations.offers.store');
            Route::post('/negotiations/{negotiation}/accept', [MerchantNegotiationController::class, 'accept'])->name('api.v1.merchant.negotiations.accept');
            Route::post('/negotiations/{negotiation}/reject', [MerchantNegotiationController::class, 'reject'])->name('api.v1.merchant.negotiations.reject');

            // Merchant Finance & Settlements (read-only)
            Route::get('/businesses/{merchant}/finance/overview', [MerchantFinanceController::class, 'businessOverview'])->name('api.v1.merchant.finance.business-overview');
            Route::get('/stores/{store}/finance/overview', [MerchantFinanceController::class, 'storeOverview'])->name('api.v1.merchant.finance.store-overview');
            Route::get('/businesses/{merchant}/finance/ledger', [MerchantFinanceController::class, 'businessLedger'])->name('api.v1.merchant.finance.business-ledger');
            Route::get('/stores/{store}/finance/ledger', [MerchantFinanceController::class, 'storeLedger'])->name('api.v1.merchant.finance.store-ledger');
            Route::get('/businesses/{merchant}/settlements', [MerchantFinanceController::class, 'settlements'])->name('api.v1.merchant.settlements.index');
            Route::get('/settlements/{settlement}', [MerchantFinanceController::class, 'settlementShow'])->name('api.v1.merchant.settlements.show');
            Route::get('/businesses/{merchant}/payout-preferences', [MerchantFinanceController::class, 'payoutPreferences'])->name('api.v1.merchant.payout-preferences.show');
            Route::patch('/businesses/{merchant}/payout-preferences', [MerchantFinanceController::class, 'updatePayoutPreferences'])->name('api.v1.merchant.payout-preferences.update');

            // Merchant Refunds & Disputes
            Route::get('/businesses/{merchant}/disputes', [MerchantDisputeController::class, 'businessIndex'])->name('api.v1.merchant.disputes.business-index');
            Route::get('/stores/{store}/disputes', [MerchantDisputeController::class, 'storeIndex'])->name('api.v1.merchant.disputes.store-index');
            Route::get('/disputes/{refundRequest}', [MerchantDisputeController::class, 'show'])->name('api.v1.merchant.disputes.show');
            Route::post('/disputes/{refundRequest}/respond', [MerchantDisputeController::class, 'respond'])->name('api.v1.merchant.disputes.respond');

            // Merchant Analytics & Reports
            Route::get('/businesses/{merchant}/analytics', [MerchantAnalyticsController::class, 'businessShow'])->name('api.v1.merchant.analytics.business');
            Route::get('/stores/{store}/analytics', [MerchantAnalyticsController::class, 'storeShow'])->name('api.v1.merchant.analytics.store');

            // Merchant Team & Staff Management (owner + staff with phone OTP verification)
            Route::get('/businesses/{merchant}/team', [MerchantTeamController::class, 'index'])->name('api.v1.merchant.team.index');
            Route::post('/businesses/{merchant}/team/send-otp', [MerchantTeamController::class, 'sendOtp'])
                ->middleware('throttle:10,1')
                ->name('api.v1.merchant.team.send-otp');
            Route::post('/businesses/{merchant}/team', [MerchantTeamController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('api.v1.merchant.team.store');
            Route::patch('/businesses/{merchant}/team/{member}', [MerchantTeamController::class, 'update'])->name('api.v1.merchant.team.update');
            Route::delete('/businesses/{merchant}/team/{member}', [MerchantTeamController::class, 'destroy'])->name('api.v1.merchant.team.destroy');
        });

        // Driver Auth (throttled public OTP endpoints) + Driver Onboarding & Profile (role:driver|super_admin)
        Route::prefix('driver')->group(function (): void {
            Route::post('/auth/send-otp', [DriverAuthController::class, 'sendOtp'])
                ->withoutMiddleware(['auth:sanctum', 'throttle:60,1'])
                ->middleware('throttle:10,1')
                ->name('api.v1.driver.auth.send-otp');
            Route::post('/auth/verify-otp', [DriverAuthController::class, 'verifyOtp'])
                ->withoutMiddleware(['auth:sanctum', 'throttle:60,1'])
                ->middleware('throttle:10,1')
                ->name('api.v1.driver.auth.verify-otp');

            Route::middleware('role:driver|super_admin')->group(function (): void {
                Route::post('/auth/logout', [DriverAuthController::class, 'logout'])->name('api.v1.driver.auth.logout');
                Route::get('/me', [DriverAuthController::class, 'me'])->name('api.v1.driver.me');
                Route::get('/onboarding', [DriverOnboardingController::class, 'onboarding'])->name('api.v1.driver.onboarding');
                Route::patch('/profile', [DriverOnboardingController::class, 'updateProfile'])->name('api.v1.driver.profile.update');
                Route::get('/documents', [DriverOnboardingController::class, 'documents'])->name('api.v1.driver.documents.index');
                Route::post('/documents', [DriverOnboardingController::class, 'uploadDocuments'])->name('api.v1.driver.documents.store');
                Route::get('/vehicle-types', [DriverOnboardingController::class, 'vehicleTypes'])->name('api.v1.driver.vehicle-types');
                Route::get('/vehicles', [DriverOnboardingController::class, 'vehicles'])->name('api.v1.driver.vehicles.index');
                Route::post('/vehicles', [DriverOnboardingController::class, 'storeVehicle'])->name('api.v1.driver.vehicles.store');

                // Phase 2: Availability, GPS & Uber-style Assignment Dispatch
                Route::get('/dashboard', [DriverDispatchController::class, 'dashboard'])->name('api.v1.driver.dashboard');
                Route::get('/availability', [DriverDispatchController::class, 'availability'])->name('api.v1.driver.availability.show');
                Route::post('/availability', [DriverDispatchController::class, 'updateAvailability'])->name('api.v1.driver.availability.update');
                Route::post('/location', [DriverDispatchController::class, 'updateLocation'])->name('api.v1.driver.location');
                Route::get('/assignments', [DriverDispatchController::class, 'assignments'])->name('api.v1.driver.assignments.index');
                Route::get('/assignments/{assignment}', [DriverDispatchController::class, 'showAssignment'])->name('api.v1.driver.assignments.show');
                Route::post('/assignments/{assignment}/accept', [DriverDispatchController::class, 'acceptAssignment'])->name('api.v1.driver.assignments.accept');
                Route::post('/assignments/{assignment}/reject', [DriverDispatchController::class, 'rejectAssignment'])->name('api.v1.driver.assignments.reject');

                // Phase 3: Active Delivery Lifecycle & Customer Handover OTP
                Route::get('/deliveries/active', [DriverDeliveryController::class, 'active'])->name('api.v1.driver.deliveries.active');
                Route::get('/deliveries', [DriverDeliveryController::class, 'history'])->name('api.v1.driver.deliveries.index');
                Route::get('/deliveries/{assignment}', [DriverDeliveryController::class, 'show'])->name('api.v1.driver.deliveries.show');
                Route::post('/deliveries/{assignment}/arrive-pickup', [DriverDeliveryController::class, 'arrivePickup'])->name('api.v1.driver.deliveries.arrive-pickup');
                Route::post('/deliveries/{assignment}/confirm-collection', [DriverDeliveryController::class, 'confirmCollection'])
                    ->middleware('throttle:10,1')
                    ->name('api.v1.driver.deliveries.confirm-collection');
                Route::post('/deliveries/{assignment}/start', [DriverDeliveryController::class, 'start'])->name('api.v1.driver.deliveries.start');
                Route::post('/deliveries/{assignment}/arrive-destination', [DriverDeliveryController::class, 'arriveDestination'])->name('api.v1.driver.deliveries.arrive-destination');
                Route::post('/deliveries/{assignment}/verify-handover', [DriverDeliveryController::class, 'verifyHandover'])
                    ->middleware('throttle:10,1')
                    ->name('api.v1.driver.deliveries.verify-handover');

                // Phase 4: Earnings, Transactions & Cash Reconciliation
                Route::get('/earnings', [DriverFinanceController::class, 'earnings'])->name('api.v1.driver.earnings');
                Route::get('/transactions', [DriverFinanceController::class, 'transactions'])->name('api.v1.driver.transactions');
                Route::get('/reconciliation', [DriverFinanceController::class, 'reconciliations'])->name('api.v1.driver.reconciliation.index');
                Route::post('/reconciliation', [DriverFinanceController::class, 'submitReconciliation'])->name('api.v1.driver.reconciliation.store');
                Route::get('/reconciliation/{reconciliation}/receipt', [DriverFinanceController::class, 'receipt'])->name('api.v1.driver.reconciliation.receipt');

                // Phase 5: Notifications & FCM Devices
                Route::get('/notifications', [DriverNotificationController::class, 'index'])->name('api.v1.driver.notifications.index');
                Route::patch('/notifications/{notification}/read', [DriverNotificationController::class, 'markRead'])->name('api.v1.driver.notifications.read');
                Route::post('/notifications/read-all', [DriverNotificationController::class, 'markAllRead'])->name('api.v1.driver.notifications.read-all');
                Route::post('/devices', [DriverNotificationController::class, 'registerDevice'])->name('api.v1.driver.devices.store');
                Route::delete('/devices/{device}', [DriverNotificationController::class, 'revokeDevice'])->name('api.v1.driver.devices.destroy');
            });
        });

        // Admin Moderation & Verification Queues (Admin/Super Admin only)
        Route::prefix('admin')->middleware('role:super_admin|admin')->group(function (): void {
            Route::get('/listings-moderation', [ListingModerationController::class, 'index'])->name('api.v1.admin.listings.index');
            Route::post('/listings-moderation/batch-decisions', [ListingModerationController::class, 'batchDecide'])->name('api.v1.admin.listings.batch-decide');
            Route::post('/listings-moderation/{listing}/decisions', [ListingModerationController::class, 'decide'])->name('api.v1.admin.listings.decide');

            Route::get('/merchants-verification', [VerificationDecisionController::class, 'index'])->name('api.v1.admin.verification.index');
            Route::post('/merchants-verification/{merchant}/decisions', [VerificationDecisionController::class, 'decide'])->name('api.v1.admin.verification.decide');
        });
    });
});
