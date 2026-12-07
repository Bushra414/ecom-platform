<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Suborder;
use App\Services\Security\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminMerchantController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $merchants = Merchant::query()
            ->withCount(['stores', 'members'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('display_name', 'like', "%{$search}%")
                    ->orWhere('legal_name', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.merchants.index', compact('merchants', 'status', 'search'));
    }

    public function show(Merchant $merchant): View
    {
        $merchant->load([
            'documents',
            'members.user',
            'stores.market',
            'stores.storeType',
            'stores.location',
            'categories',
            'verificationReviews.reviewer',
        ]);

        $listingsCount = Listing::where('merchant_id', $merchant->id)->count();
        $activeListingsCount = Listing::where('merchant_id', $merchant->id)->where('status', ListingStatus::Active)->count();
        $recentSuborders = Suborder::where('merchant_id', $merchant->id)->with(['order', 'store'])->latest()->take(15)->get();
        $ledgerLatest = MerchantFinancialLedger::where('merchant_id', $merchant->id)->latest('id')->first();

        return view('admin.merchants.show', compact(
            'merchant',
            'listingsCount',
            'activeListingsCount',
            'recentSuborders',
            'ledgerLatest'
        ));
    }

    public function suspend(Merchant $merchant, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($merchant, $validated, $request): void {
            $oldStatus = $merchant->status?->value;
            $merchant->update(['status' => MerchantStatus::Suspended]);

            AdminAuditService::log(
                admin: $request->user(),
                action: 'merchant.suspended',
                auditable: $merchant,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => MerchantStatus::Suspended->value],
                reason: $validated['reason'],
                referenceId: $merchant->public_id,
            );
        });

        return back()->with('success', __('Merchant suspended and logged.'));
    }

    public function reactivate(Merchant $merchant, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($merchant, $validated, $request): void {
            $oldStatus = $merchant->status?->value;
            $merchant->update(['status' => MerchantStatus::Active]);

            AdminAuditService::log(
                admin: $request->user(),
                action: 'merchant.reactivated',
                auditable: $merchant,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => MerchantStatus::Active->value],
                reason: $validated['reason'] ?? 'Merchant reactivated',
                referenceId: $merchant->public_id,
            );
        });

        return back()->with('success', __('Merchant reactivated.'));
    }
}
