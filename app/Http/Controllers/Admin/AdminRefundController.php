<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Services\OrderFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminRefundController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $query = RefundRequest::query()->with([
            'order',
            'suborder.items',
            'suborder.negotiations' => fn ($q) => $q->withTrashed(),
            'customer',
            'merchant',
            'reviewer',
        ]);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $refunds = $query->latest()->paginate(15)->withQueryString();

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

    public function decide(
        Request $request,
        RefundRequest $refundRequest,
        OrderFulfillmentService $fulfillmentService
    ): RedirectResponse {
        $request->validate([
            'decision' => ['required', 'string', 'in:under_review,approved,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:1500'],
            'restock_items' => ['nullable', 'boolean'],
        ]);

        $decision = $request->string('decision')->toString();

        $fulfillmentService->adminDecideRefund(
            $refundRequest,
            $request->user(),
            $decision,
            $request->input('admin_notes'),
            $request->boolean('restock_items'),
            $request->ip()
        );

        $msg = match ($decision) {
            'approved' => app()->getLocale() === 'ar' ? 'تمت الموافقة على الاسترداد وتحديث الدفتر المالي للشحنة.' : 'Refund approved and ledger updated.',
            'rejected' => app()->getLocale() === 'ar' ? 'تم رفض طلب الاسترداد وإغلاق النزاع.' : 'Refund claim rejected.',
            default => app()->getLocale() === 'ar' ? 'تم نقل طلب الاسترداد إلى قيد التحقيق.' : 'Refund claim marked under review.',
        };

        return redirect()->back()->with('success', $msg);
    }
}
