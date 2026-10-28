<?php

use App\Http\Controllers\Merchant\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Merchant & Store Owner Portal Routes
| Prefix: /merchant (or /ar/merchant) | Name: merchant.* (or ar.merchant.*)
| Middleware: ['auth:web', 'role:merchant|super_admin']
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

    return redirect()->route($lp.'merchant.dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
