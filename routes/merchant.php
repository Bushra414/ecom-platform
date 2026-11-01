<?php

use App\Http\Controllers\Merchant\DashboardController;
use App\Http\Controllers\Merchant\OnboardingWebController;
use App\Http\Middleware\RedirectIfMerchantVerified;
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

// Guided Onboarding Workflow (Locked out permanently once verified)
Route::prefix('onboarding')
    ->name('onboarding')
    ->middleware(RedirectIfMerchantVerified::class)
    ->group(function (): void {
        Route::get('/', [OnboardingWebController::class, 'index']);
        Route::get('/business', [OnboardingWebController::class, 'businessForm'])->name('.business');
        Route::post('/business', [OnboardingWebController::class, 'saveBusiness'])->name('.business.save');
        Route::get('/store', [OnboardingWebController::class, 'storeForm'])->name('.store');
        Route::post('/store', [OnboardingWebController::class, 'saveStore'])->name('.store.save');
        Route::get('/listing', [OnboardingWebController::class, 'listingForm'])->name('.listing');
        Route::post('/listing', [OnboardingWebController::class, 'saveListing'])->name('.listing.save');
        Route::get('/verification', [OnboardingWebController::class, 'verificationForm'])->name('.verification');
        Route::post('/verification', [OnboardingWebController::class, 'saveVerification'])->name('.verification.save');
    });
