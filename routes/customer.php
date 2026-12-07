<?php

use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CustomerNegotiationController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\Customer\CustomerSettingsController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Customer\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Account Portal Routes
| Prefix: /customer (or /ar/customer) | Name: customer.* (or ar.customer.*)
| Middleware: ['auth:web', 'role:customer|super_admin']
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return localized_redirect('customer.dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Customer Orders & Live Timeline Tracking (C-17, C-18)
Route::prefix('orders')->name('orders.')->group(function (): void {
    Route::get('/', [CustomerOrderController::class, 'index'])->name('index');
    Route::get('/{order}', [CustomerOrderController::class, 'show'])->name('show');
    Route::post('/{order}/suborders/{suborder}/cancel', [CustomerOrderController::class, 'cancelSuborder'])->name('suborders.cancel');
    Route::post('/{order}/suborders/{suborder}/refunds', [CustomerOrderController::class, 'storeRefund'])->name('suborders.refunds.store');
});

// Customer Delivery Address Book
Route::prefix('addresses')->name('addresses.')->group(function (): void {
    Route::get('/', [AddressController::class, 'index'])->name('index');
    Route::post('/', [AddressController::class, 'store'])->name('store');
    Route::patch('/{address}', [AddressController::class, 'update'])->name('update');
    Route::patch('/{address}/default', [AddressController::class, 'setDefault'])->name('default');
    Route::delete('/{address}', [AddressController::class, 'destroy'])->name('destroy');
});
Route::get('/governorates/{governorate}/cities', [AddressController::class, 'citiesForGovernorate'])->name('governorates.cities');

// Customer Wishlist
Route::prefix('wishlist')->name('wishlist.')->group(function (): void {
    Route::get('/', [WishlistController::class, 'index'])->name('index');
    Route::post('/toggle', [WishlistController::class, 'toggle'])->name('toggle');
    Route::delete('/{wishlist}', [WishlistController::class, 'destroy'])->name('destroy');
});

// Customer Verified Reviews
Route::prefix('reviews')->name('reviews.')->group(function (): void {
    Route::get('/', [ReviewController::class, 'index'])->name('index');
    Route::post('/', [ReviewController::class, 'store'])->name('store');
    Route::delete('/{review}', [ReviewController::class, 'destroy'])->name('destroy');
});

// Customer Conversations & Negotiations
Route::prefix('negotiations')->name('negotiations.')->group(function (): void {
    Route::get('/', [CustomerNegotiationController::class, 'index'])->name('index');
    Route::post('/', [CustomerNegotiationController::class, 'store'])->name('store');
    Route::get('/{negotiation}', [CustomerNegotiationController::class, 'show'])->name('show');
    Route::post('/{negotiation}/messages', [CustomerNegotiationController::class, 'postMessage'])->name('messages.store');
    Route::post('/{negotiation}/offers', [CustomerNegotiationController::class, 'submitOffer'])->name('offers.store');
    Route::post('/{negotiation}/accept', [CustomerNegotiationController::class, 'accept'])->name('accept');
    Route::post('/{negotiation}/reject', [CustomerNegotiationController::class, 'reject'])->name('reject');
    Route::post('/{negotiation}/cancel', [CustomerNegotiationController::class, 'cancel'])->name('cancel');
    Route::post('/{negotiation}/add-to-cart', [CustomerNegotiationController::class, 'addToCart'])->name('add_to_cart');
});

// Customer Account Settings (C-21)
Route::prefix('settings')->name('settings.')->group(function (): void {
    Route::get('/', [CustomerSettingsController::class, 'index'])->name('index');
    Route::post('/profile', [CustomerSettingsController::class, 'updateProfile'])->name('profile.update');
    Route::post('/security', [CustomerSettingsController::class, 'updateSecurity'])->name('security.update');
    Route::post('/delete-account', [CustomerSettingsController::class, 'destroy'])->name('destroy');
});
