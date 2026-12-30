<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopDirectoryController extends Controller
{
    /**
     * Dedicated Shop Discovery & Directory Interface.
     */
    public function index(Request $request): View
    {
        $query = Store::query()
            ->where('status', StoreStatus::Active)
            ->where('verification_status', StoreVerificationStatus::Verified)
            ->where('visibility', StoreVisibility::Public)
            ->withCount(['listings' => fn ($l) => $l->where('status', 'active')])
            ->with(['market.city', 'location', 'categories', 'media']);

        // 1. Keyword search (name, description, district)
        if ($request->filled('q')) {
            $q = mb_strtolower(trim((string) $request->input('q')));
            $query->where(function ($sub) use ($q): void {
                $sub->where('name_ar', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('district', 'like', "%{$q}%");
            });
        }

        // 2. Filter by Commercial District / Market
        if ($request->filled('district')) {
            $districtSlug = (string) $request->input('district');
            $query->whereHas('market', function ($m) use ($districtSlug): void {
                $m->where('slug', $districtSlug)->orWhere('public_id', $districtSlug);
            });
        } elseif ($request->filled('market_id')) {
            $query->where('market_id', (int) $request->input('market_id'));
        }

        // 3. Filter by Governorate / City
        if ($request->filled('governorate_id')) {
            $govId = (int) $request->input('governorate_id');
            $query->where('governorate_id', $govId);
        }

        if ($request->filled('city_id')) {
            $cityId = (int) $request->input('city_id');
            $query->where('city_id', $cityId);
        }

        // 4. Filter by Category
        if ($request->filled('category')) {
            $catSlug = (string) $request->input('category');
            $query->whereHas('categories', function ($c) use ($catSlug): void {
                $c->where('slug', $catSlug);
            });
        }

        // 5. Sorting
        $sort = (string) $request->input('sort', 'featured');
        switch ($sort) {
            case 'name_asc':
                $query->orderBy(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en');
                break;
            case 'newest':
                $query->latest();
                break;
            case 'featured':
            default:
                $query->orderByDesc('listings_count')
                    ->latest();
                break;
        }

        $stores = $query->paginate(12)->withQueryString();

        // Reference data for filters
        $markets = Market::query()
            ->where('status', 'active')
            ->withCount('stores')
            ->orderByDesc('stores_count')
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();

        $governorates = Governorate::query()
            ->with('cities')
            ->orderBy('id')
            ->get();

        $activeFilters = [
            'q' => $request->input('q'),
            'district' => $request->input('district'),
            'governorate_id' => $request->input('governorate_id'),
            'city_id' => $request->input('city_id'),
            'category' => $request->input('category'),
            'sort' => $sort,
        ];

        return view('store.stores.index', compact('stores', 'markets', 'categories', 'governorates', 'activeFilters'));
    }
}
