<?php

use App\Http\Controllers\Merchant\DashboardController;
use App\Http\Controllers\Merchant\FinanceController;
use App\Http\Controllers\Merchant\InventoryController;
use App\Http\Controllers\Merchant\OnboardingWebController;
use App\Http\Controllers\Merchant\OrderController;
use App\Http\Controllers\Merchant\ProductController;
use App\Http\Controllers\Merchant\StoreController;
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

// 1. Products & Offer Management (Method A: Create New, Method B: Claim Existing)
Route::prefix('products')->name('products.')->group(function (): void {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::get('/create', [ProductController::class, 'create'])->name('create');
    Route::post('/create', [ProductController::class, 'storeNewProduct'])->name('store_new');
    Route::post('/claim', [ProductController::class, 'claim'])->name('claim');
    Route::get('/catalog-search', [ProductController::class, 'searchCatalog'])->name('catalog_search');
    Route::get('/subcategories/{category}', [ProductController::class, 'subcategories'])->name('subcategories');
    Route::get('/category-attributes/{category}', [ProductController::class, 'categoryAttributes'])->name('category_attributes');
    Route::get('/{listing}/edit', [ProductController::class, 'edit'])->name('edit');
    Route::get('/{listing}/duplicate', [ProductController::class, 'duplicate'])->name('duplicate');
    Route::put('/{listing}', [ProductController::class, 'update'])->name('update');
});

// 2. Branch Inventory & Movement Audit
Route::prefix('inventory')->name('inventory.')->group(function (): void {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::get('/{listing}/history', [InventoryController::class, 'history'])->name('history');
});

// 3. Orders, Fraud Prevention & Delivery OTP
Route::prefix('orders')->name('orders.')->group(function (): void {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('/{suborder}', [OrderController::class, 'show'])->name('show');
    Route::post('/{suborder}/status', [OrderController::class, 'updateStatus'])->name('update_status');
    Route::post('/{suborder}/verify-delivery-otp', [OrderController::class, 'verifyDeliveryOtp'])->name('verify_delivery_otp');
    Route::post('/disputes/{refundRequest}/respond', [OrderController::class, 'respondToDispute'])->name('respond_dispute');
});

// 4. Managed Stores & Multi-Store Management
Route::prefix('stores')->name('stores.')->group(function (): void {
    Route::get('/', [StoreController::class, 'index'])->name('index');
    Route::get('/create', [StoreController::class, 'create'])->name('create');
    Route::post('/', [StoreController::class, 'store'])->name('store');
    Route::get('/{store}/edit', [StoreController::class, 'edit'])->name('edit');
    Route::put('/{store}', [StoreController::class, 'update'])->name('update');
    Route::post('/{store}/switch', [StoreController::class, 'switch'])->name('switch');
});

// 5. Finance & Settlements
Route::prefix('finance')->name('finance.')->group(function (): void {
    Route::get('/', [FinanceController::class, 'index'])->name('index');
});
