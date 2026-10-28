<?php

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
