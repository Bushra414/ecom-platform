<?php

use App\Http\Controllers\Merchant\BulkImportController;
use App\Http\Controllers\Merchant\DashboardController;
use App\Http\Controllers\Merchant\FinanceController;
use App\Http\Controllers\Merchant\InventoryController;
use App\Http\Controllers\Merchant\MerchantDiscountController;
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
    return localized_redirect('merchant.dashboard');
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
        Route::get('/phone-otp', [OnboardingWebController::class, 'phoneOtpForm'])->name('.phone_otp');
        Route::post('/phone-otp', [OnboardingWebController::class, 'verifyPhoneOtp'])->name('.phone_otp.verify');
        Route::post('/phone-otp/resend', [OnboardingWebController::class, 'resendPhoneOtp'])->name('.phone_otp.resend');
        Route::get('/email-otp', [OnboardingWebController::class, 'emailOtpForm'])->name('.email_otp');
        Route::post('/email-otp', [OnboardingWebController::class, 'verifyEmailOtp'])->name('.email_otp.verify');
        Route::post('/email-otp/resend', [OnboardingWebController::class, 'resendEmailOtp'])->name('.email_otp.resend');
        Route::get('/store', [OnboardingWebController::class, 'storeForm'])->name('.store');
        Route::post('/store', [OnboardingWebController::class, 'saveStore'])->name('.store.save');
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
    Route::post('/barcode-lookup', [ProductController::class, 'barcodeLookup'])->name('barcode_lookup');
    Route::prefix('bulk')->name('bulk.')->group(function (): void {
        Route::get('/', [BulkImportController::class, 'index'])->name('index');
        Route::get('/template', [BulkImportController::class, 'template'])->name('template');
        Route::post('/', [BulkImportController::class, 'store'])->name('store');
        Route::get('/{import}', [BulkImportController::class, 'review'])->name('review');
        Route::patch('/{import}/rows/{rowId}', [BulkImportController::class, 'updateRow'])->name('rows.update');
        Route::post('/{import}/confirm', [BulkImportController::class, 'confirm'])->name('confirm');
        Route::get('/{import}/error-report', [BulkImportController::class, 'errorReport'])->name('error_report');
        Route::delete('/{import}', [BulkImportController::class, 'destroy'])->name('destroy');
    });
    Route::get('/subcategories/{category}', [ProductController::class, 'subcategories'])->name('subcategories');
    Route::get('/category-attributes/{category}', [ProductController::class, 'categoryAttributes'])->name('category_attributes');
    Route::get('/{listing}/edit', [ProductController::class, 'edit'])->name('edit');
    Route::get('/{listing}/duplicate', [ProductController::class, 'duplicate'])->name('duplicate');
    Route::put('/{listing}', [ProductController::class, 'update'])->name('update');
    Route::delete('/{listing}', [ProductController::class, 'destroy'])->name('destroy');
    Route::post('/{listing}/toggle-status', [ProductController::class, 'toggleStatus'])->name('toggle_status');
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
    Route::post('/{suborder}/verify-delivery-otp', [OrderController::class, 'verifyDeliveryOtp'])->middleware('throttle:10,1')->name('verify_delivery_otp');
    Route::post('/{suborder}/negotiations/{negotiation}/messages', [OrderController::class, 'postNegotiationMessage'])->name('negotiations.messages.store');
    Route::post('/{suborder}/negotiations/{negotiation}/offers', [OrderController::class, 'submitNegotiationOffer'])->name('negotiations.offers.store');
    Route::post('/{suborder}/negotiations/{negotiation}/accept', [OrderController::class, 'acceptNegotiationOffer'])->name('negotiations.accept');
    Route::post('/{suborder}/negotiations/{negotiation}/reject', [OrderController::class, 'rejectNegotiationOffer'])->name('negotiations.reject');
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
    Route::post('/{store}/deactivate', [StoreController::class, 'deactivate'])->name('deactivate');
    Route::post('/{store}/activate', [StoreController::class, 'activate'])->name('activate');
    Route::get('/{store}/photos/{type}', [StoreController::class, 'photo'])->name('photo');
});

// 5. Discounts & Special Offers Management
Route::prefix('discounts')->name('discounts.')->group(function (): void {
    Route::get('/', [MerchantDiscountController::class, 'index'])->name('index');
    Route::get('/create', [MerchantDiscountController::class, 'create'])->name('create');
    Route::post('/', [MerchantDiscountController::class, 'store'])->name('store');
    Route::get('/{discount}/edit', [MerchantDiscountController::class, 'edit'])->name('edit');
    Route::put('/{discount}', [MerchantDiscountController::class, 'update'])->name('update');
    Route::post('/{discount}/toggle-status', [MerchantDiscountController::class, 'toggleStatus'])->name('toggle_status');
    Route::delete('/{discount}', [MerchantDiscountController::class, 'destroy'])->name('destroy');
});

// 6. Finance & Settlements
Route::prefix('finance')->name('finance.')->group(function (): void {
    Route::get('/', [FinanceController::class, 'index'])->name('index');
});
