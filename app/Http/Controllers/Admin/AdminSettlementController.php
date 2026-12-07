<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Services\SettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSettlementController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $query = Settlement::query()->with(['merchant', 'processor', 'approver', 'reconciler']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $settlements = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all' => Settlement::count(),
            'draft' => Settlement::where('status', 'draft')->count(),
            'pending_approval' => Settlement::whereIn('status', ['pending', 'pending_approval'])->count(),
            'approved' => Settlement::where('status', 'approved')->count(),
            'paid_manually' => Settlement::whereIn('status', ['paid_manually', 'paid'])->count(),
            'reconciled' => Settlement::where('status', 'reconciled')->count(),
            'rejected' => Settlement::where('status', 'rejected')->count(),
        ];

        $merchants = Merchant::query()->orderBy('display_name')->get(['id', 'public_id', 'display_name']);

        return view('admin.settlements.index', compact('settlements', 'status', 'counts', 'merchants'));
    }

    public function preview(Request $request, SettlementService $service): View
    {
        $validated = $request->validate([
            'merchant_id' => ['required', 'integer', 'exists:merchants,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'manual_adjustments' => ['nullable', 'numeric'],
        ]);

        $merchant = Merchant::findOrFail($validated['merchant_id']);
        $preview = $service->preview(
            $merchant,
            Carbon::parse($validated['period_start']),
            Carbon::parse($validated['period_end']),
            (float) ($validated['manual_adjustments'] ?? 0),
        );

        return view('admin.settlements.preview', compact('preview'));
    }

    public function store(Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'merchant_id' => ['required', 'integer', 'exists:merchants,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'manual_adjustments' => ['nullable', 'numeric'],
            'adjustment_notes' => ['nullable', 'string', 'max:1000'],
            'initial_status' => ['nullable', 'in:draft,pending_approval'],
        ]);

        $merchant = Merchant::findOrFail($validated['merchant_id']);
        $settlement = $service->createBatch(
            $merchant,
            Carbon::parse($validated['period_start']),
            Carbon::parse($validated['period_end']),
            $request->user(),
            (float) ($validated['manual_adjustments'] ?? 0),
            $validated['adjustment_notes'] ?? null,
            $validated['initial_status'] ?? 'pending_approval',
        );

        return redirect()
            ->route((app()->getLocale() === 'ar' ? 'ar.' : '').'admin.settlements.show', $settlement)
            ->with('success', __('Settlement batch :batch generated.', ['batch' => $settlement->batch_number]));
    }

    public function show(Settlement $settlement): View
    {
        $settlement->load(['merchant', 'processor', 'approver', 'reconciler', 'ledgerEntries.suborder']);

        return view('admin.settlements.show', compact('settlement'));
    }

    public function approve(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $service->approve($settlement, $request->user());

        return back()->with('success', __('Settlement batch approved.'));
    }

    public function reject(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $service->reject($settlement, $request->user(), $validated['rejection_reason']);

        return back()->with('success', __('Settlement batch rejected and ledger entries released.'));
    }

    public function recordPayment(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'payout_reference' => ['required', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->recordManualPayment($settlement, $request->user(), $validated['payout_reference'], $validated['notes'] ?? null);

        return back()->with('success', __('Manual payment recorded.'));
    }

    public function reconcile(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->reconcile($settlement, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', __('Settlement batch reconciled and locked.'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $status = $request->query('status', 'all');
        $rows = Settlement::query()
            ->with('merchant')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Batch Number', 'Merchant', 'Period Start', 'Period End', 'Gross Sales (EGP)', 'Commission (EGP)', 'Refund Adj (EGP)', 'Manual Adj (EGP)', 'Net Payout (EGP)', 'Status', 'Payout Ref', 'Created At']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->batch_number,
                    $row->merchant?->display_name,
                    $row->period_start?->toDateString(),
                    $row->period_end?->toDateString(),
                    $row->gross_sales,
                    $row->commission_fee,
                    $row->refund_adjustments,
                    $row->manual_adjustments,
                    $row->net_payout,
                    $row->status,
                    $row->payout_reference,
                    $row->created_at?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'settlements-export-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
