<?php

use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminFinanceController;
use App\Http\Controllers\Admin\AdminMerchantController;
use App\Http\Controllers\Admin\AdminMfaController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminRefundController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminSettlementController;
use App\Http\Controllers\Admin\AdminStoreController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\CatalogProposalController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryMatchingController;
use App\Http\Controllers\Admin\DeliveryOverviewController;
use App\Http\Controllers\Admin\DeliveryPricingController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\DriverVehicleController;
use App\Http\Controllers\Admin\MarketDistrictController;
use App\Http\Controllers\Admin\MerchantDocumentAccessController;
use App\Http\Controllers\Admin\MerchantVerificationController;
use App\Http\Controllers\Admin\ProductApprovalController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\VehicleTypeController;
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
Route::middleware(['admin.access', 'admin.mfa'])->group(function (): void {
    // Admin TOTP MFA
    Route::prefix('mfa')->name('mfa.')->group(function (): void {
        Route::get('/setup', [AdminMfaController::class, 'setup'])->name('setup');
        Route::post('/setup', [AdminMfaController::class, 'enable'])->name('enable');
        Route::get('/challenge', [AdminMfaController::class, 'challenge'])->name('challenge');
        Route::post('/challenge', [AdminMfaController::class, 'verify'])->name('verify')->middleware('throttle:10,1');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Merchant & Store Oversight
    Route::prefix('merchants')->name('merchants.')->group(function (): void {
        Route::get('/', [AdminMerchantController::class, 'index'])->name('index');
        Route::get('/{merchant}/overview', [AdminMerchantController::class, 'show'])->name('show');
        Route::post('/{merchant}/suspend', [AdminMerchantController::class, 'suspend'])->name('suspend');
        Route::post('/{merchant}/reactivate', [AdminMerchantController::class, 'reactivate'])->name('reactivate');
    });

    Route::prefix('stores')->name('stores.')->group(function (): void {
        Route::get('/', [AdminStoreController::class, 'index'])->name('index');
        Route::get('/{store}', [AdminStoreController::class, 'show'])->name('show');
        Route::post('/{store}/suspend', [AdminStoreController::class, 'suspend'])->name('suspend');
        Route::post('/{store}/reactivate', [AdminStoreController::class, 'reactivate'])->name('reactivate');
        Route::post('/{store}/disable-listings', [AdminStoreController::class, 'disableListings'])->name('disable-listings');
    });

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
        Route::get('/stores/{store}/photos/{type}', [MerchantDocumentAccessController::class, 'previewStorePhoto'])->name('stores.photos.preview');
        Route::get('/{merchant}', [MerchantVerificationController::class, 'show'])->name('show');
        Route::post('/{merchant}/decide', [MerchantVerificationController::class, 'decide'])->name('decide');
        Route::post('/{merchant}/flag', [MerchantVerificationController::class, 'flagStage'])->name('flag');
    });

    // Product & Listing Moderation Queue
    Route::prefix('products/approval')->name('products.approval.')->group(function (): void {
        Route::get('/', [ProductApprovalController::class, 'index'])->name('index');
        Route::post('/batch-decide', [ProductApprovalController::class, 'batchDecide'])->name('batch_decide');
        Route::get('/batches/{import}', [ProductApprovalController::class, 'batchShow'])->name('batches.show');
        Route::post('/batches/{import}/decide', [ProductApprovalController::class, 'batchImportDecide'])->name('batches.decide');
        Route::get('/{listing}', [ProductApprovalController::class, 'show'])->name('show');
        Route::post('/{listing}/decide', [ProductApprovalController::class, 'decide'])->name('decide');
    });

    // Unified Operations Work Queue (ADM-02)
    Route::get('/work-queue', [WorkQueueController::class, 'index'])->name('work_queue.index');

    // Commercial Districts / Street Hubs (ADM-03)
    Route::prefix('markets')->name('markets.')->group(function (): void {
        Route::get('/', [MarketDistrictController::class, 'index'])->name('index');
        Route::get('/create', [MarketDistrictController::class, 'create'])->name('create');
        Route::post('/', [MarketDistrictController::class, 'store'])->name('store');

        // Merchant District Requests Queue
        Route::prefix('requests')->name('requests.')->group(function (): void {
            Route::get('/', [MarketDistrictController::class, 'requestsIndex'])->name('index');
            Route::get('/{request}', [MarketDistrictController::class, 'requestsShow'])->name('show');
            Route::post('/{marketAdditionRequest}/approve', [MarketDistrictController::class, 'requestsApprove'])->name('approve');
            Route::post('/{marketAdditionRequest}/reject', [MarketDistrictController::class, 'requestsReject'])->name('reject');
        });

        Route::get('/{market}', [MarketDistrictController::class, 'show'])->name('show');
        Route::get('/{market}/edit', [MarketDistrictController::class, 'edit'])->name('edit');
        Route::put('/{market}', [MarketDistrictController::class, 'update'])->name('update');
        Route::delete('/{market}', [MarketDistrictController::class, 'destroy'])->name('destroy');
        Route::post('/{market}/toggle-status', [MarketDistrictController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Independent Drivers & Fleets (DEL-01)
    Route::prefix('drivers')->name('drivers.')->group(function (): void {
        Route::get('/', [DriverController::class, 'index'])->name('index');
        Route::get('/create', [DriverController::class, 'create'])->name('create');
        Route::post('/', [DriverController::class, 'store'])->name('store');
        Route::get('/{driver}', [DriverController::class, 'show'])->name('show');
        Route::get('/{driver}/documents/{documentType}', [DriverController::class, 'previewDocument'])->name('documents.preview');
        Route::get('/{driver}/edit', [DriverController::class, 'edit'])->name('edit');
        Route::put('/{driver}', [DriverController::class, 'update'])->name('update');
        Route::post('/{driver}/verify', [DriverController::class, 'verify'])->name('verify');
        Route::post('/{driver}/reject', [DriverController::class, 'reject'])->name('reject');
        Route::post('/{driver}/suspend', [DriverController::class, 'suspend'])->name('suspend');
        Route::post('/{driver}/reactivate', [DriverController::class, 'reactivate'])->name('reactivate');
        Route::post('/{driver}/availability', [DriverController::class, 'updateAvailability'])->name('availability');
        Route::post('/{driver}/transactions/{transaction}/adjust', [DriverController::class, 'adjustTransaction'])->name('transactions.adjust');
        Route::post('/{driver}/reconcile', [DriverController::class, 'reconcile'])->name('reconcile');
        Route::post('/{driver}/pay-compensation', [DriverController::class, 'payCompensation'])->name('pay-compensation');
        Route::post('/{driver}/vehicles', [DriverVehicleController::class, 'store'])->name('vehicles.store');
    });

    // Vehicle Types & Categories (DEL-02)
    Route::prefix('vehicle-types')->name('vehicle-types.')->group(function (): void {
        Route::get('/', [VehicleTypeController::class, 'index'])->name('index');
        Route::get('/create', [VehicleTypeController::class, 'create'])->name('create');
        Route::post('/', [VehicleTypeController::class, 'store'])->name('store');
        Route::get('/{vehicleType}', [VehicleTypeController::class, 'show'])->name('show');
        Route::get('/{vehicleType}/edit', [VehicleTypeController::class, 'edit'])->name('edit');
        Route::put('/{vehicleType}', [VehicleTypeController::class, 'update'])->name('update');
        Route::post('/{vehicleType}/toggle-active', [VehicleTypeController::class, 'toggleActive'])->name('toggle-active');
    });

    // Driver Vehicle Review & Verification (DEL-03)
    Route::prefix('driver-vehicles')->name('driver-vehicles.')->group(function (): void {
        Route::get('/{vehicle}', [DriverVehicleController::class, 'show'])->name('show');
        Route::get('/{vehicle}/documents/{documentType}', [DriverVehicleController::class, 'previewDocument'])->name('documents.preview');
        Route::post('/{vehicle}/verify', [DriverVehicleController::class, 'verify'])->name('verify');
        Route::post('/{vehicle}/reject', [DriverVehicleController::class, 'reject'])->name('reject');
        Route::post('/{vehicle}/suspend', [DriverVehicleController::class, 'suspend'])->name('suspend');
    });

    // Delivery Operations, Pricing Engine & Proximity Matching (DEL-04, DEL-05)
    Route::prefix('delivery')->name('delivery.')->group(function (): void {
        Route::get('/', [DeliveryOverviewController::class, 'index'])->name('overview');
        Route::match(['get', 'post'], '/customer-simulator', [DeliveryPricingController::class, 'customerSimulator'])->name('customer-simulator');

        // Delivery Pricing Engine Configuration
        Route::prefix('pricing')->name('pricing.')->group(function (): void {
            Route::get('/', [DeliveryPricingController::class, 'index'])->name('index');
            Route::get('/create', [DeliveryPricingController::class, 'create'])->name('create');
            Route::post('/', [DeliveryPricingController::class, 'store'])->name('store');
            Route::get('/preview', [DeliveryPricingController::class, 'preview'])->name('preview');
            Route::get('/{pricing}/edit', [DeliveryPricingController::class, 'edit'])->name('edit');
            Route::put('/{pricing}', [DeliveryPricingController::class, 'update'])->name('update');
            Route::post('/{pricing}/set-active', [DeliveryPricingController::class, 'setActive'])->name('set-active');
        });

        // Driver Proximity Matching Engine Configuration
        Route::prefix('matching')->name('matching.')->group(function (): void {
            Route::get('/', [DeliveryMatchingController::class, 'index'])->name('index');
            Route::get('/create', [DeliveryMatchingController::class, 'create'])->name('create');
            Route::post('/', [DeliveryMatchingController::class, 'store'])->name('store');
            Route::get('/preview', [DeliveryMatchingController::class, 'preview'])->name('preview');
            Route::get('/{matching}/edit', [DeliveryMatchingController::class, 'edit'])->name('edit');
            Route::put('/{matching}', [DeliveryMatchingController::class, 'update'])->name('update');
            Route::post('/{matching}/set-active', [DeliveryMatchingController::class, 'setActive'])->name('set-active');
        });
    });

    // Catalog Product Proposals & Canonical Merge (ADM-08)
    Route::prefix('catalog-proposals')->name('catalog_proposals.')->group(function (): void {
        Route::get('/', [CatalogProposalController::class, 'index'])->name('index');
        Route::get('/barcode-conflicts', [CatalogProposalController::class, 'barcodeConflicts'])->name('barcode-conflicts');
        Route::post('/barcode-conflicts/{conflict}/resolve', [CatalogProposalController::class, 'resolveBarcodeConflict'])->name('barcode-conflicts.resolve');
        Route::get('/bulk-imports', [CatalogProposalController::class, 'bulkImports'])->name('bulk-imports');
        Route::get('/merge', [CatalogProposalController::class, 'mergeForm'])->name('merge');
        Route::post('/merge', [CatalogProposalController::class, 'mergeExecute'])->name('merge.execute');
        Route::get('/{proposal}', [CatalogProposalController::class, 'show'])->name('show');
        Route::post('/{proposal}/approve-new', [CatalogProposalController::class, 'approveNew'])->name('approve-new');
        Route::post('/{proposal}/match-existing', [CatalogProposalController::class, 'matchExisting'])->name('match-existing');
        Route::post('/{proposal}/reject', [CatalogProposalController::class, 'reject'])->name('reject');
    });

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
        Route::get('/attributes/audit', [TaxonomyController::class, 'specificationAudit'])->name('attributes.audit');
        Route::post('/attributes/clone-template', [TaxonomyController::class, 'attributesCloneTemplate'])->name('attributes.clone_template');
        Route::get('/attributes/create', [TaxonomyController::class, 'attributesCreate'])->name('attributes.create');
        Route::post('/attributes', [TaxonomyController::class, 'attributesStore'])->name('attributes.store');
        Route::get('/attributes/{attribute}/edit', [TaxonomyController::class, 'attributesEdit'])->name('attributes.edit');
        Route::put('/attributes/{attribute}', [TaxonomyController::class, 'attributesUpdate'])->name('attributes.update');
        Route::delete('/attributes/{attribute}', [TaxonomyController::class, 'attributesDestroy'])->name('attributes.destroy');
    });

    // Orders Oversight (ADM-11)
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/suborders/{suborder}/cancel', [AdminOrderController::class, 'cancelSuborder'])->name('orders.suborders.cancel');

    // Refunds & Disputes (ADM-13)
    Route::get('/refunds', [AdminRefundController::class, 'index'])->name('refunds.index');
    Route::post('/refunds/{refundRequest}/decision', [AdminRefundController::class, 'decide'])->name('refunds.decide');

    // Merchant Settlements & Payouts (ADM-15)
    Route::prefix('settlements')->name('settlements.')->group(function (): void {
        Route::get('/', [AdminSettlementController::class, 'index'])->name('index');
        Route::get('/export', [AdminSettlementController::class, 'exportCsv'])->name('export');
        Route::post('/generate-weekly', [AdminSettlementController::class, 'generateWeekly'])->name('generate-weekly');
        Route::post('/holidays', [AdminSettlementController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [AdminSettlementController::class, 'destroyHoliday'])->name('holidays.destroy');
        Route::post('/suspension', [AdminSettlementController::class, 'updateSuspension'])->name('suspension.update');
        Route::match(['get', 'post'], '/preview', [AdminSettlementController::class, 'preview'])->name('preview');
        Route::post('/', [AdminSettlementController::class, 'store'])->name('store');
        Route::get('/{settlement}', [AdminSettlementController::class, 'show'])->name('show');
        Route::post('/{settlement}/approve', [AdminSettlementController::class, 'approve'])->name('approve');
        Route::post('/{settlement}/reject', [AdminSettlementController::class, 'reject'])->name('reject');
        Route::post('/{settlement}/hold', [AdminSettlementController::class, 'hold'])->name('hold');
        Route::post('/{settlement}/release-hold', [AdminSettlementController::class, 'releaseHold'])->name('release-hold');
        Route::post('/{settlement}/fail', [AdminSettlementController::class, 'markFailed'])->name('fail');
        Route::post('/{settlement}/record-payment', [AdminSettlementController::class, 'recordPayment'])->name('record-payment');
        Route::post('/{settlement}/reconcile', [AdminSettlementController::class, 'reconcile'])->name('reconcile');
        Route::post('/{settlement}/cash-handout', [AdminSettlementController::class, 'cashHandout'])->name('cash-handout');
    });

    // Financial Overview & Statements
    Route::prefix('finance')->name('finance.')->group(function (): void {
        Route::get('/', [AdminFinanceController::class, 'overview'])->name('overview');
        Route::get('/merchant-statement', [AdminFinanceController::class, 'merchantStatement'])->name('merchant-statement');
        Route::get('/delivery-statement', [AdminFinanceController::class, 'deliveryStatement'])->name('delivery-statement');
        Route::get('/ledger', [AdminFinanceController::class, 'ledger'])->name('ledger');
        Route::post('/discrepancies/{discrepancy}/resolve', [AdminFinanceController::class, 'resolveDiscrepancy'])->name('discrepancies.resolve');
        Route::get('/export', [AdminFinanceController::class, 'exportCsv'])->name('export');
    });

    // Analytics & Operational Reports
    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [AdminReportController::class, 'index'])->name('index');
        Route::get('/export', [AdminReportController::class, 'exportCsv'])->name('export');
    });

    // Platform Settings & Subsidy Rules (ADM-20)
    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', [AdminSettingsController::class, 'index'])->name('index');
        Route::post('/marketplace', [AdminSettingsController::class, 'updateMarketplace'])->name('marketplace.update');
        Route::post('/delivery', [AdminSettingsController::class, 'updateDelivery'])->name('delivery.update');
        Route::post('/driver-vehicle', [AdminSettingsController::class, 'updateDriverVehicle'])->name('driver-vehicle.update');
        Route::post('/subsidies', [AdminSettingsController::class, 'storeSubsidyRule'])->name('subsidies.store');
        Route::put('/subsidies/{rule}', [AdminSettingsController::class, 'updateSubsidyRule'])->name('subsidies.update');
        Route::post('/subsidies/{rule}/toggle', [AdminSettingsController::class, 'toggleSubsidyRule'])->name('subsidies.toggle');
        Route::delete('/subsidies/{rule}', [AdminSettingsController::class, 'destroySubsidyRule'])->name('subsidies.destroy');
    });

    // Administrative Audit Logs (Immutable)
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit_logs.index');

    // Administrator Management (Super Admin only)
    Route::middleware('role:super_admin')->prefix('users')->name('users.')->group(function (): void {
        Route::get('/', [AdminUserController::class, 'index'])->name('index');
        Route::post('/{adminUser}/roles', [AdminUserController::class, 'updateRoles'])->name('roles.update');
    });
});
