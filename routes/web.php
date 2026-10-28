<?php

use App\Http\Controllers\Store\StorefrontController;
use App\Modules\Identity\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

$registerRoutes = function (string $namePrefix = ''): void {
    // 1. Primary Storefront on root /
    Route::get('/', [StorefrontController::class, 'index'])->name($namePrefix.'store.index');
    Route::get('/store', [StorefrontController::class, 'index']);

    // 2. Public Catalog Routes
    Route::prefix('categories')->group(function () use ($namePrefix): void {
        Route::get('/', [StorefrontController::class, 'categories'])->name($namePrefix.'categories.index');
        Route::get('/{category}', [StorefrontController::class, 'category'])->name($namePrefix.'categories.show');
        Route::get('/{category}/{subcategory}', [StorefrontController::class, 'subcategory'])->name($namePrefix.'categories.subcategory');
    });

    // 3. Guest Authentication Routes (Customers & Merchants share /login)
    Route::middleware('guest')->group(function () use ($namePrefix): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name($namePrefix.'login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('/register', [AuthController::class, 'showRegister'])->name($namePrefix.'register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::get('/merchant/register', [AuthController::class, 'showMerchantRegister'])->name($namePrefix.'merchant.register');
    });

    // 4. Global Auth Actions (Logout & Unified Dashboard Gateway)
    Route::middleware('auth:web')->group(function () use ($namePrefix): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name($namePrefix.'logout');
        Route::get('/dashboard', [AuthController::class, 'dashboard'])->name($namePrefix.'dashboard');
    });

    // 5. Dedicated User Type Portals:
    // A. Super-Admin & Platform Operations Portal (Not publicly accessible; returns 404 for unauthorized visitors)
    Route::prefix('admin')
        ->name($namePrefix.'admin.')
        ->group(base_path('routes/admin.php'));

    // B. Store Owners & Merchants Portal
    Route::middleware(['auth:web', 'role:merchant|super_admin'])
        ->prefix('merchant')
        ->name($namePrefix.'merchant.')
        ->group(base_path('routes/merchant.php'));

    // C. Customer Account Portal
    Route::middleware(['auth:web', 'role:customer|super_admin'])
        ->prefix('customer')
        ->name($namePrefix.'customer.')
        ->group(base_path('routes/customer.php'));
};

// 1. Primary route group using LaravelLocalization dynamic prefix
Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    'middleware' => ['localize', 'localizationRedirect', 'localeViewPath'],
], function () use ($registerRoutes): void {
    $registerRoutes(LaravelLocalization::setLocale() === 'ar' ? 'ar.' : '');
});

// 2. Secondary route group for alternative locale so both name sets always exist
if (LaravelLocalization::setLocale() === 'ar') {
    Route::group([
        'middleware' => ['localize', 'localizationRedirect', 'localeViewPath'],
    ], function () use ($registerRoutes): void {
        $registerRoutes('');
    });
} else {
    Route::group([
        'prefix' => 'ar',
        'middleware' => ['localize', 'localizationRedirect', 'localeViewPath'],
    ], function () use ($registerRoutes): void {
        $registerRoutes('ar.');
    });
}
