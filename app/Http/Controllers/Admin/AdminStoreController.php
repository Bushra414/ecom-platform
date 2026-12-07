<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Store;
use App\Services\Security\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminStoreController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $stores = Store::query()
            ->with(['merchant', 'market', 'storeType'])
            ->withCount('listings')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.stores.index', compact('stores', 'status', 'search'));
    }

    public function show(Store $store): View
    {
        $store->load([
            'merchant.members.user',
            'market',
            'storeType',
            'location',
            'categories',
            'verificationReviews.reviewer',
        ]);

        $listings = Listing::where('store_id', $store->id)
            ->with(['variant.product'])
            ->latest()
            ->paginate(15);

        return view('admin.stores.show', compact('store', 'listings'));
    }

    public function suspend(Store $store, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'disable_listings' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($store, $validated, $request): void {
            $oldStatus = $store->status?->value;
            $store->update(['status' => StoreStatus::Suspended]);

            $disabledCount = 0;
            if ($request->boolean('disable_listings')) {
                $disabledCount = Listing::where('store_id', $store->id)
                    ->where('status', ListingStatus::Active)
                    ->update(['status' => ListingStatus::Paused]);
            }

            AdminAuditService::log(
                admin: $request->user(),
                action: 'store.suspended',
                auditable: $store,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => StoreStatus::Suspended->value, 'disabled_listings' => $disabledCount],
                reason: $validated['reason'],
                referenceId: $store->public_id,
            );
        });

        return back()->with('success', __('Store suspended and audited.'));
    }

    public function reactivate(Store $store, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($store, $validated, $request): void {
            $oldStatus = $store->status?->value;
            $store->update(['status' => StoreStatus::Active]);

            AdminAuditService::log(
                admin: $request->user(),
                action: 'store.reactivated',
                auditable: $store,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => StoreStatus::Active->value],
                reason: $validated['reason'] ?? 'Store reactivated',
                referenceId: $store->public_id,
            );
        });

        return back()->with('success', __('Store reactivated.'));
    }

    public function disableListings(Store $store, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $count = DB::transaction(function () use ($store, $validated, $request): int {
            $disabledCount = Listing::where('store_id', $store->id)
                ->where('status', ListingStatus::Active)
                ->update(['status' => ListingStatus::Paused]);

            AdminAuditService::log(
                admin: $request->user(),
                action: 'store.listings_disabled',
                auditable: $store,
                newValues: ['disabled_listings' => $disabledCount],
                reason: $validated['reason'],
                referenceId: $store->public_id,
            );

            return $disabledCount;
        });

        return back()->with('success', __(':count active store listings paused.', ['count' => $count]));
    }
}
