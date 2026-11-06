<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\RefundRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminRefundController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $query = RefundRequest::query()->with(['order', 'suborder', 'customer', 'merchant', 'reviewer']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $refunds = $query->latest()->paginate(15);

        $counts = [
            'all' => RefundRequest::count(),
            'pending' => RefundRequest::where('status', 'pending')->count(),
            'under_review' => RefundRequest::where('status', 'under_review')->count(),
            'approved' => RefundRequest::where('status', 'approved')->count(),
            'rejected' => RefundRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.refunds.index', compact('refunds', 'status', 'counts'));
    }
}
