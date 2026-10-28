<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Display the customer account hub.
     */
    public function index(Request $request): View
    {
        return view('customer.dashboard', [
            'user' => $request->user(),
        ]);
    }
}
