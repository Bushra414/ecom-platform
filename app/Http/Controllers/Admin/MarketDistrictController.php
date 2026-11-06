<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Stores\Models\Market;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketDistrictController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Market::query()->withCount('stores');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $markets = $query->latest()->paginate(15);

        return view('admin.markets.index', compact('markets', 'status', 'search'));
    }
}
