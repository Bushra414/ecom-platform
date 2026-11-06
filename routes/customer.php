<?php

use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\Customer\CustomerSettingsController;
use App\Http\Controllers\Customer\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Account Portal Routes
| Prefix: /customer (or /ar/customer) | Name: customer.* (or ar.customer.*)
| Middleware: ['auth:web', 'role:customer|super_admin']
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

    return redirect()->route($lp.'customer.dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Customer Orders & Live Timeline Tracking (C-17, C-18)
Route::prefix('orders')->name('orders.')->group(function (): void {
    Route::get('/', [CustomerOrderController::class, 'index'])->name('index');
    Route::get('/{order}', [CustomerOrderController::class, 'show'])->name('show');
});

// Customer Account Settings (C-21)
Route::prefix('settings')->name('settings.')->group(function (): void {
    Route::get('/', [CustomerSettingsController::class, 'index'])->name('index');
    Route::post('/profile', [CustomerSettingsController::class, 'updateProfile'])->name('profile.update');
    Route::post('/security', [CustomerSettingsController::class, 'updateSecurity'])->name('security.update');
    Route::post('/delete-account', [CustomerSettingsController::class, 'destroy'])->name('destroy');
});
