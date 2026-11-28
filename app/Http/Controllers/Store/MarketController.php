<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Services\ShoppingModeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketController extends Controller
{
    public function __construct(
        private readonly ShoppingModeService $modeService,
    ) {}

    /**
     * Commercial Districts & Markets Discovery Hub.
     */
    public function index(Request $request): View
    {
        $query = Market::query()
            ->where('status', 'active')
            ->withCount(['stores' => function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            }])
            ->with(['city.governorate', 'categories']);

        // Keyword filter
        if ($request->filled('q')) {
            $q = mb_strtolower(trim((string) $request->input('q')));
            $query->where(function ($sub) use ($q): void {
                $sub->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('description_ar', 'like', "%{$q}%")
                    ->orWhere('description_en', 'like', "%{$q}%");
            });
        }

        // Governorate filter
        if ($request->filled('governorate_id')) {
            $govId = (int) $request->input('governorate_id');
            $query->whereHas('city', fn ($c) => $c->where('governorate_id', $govId));
        }

        $markets = $query->orderByDesc('stores_count')->get();

        $governorates = Governorate::query()->with('cities')->orderBy('id')->get();
        $derivedDistrict = $this->modeService->deriveDistrictFromCustomerLocation($request);

        $activeFilters = [
            'q' => $request->input('q'),
            'governorate_id' => $request->input('governorate_id'),
        ];

        return view('store.markets.index', compact('markets', 'governorates', 'derivedDistrict', 'activeFilters'));
    }

    /**
     * District Storefront Hub (Browsing products & shops within selected district).
     */
    public function show(Request $request, string $slug): View
    {
        $market = Market::query()
            ->where('status', 'active')
            ->where(function ($q) use ($slug): void {
                $q->where('slug', $slug)
                    ->orWhere('public_id', $slug);
            })
            ->with(['city.governorate', 'categories'])
            ->withCount(['stores' => function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            }])
            ->firstOrFail();

        // Persist district context in session for district shopping mode
        $this->modeService->setMode($request, ShoppingModeService::MODE_DISTRICT, $market->slug);

        // 1. Verified Stores on this Commercial Street
        $stores = $market->stores()
            ->where('status', StoreStatus::Active)
            ->where('verification_status', StoreVerificationStatus::Verified)
            ->with(['location', 'categories', 'hours'])
            ->withCount(['listings' => fn ($l) => $l->where('status', 'active')])
            ->get();

        // 2. District Products Query (active listings from merchants in this district)
        $listingsQuery = Listing::query()
            ->whereHas('store', function ($q) use ($market): void {
                $q->where('market_id', $market->id)
                    ->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            })
            ->where('status', ListingStatus::Active)
            ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store.location', 'media', 'warranty']);

        // Search query within district
        if ($request->filled('q')) {
            $q = mb_strtolower(trim((string) $request->input('q')));
            $listingsQuery->whereHas('variant.product', function ($p) use ($q): void {
                $p->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%");
            });
        }

        // Category filter within district
        if ($request->filled('category')) {
            $catSlug = (string) $request->input('category');
            $listingsQuery->whereHas('variant.product.primaryCategory', function ($c) use ($catSlug): void {
                $c->where('slug', $catSlug);
            });
        }

        // Price range
        if ($request->filled('min_price')) {
            $listingsQuery->where('price', '>=', (float) $request->input('min_price'));
        }
        if ($request->filled('max_price')) {
            $listingsQuery->where('price', '<=', (float) $request->input('max_price'));
        }

        // In-stock only
        if ($request->boolean('in_stock')) {
            $listingsQuery->where('stock_quantity', '>', 0);
        }

        // Sorting
        $sort = (string) $request->input('sort', 'featured');
        switch ($sort) {
            case 'price_asc':
                $listingsQuery->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $listingsQuery->orderBy('price', 'desc');
                break;
            case 'newest':
                $listingsQuery->latest('id');
                break;
            case 'featured':
            default:
                $listingsQuery->orderBy('stock_quantity', 'desc')->latest('id');
                break;
        }

        $listings = $listingsQuery->paginate(12)->withQueryString();

        // District-specialized categories
        $districtCategories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->whereHas('products.variants.listings.store', function ($s) use ($market): void {
                $s->where('market_id', $market->id);
            })
            ->get();

        $activeFilters = [
            'q' => $request->input('q'),
            'category' => $request->input('category'),
            'min_price' => $request->input('min_price'),
            'max_price' => $request->input('max_price'),
            'in_stock' => $request->boolean('in_stock'),
            'sort' => $sort,
            'tab' => $request->input('tab', 'products'),
        ];

        return view('store.markets.show', compact(
            'market',
            'stores',
            'listings',
            'districtCategories',
            'activeFilters',
            'sort'
        ));
    }
}
