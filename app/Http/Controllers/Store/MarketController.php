<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Stores\Models\Market;
use Illuminate\View\View;

class MarketController extends Controller
{
    public function index(): View
    {
        $markets = Market::query()
            ->where('status', 'active')
            ->withCount('stores')
            ->with('city')
            ->get();

        return view('store.markets.index', compact('markets'));
    }

    public function show(string $slug): View
    {
        $market = Market::query()
            ->where('slug', $slug)
            ->with(['stores.location', 'stores.categories'])
            ->firstOrFail();

        return view('store.markets.show', compact('market'));
    }
}
