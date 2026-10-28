<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the merchant / store-owner portal dashboard.
     */
    public function index(Request $request): View
    {
        return view('merchant.dashboard', [
            'user' => $request->user(),
        ]);
    }
}
