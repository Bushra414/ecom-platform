<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminRefundController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSettlementController;
use App\Http\Controllers\Admin\CatalogProposalController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MarketDistrictController;
use App\Http\Controllers\Admin\MerchantDocumentAccessController;
use App\Http\Controllers\Admin\MerchantVerificationController;
use App\Http\Controllers\Admin\ProductApprovalController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\WorkQueueController;
use Illuminate\Http\Request;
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

// Reroute /admin (or /ar/admin): if authenticated as admin -> dashboard, otherwise -> admin.login
Route::get('/', function (Request $request) {
    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';
    $user = $request->user();

    if ($user && $user->hasRole(['admin', 'super_admin'])) {
        return redirect()->route($lp.'admin.dashboard');
    }

    return redirect()->route($lp.'admin.login');
})->name('index');

// Protected operational console (Unauthenticated visitors, customers, and merchants receive 404)
Route::middleware('admin.access')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Shortcut /admin/products to approval queue
    Route::get('/products', function () {
        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.products.approval.index');
    });

    // Merchant KYC Verification Review
    Route::prefix('merchants/verification')->name('merchants.verification.')->group(function (): void {
        Route::get('/', [MerchantVerificationController::class, 'index'])->name('index');
        Route::get('/documents/{document}/preview', [MerchantDocumentAccessController::class, 'preview'])->name('documents.preview');
        Route::get('/documents/{document}/download', [MerchantDocumentAccessController::class, 'download'])->name('documents.download');
        Route::get('/{merchant}', [MerchantVerificationController::class, 'show'])->name('show');
        Route::post('/{merchant}/decide', [MerchantVerificationController::class, 'decide'])->name('decide');
    });

    // Product & Listing Moderation Queue
    Route::prefix('products/approval')->name('products.approval.')->group(function (): void {
        Route::get('/', [ProductApprovalController::class, 'index'])->name('index');
        Route::get('/{listing}', [ProductApprovalController::class, 'show'])->name('show');
        Route::post('/{listing}/decide', [ProductApprovalController::class, 'decide'])->name('decide');
    });

    // Unified Operations Work Queue (ADM-02)
    Route::get('/work-queue', [WorkQueueController::class, 'index'])->name('work_queue.index');

    // Commercial Districts / Street Hubs (ADM-03)
    Route::get('/markets', [MarketDistrictController::class, 'index'])->name('markets.index');

    // Catalog Product Proposals (ADM-08)
    Route::get('/catalog-proposals', [CatalogProposalController::class, 'index'])->name('catalog_proposals.index');

    // Centralized Taxonomy & Classification Management (Store Types, Categories, Attributes, Customer Filters)
    Route::prefix('taxonomy')->name('taxonomy.')->group(function (): void {
        Route::get('/', [TaxonomyController::class, 'index'])->name('index');

        // Store Types
        Route::get('/store-types', [TaxonomyController::class, 'storeTypesIndex'])->name('store_types.index');
        Route::get('/store-types/create', [TaxonomyController::class, 'storeTypesCreate'])->name('store_types.create');
        Route::post('/store-types', [TaxonomyController::class, 'storeTypesStore'])->name('store_types.store');
        Route::get('/store-types/{storeType}/edit', [TaxonomyController::class, 'storeTypesEdit'])->name('store_types.edit');
        Route::put('/store-types/{storeType}', [TaxonomyController::class, 'storeTypesUpdate'])->name('store_types.update');
        Route::delete('/store-types/{storeType}', [TaxonomyController::class, 'storeTypesDestroy'])->name('store_types.destroy');

        // Categories & Subcategories
        Route::get('/categories', [TaxonomyController::class, 'categoriesIndex'])->name('categories.index');
        Route::get('/categories/create', [TaxonomyController::class, 'categoriesCreate'])->name('categories.create');
        Route::post('/categories', [TaxonomyController::class, 'categoriesStore'])->name('categories.store');
        Route::get('/categories/{category}/edit', [TaxonomyController::class, 'categoriesEdit'])->name('categories.edit');
        Route::put('/categories/{category}', [TaxonomyController::class, 'categoriesUpdate'])->name('categories.update');
        Route::delete('/categories/{category}', [TaxonomyController::class, 'categoriesDestroy'])->name('categories.destroy');

        // Attributes & Filters
        Route::get('/attributes', [TaxonomyController::class, 'attributesIndex'])->name('attributes.index');
        Route::get('/attributes/create', [TaxonomyController::class, 'attributesCreate'])->name('attributes.create');
        Route::post('/attributes', [TaxonomyController::class, 'attributesStore'])->name('attributes.store');
        Route::get('/attributes/{attribute}/edit', [TaxonomyController::class, 'attributesEdit'])->name('attributes.edit');
        Route::put('/attributes/{attribute}', [TaxonomyController::class, 'attributesUpdate'])->name('attributes.update');
        Route::delete('/attributes/{attribute}', [TaxonomyController::class, 'attributesDestroy'])->name('attributes.destroy');
    });

    // Orders Oversight (ADM-11)
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');

    // Refunds & Disputes (ADM-13)
    Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');

    // Merchant Settlements & Payouts (ADM-15)
    Route::get('/settlements', [AdminSettlementController::class, 'index'])->name('settlements.index');

    // Platform Settings & Governance (ADM-20)
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
});
