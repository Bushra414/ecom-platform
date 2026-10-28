<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Super-Admin & Platform Operations Routes
| Prefix: /admin (or /ar/admin) | Name: admin.* (or ar.admin.*)
|--------------------------------------------------------------------------
*/

// Dedicated administrative login & session termination
Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

// Protected operational console (Unauthenticated visitors, customers, and merchants receive 404)
Route::middleware('admin.access')->group(function (): void {
    Route::get('/', function () {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});
