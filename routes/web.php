<?php

use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\DeliveryLocationController;
use App\Http\Controllers\Store\MarketController;
use App\Http\Controllers\Store\ShopDirectoryController;
use App\Http\Controllers\Store\ShoppingModeController;
use App\Http\Controllers\Store\StorefrontController;
use App\Modules\Identity\Http\Controllers\Web\AuthController;
use App\Modules\Identity\Http\Controllers\Web\GoogleAuthController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

$registerRoutes = function (string $namePrefix = ''): void {
    // 1. Primary Storefront on root /
    Route::get('/', [StorefrontController::class, 'index'])->name($namePrefix.'store.index');
    Route::get('/store', [StorefrontController::class, 'index']);

    // 1.1 Shopping Mode Switching Gateway
    Route::post('/shopping-mode/switch', [ShoppingModeController::class, 'switch'])->name($namePrefix.'shopping_mode.switch');
    Route::get('/shopping-mode/reset', [ShoppingModeController::class, 'reset'])->name($namePrefix.'shopping_mode.reset');

    // 2. Public Catalog, Search & Brand Routes
    Route::get('/search', [StorefrontController::class, 'search'])->name($namePrefix.'search.index');
    Route::get('/search/suggestions', [StorefrontController::class, 'searchSuggestions'])
        ->middleware('throttle:90,1')
        ->name($namePrefix.'search.suggestions');
    Route::get('/brands/{slug}', [StorefrontController::class, 'brand'])->name($namePrefix.'brands.show');

    Route::prefix('categories')->group(function () use ($namePrefix): void {
        Route::get('/', [StorefrontController::class, 'categoriesIndex'])->name($namePrefix.'categories.index');
        Route::get('/{category}', [StorefrontController::class, 'category'])->name($namePrefix.'categories.show');
        Route::get('/{category}/{subcategory}', [StorefrontController::class, 'subcategory'])->name($namePrefix.'categories.subcategory');
    });

    // 2.1 Commercial Districts & Markets (C-02, C-03)
    Route::prefix('markets')->group(function () use ($namePrefix): void {
        Route::get('/', [MarketController::class, 'index'])->name($namePrefix.'markets.index');
        Route::get('/{slug}', [MarketController::class, 'show'])->name($namePrefix.'markets.show');
    });
    Route::prefix('districts')->group(function () use ($namePrefix): void {
        Route::get('/', [MarketController::class, 'index'])->name($namePrefix.'districts.index');
        Route::get('/{slug}', [MarketController::class, 'show'])->name($namePrefix.'districts.show');
    });

    // 2.2 Canonical Product & Store Offers Comparison (C-07)
    Route::get('/products/{slug}', [StorefrontController::class, 'productShow'])->name($namePrefix.'products.show');

    // 2.3 Physical Store Profile & Dedicated Shop Directory (C-08)
    Route::prefix('stores')->group(function () use ($namePrefix): void {
        Route::get('/', [ShopDirectoryController::class, 'index'])->name($namePrefix.'stores.index');
        Route::get('/{slug}', [StorefrontController::class, 'storeShow'])->name($namePrefix.'stores.show');
    });
    Route::prefix('shops')->group(function () use ($namePrefix): void {
        Route::get('/', [ShopDirectoryController::class, 'index'])->name($namePrefix.'shops.index');
        Route::get('/{slug}', [StorefrontController::class, 'storeShow'])->name($namePrefix.'shops.show');
    });

    // 2.4 Cart & Checkout Pipeline (C-12 to C-16)
    Route::post('/delivery-location', [DeliveryLocationController::class, 'update'])->name($namePrefix.'store.delivery_location.update');

    Route::get('/cart', [CartController::class, 'index'])->name($namePrefix.'cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name($namePrefix.'cart.items.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name($namePrefix.'cart.items.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name($namePrefix.'cart.items.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name($namePrefix.'cart.clear');

    Route::middleware('auth:web')->group(function () use ($namePrefix): void {
        Route::get('/checkout', [CheckoutController::class, 'checkout'])->name($namePrefix.'checkout.index');
        Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name($namePrefix.'checkout.quote');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name($namePrefix.'checkout.store');
        Route::get('/checkout/confirmation/{order}', [CheckoutController::class, 'confirmation'])->name($namePrefix.'checkout.confirmation');
    });

    // 3. Guest Authentication Routes (Customers & Merchants share /login)
    Route::middleware('guest')->group(function () use ($namePrefix): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name($namePrefix.'login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('/register', [AuthController::class, 'showRegister'])->name($namePrefix.'register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::get('/merchant/register', [AuthController::class, 'showMerchantRegister'])->name($namePrefix.'merchant.register');
        Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
            ->middleware('throttle:20,1')
            ->name($namePrefix.'auth.google.redirect');
        Route::get('/auth/google/account-type', [GoogleAuthController::class, 'showAccountType'])
            ->name($namePrefix.'auth.google.account_type');
        Route::post('/auth/google/account-type', [GoogleAuthController::class, 'completeRegistration'])
            ->middleware('throttle:20,1')
            ->name($namePrefix.'auth.google.complete');
        Route::get('/auth/google/cancel', [GoogleAuthController::class, 'cancelRegistration'])
            ->name($namePrefix.'auth.google.cancel');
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

// Single non-localized Google OAuth callback URL so Google Cloud Console requires one fixed redirect URI
Route::middleware(['guest', 'throttle:20,1'])->group(function (): void {
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');
});

// Web session broadcasting authentication for Laravel Reverb
Broadcast::routes(['middleware' => ['web', 'auth']]);
