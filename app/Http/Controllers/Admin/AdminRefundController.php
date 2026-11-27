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

        $statusCounts = RefundRequest::query()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $counts = [
            'all' => (int) $statusCounts->sum(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'under_review' => (int) ($statusCounts['under_review'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        return view('admin.refunds.index', compact('refunds', 'status', 'counts'));
    }
}
