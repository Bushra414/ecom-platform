<?php

use App\Modules\Identity\Http\Controllers\Api\AuthController;
use App\Modules\Identity\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Shopping Streets Marketplace v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {
    // Throttled auth endpoints (10 attempts per minute)
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'register'])->name('api.v1.auth.register');
        Route::post('/auth/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
    });

    // Authenticated routes via Sanctum revocable device tokens
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/me', [ProfileController::class, 'show'])->name('api.v1.me.show');
        Route::patch('/me', [ProfileController::class, 'update'])->name('api.v1.me.update');
    });
});
