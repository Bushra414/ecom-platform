<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\PayoutHoliday;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Services\SettlementScheduleService;
use App\Modules\Orders\Services\SettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSettlementController extends Controller
{
    public function index(Request $request, SettlementScheduleService $schedule): View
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
            'on_hold' => Settlement::where('status', 'on_hold')->count(),
            'failed' => Settlement::where('status', 'failed')->count(),
            'paid_manually' => Settlement::whereIn('status', ['paid_manually', 'paid'])->count(),
            'reconciled' => Settlement::where('status', 'reconciled')->count(),
            'rejected' => Settlement::where('status', 'rejected')->count(),
        ];

        $merchants = Merchant::query()->orderBy('display_name')->get(['id', 'public_id', 'display_name']);
        $weeklyPeriod = $schedule->computePreviousWeeklyPeriod();
        $holidays = PayoutHoliday::query()->orderBy('date')->get();
        $suspension = $schedule->suspensionState();

        return view('admin.settlements.index', compact(
            'settlements',
            'status',
            'counts',
            'merchants',
            'weeklyPeriod',
            'holidays',
            'suspension',
        ));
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
        $settlement->load(['merchant', 'processor', 'approver', 'reconciler', 'holder', 'payoutAttempts.actor', 'ledgerEntries.suborder']);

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

    public function cashHandout(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'payout_method' => ['nullable', 'string', 'in:cash,instapay,bank_transfer'],
            'payout_reference' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $service->confirmCashHandout(
            settlement: $settlement,
            admin: $request->user(),
            payoutMethod: $validated['payout_method'] ?? 'cash',
            reference: $validated['payout_reference'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        return back()->with('success', __("Merchant cash handout confirmed ({$updated->payout_reference})."));
    }

    public function generateWeekly(Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'reference_date' => ['nullable', 'date'],
        ]);

        $reference = ! empty($validated['reference_date'])
            ? Carbon::parse($validated['reference_date'], 'Africa/Cairo')
            : null;

        $result = $service->generateWeeklyBatches($reference, $request->user());

        return back()->with('success', sprintf(
            'Weekly settlements [%s]: %d generated, %d skipped, %d deferred.',
            $result['period']['period_key'],
            $result['generated']->count(),
            $result['skipped_count'],
            $result['deferred_count'],
        ));
    }

    public function hold(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'held_reason' => ['required', 'string', 'max:1000'],
        ]);

        $service->hold($settlement, $request->user(), $validated['held_reason']);

        return back()->with('success', __('Settlement placed on hold.'));
    }

    public function releaseHold(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->releaseHold($settlement, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', __('Settlement hold released.'));
    }

    public function markFailed(Settlement $settlement, Request $request, SettlementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'failure_reason' => ['required', 'string', 'max:1000'],
            'payout_method' => ['nullable', 'string', 'in:cash,instapay,bank_transfer'],
            'payout_reference' => ['nullable', 'string', 'max:128'],
        ]);

        $service->markFailed(
            settlement: $settlement,
            admin: $request->user(),
            reason: $validated['failure_reason'],
            payoutMethod: $validated['payout_method'] ?? null,
            reference: $validated['payout_reference'] ?? null,
        );

        return back()->with('success', __('Settlement payout marked failed and kept outstanding for retry.'));
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:payout_holidays,date'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'is_recurring_annual' => ['nullable', 'boolean'],
        ]);

        PayoutHoliday::create([
            'date' => $validated['date'],
            'name_en' => $validated['name_en'],
            'name_ar' => $validated['name_ar'],
            'is_recurring_annual' => (bool) ($validated['is_recurring_annual'] ?? false),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', __('Payout holiday added.'));
    }

    public function destroyHoliday(PayoutHoliday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', __('Payout holiday removed.'));
    }

    public function updateSuspension(Request $request, SettlementScheduleService $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:suspend,resume'],
            'suspended_all' => ['nullable', 'boolean'],
            'methods' => ['nullable', 'array'],
            'methods.*' => ['in:cash,instapay,bank_transfer'],
            'reason' => ['required_if:action,suspend', 'nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'resume') {
            $schedule->resume($request->user(), $validated['reason'] ?? null);

            return back()->with('success', __('Payout processing resumed.'));
        }

        $schedule->suspend(
            $request->user(),
            (bool) ($validated['suspended_all'] ?? false),
            $validated['methods'] ?? [],
            (string) $validated['reason'],
        );

        return back()->with('success', __('Payout processing suspended.'));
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
                fputcsv($out, array_map($this->escapeCsvCell(...), [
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
                ]));
            }
            fclose($out);
        }, 'settlements-export-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function escapeCsvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
