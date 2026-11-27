<?php

namespace App\Modules\Stores\Services;

use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ShoppingModeService
{
    public const MODE_GENERAL = 'general';

    public const MODE_DISTRICT = 'district';

    public const MODE_SHOP = 'shop';

    public const SESSION_MODE = 'shopping_mode';

    public const SESSION_DISTRICT_SLUG = 'active_shopping_district_slug';

    public const SESSION_SHOP_SLUG = 'active_shopping_store_slug';

    /**
     * Determine the current shopping mode based on route, query, or session.
     */
    public function determineMode(Request $request): string
    {
        $routeName = (string) $request->route()?->getName();
        $path = trim($request->path(), '/');

        // Normalize Arabic localized route prefix (e.g., 'ar.districts.index' -> 'districts.index')
        $cleanRoute = preg_replace('/^ar\./', '', $routeName);

        // Explicit query override
        if ($request->query('mode') === self::MODE_GENERAL) {
            return self::MODE_GENERAL;
        }

        if ($request->query('mode') === self::MODE_DISTRICT) {
            return self::MODE_DISTRICT;
        }

        if ($request->query('mode') === self::MODE_SHOP) {
            return self::MODE_SHOP;
        }

        // Route-driven modes
        if (str_starts_with($cleanRoute, 'markets.') || str_starts_with($cleanRoute, 'districts.')) {
            return self::MODE_DISTRICT;
        }

        if (str_starts_with($cleanRoute, 'stores.') || str_starts_with($cleanRoute, 'shops.')) {
            return self::MODE_SHOP;
        }

        // Path-driven fallbacks
        if (str_contains($path, 'markets') || str_contains($path, 'districts')) {
            return self::MODE_DISTRICT;
        }

        if (str_contains($path, 'stores') || str_contains($path, 'shops')) {
            return self::MODE_SHOP;
        }

        // Product page context override
        if ($cleanRoute === 'products.show') {
            if ($request->filled('district')) {
                return self::MODE_DISTRICT;
            }
            if ($request->filled('store') || $request->filled('shop')) {
                return self::MODE_SHOP;
            }
        }

        // Default to General Shopping
        return self::MODE_GENERAL;
    }

    /**
     * Resolve the active or derived commercial district for the current request.
     */
    public function getActiveDistrict(Request $request): ?Market
    {
        if (! Schema::hasTable('markets')) {
            return null;
        }

        // 1. Route parameter if present
        $routeSlug = (string) ($request->route('slug') ?? $request->route('district') ?? $request->route('market'));
        if ($routeSlug !== '') {
            $market = Market::query()
                ->where('slug', $routeSlug)
                ->orWhere('public_id', $routeSlug)
                ->first();

            if ($market !== null) {
                return $market;
            }
        }

        // 2. Query parameter
        $queryDistrict = (string) $request->query('district');
        if ($queryDistrict !== '') {
            $market = Market::query()
                ->where('slug', $queryDistrict)
                ->orWhere('public_id', $queryDistrict)
                ->first();

            if ($market !== null) {
                return $market;
            }
        }

        // 3. Stored session district
        $sessionSlug = (string) $request->session()->get(self::SESSION_DISTRICT_SLUG);
        if ($sessionSlug !== '') {
            $market = Market::query()
                ->where('slug', $sessionSlug)
                ->orWhere('public_id', $sessionSlug)
                ->first();

            if ($market !== null) {
                return $market;
            }
        }

        // 4. Derive from customer's delivery location or default customer address
        return $this->deriveDistrictFromCustomerLocation($request);
    }

    /**
     * Derive a commercial district from the customer's delivery location or address.
     */
    public function deriveDistrictFromCustomerLocation(Request $request): ?Market
    {
        if (! Schema::hasTable('markets')) {
            return null;
        }

        $deliveryLocation = $request->session()->get('delivery_location');

        // Check authenticated user's default saved address if session location is missing
        if (! is_array($deliveryLocation) && Auth::guard('web')->check() && Schema::hasTable('customer_addresses')) {
            $user = Auth::guard('web')->user();
            $defaultAddress = CustomerAddress::query()
                ->where('user_id', $user?->id)
                ->orderByDesc('is_default')
                ->latest('id')
                ->first();

            if ($defaultAddress !== null) {
                $deliveryLocation = [
                    'city_id' => $defaultAddress->city_id,
                    'governorate_id' => $defaultAddress->governorate_id,
                ];
            }
        }

        if (! is_array($deliveryLocation)) {
            // Default pilot market
            return Market::query()->where('status', 'active')->orderBy('id')->first();
        }

        $cityId = $deliveryLocation['city_id'] ?? null;
        $governorateId = $deliveryLocation['governorate_id'] ?? null;

        // Try direct city match first
        if (! empty($cityId)) {
            $market = Market::query()
                ->where('city_id', (int) $cityId)
                ->where('status', 'active')
                ->withCount('stores')
                ->first();

            if ($market !== null) {
                return $market;
            }
        }

        // Fallback to governorate match via city
        if (! empty($governorateId)) {
            $market = Market::query()
                ->whereHas('city', fn ($q) => $q->where('governorate_id', (int) $governorateId))
                ->where('status', 'active')
                ->withCount('stores')
                ->first();

            if ($market !== null) {
                return $market;
            }
        }

        // Default to first active market
        return Market::query()->where('status', 'active')->orderBy('id')->first();
    }

    /**
     * Resolve the active shop for the current request.
     */
    public function getActiveShop(Request $request): ?Store
    {
        if (! Schema::hasTable('stores')) {
            return null;
        }

        // 1. Route parameter if on store view
        $routeSlug = (string) ($request->route('slug') ?? $request->route('store') ?? $request->route('shop'));
        if ($routeSlug !== '') {
            $store = Store::query()
                ->where('slug', $routeSlug)
                ->orWhere('public_id', $routeSlug)
                ->first();

            if ($store !== null) {
                return $store;
            }
        }

        // 2. Query parameter
        $queryStore = (string) ($request->query('store') ?? $request->query('shop'));
        if ($queryStore !== '') {
            $store = Store::query()
                ->where('slug', $queryStore)
                ->orWhere('public_id', $queryStore)
                ->first();

            if ($store !== null) {
                return $store;
            }
        }

        // 3. Session store
        $sessionSlug = (string) $request->session()->get(self::SESSION_SHOP_SLUG);
        if ($sessionSlug !== '') {
            return Store::query()
                ->where('slug', $sessionSlug)
                ->orWhere('public_id', $sessionSlug)
                ->first();
        }

        return null;
    }

    /**
     * Set the active shopping mode and optional context slugs.
     */
    public function setMode(Request $request, string $mode, ?string $districtSlug = null, ?string $shopSlug = null): void
    {
        $session = $request->session();
        $session->put(self::SESSION_MODE, $mode);

        if ($districtSlug !== null && $districtSlug !== '') {
            $session->put(self::SESSION_DISTRICT_SLUG, $districtSlug);
        }

        if ($shopSlug !== null && $shopSlug !== '') {
            $session->put(self::SESSION_SHOP_SLUG, $shopSlug);
        }
    }

    /**
     * Reset to General Shopping mode and clear active contextual locks.
     */
    public function resetToGeneral(Request $request): void
    {
        $session = $request->session();
        $session->put(self::SESSION_MODE, self::MODE_GENERAL);
        $session->forget([self::SESSION_DISTRICT_SLUG, self::SESSION_SHOP_SLUG]);
    }

    /**
     * Get all active commercial districts with store counts and city info.
     *
     * @return Collection<int, Market>
     */
    public function getAvailableDistricts(): Collection
    {
        if (! Schema::hasTable('markets')) {
            return new Collection;
        }

        return Market::query()
            ->where('status', 'active')
            ->withCount(['stores' => function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            }])
            ->with(['city.governorate', 'categories'])
            ->orderByDesc('stores_count')
            ->get();
    }

    /**
     * Get featured verified storefronts.
     *
     * @return Collection<int, Store>
     */
    public function getAvailableShops(int $limit = 8, ?int $marketId = null): Collection
    {
        if (! Schema::hasTable('stores')) {
            return new Collection;
        }

        $query = Store::query()
            ->where('status', StoreStatus::Active)
            ->where('verification_status', StoreVerificationStatus::Verified)
            ->where('visibility', StoreVisibility::Public)
            ->with(['market', 'location', 'categories']);

        if ($marketId !== null) {
            $query->where('market_id', $marketId);
        }

        return $query->withCount(['listings' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('listings_count')
            ->limit($limit)
            ->get();
    }
}
