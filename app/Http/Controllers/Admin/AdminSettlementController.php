<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettlementController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $query = Settlement::query()->with(['merchant', 'processor']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $settlements = $query->latest()->paginate(15);

        $counts = [
            'all' => Settlement::count(),
            'pending' => Settlement::where('status', 'pending')->count(),
            'processing' => Settlement::where('status', 'processing')->count(),
            'paid' => Settlement::where('status', 'paid')->count(),
            'on_hold' => Settlement::where('status', 'on_hold')->count(),
        ];

        return view('admin.settlements.index', compact('settlements', 'status', 'counts'));
    }
}
