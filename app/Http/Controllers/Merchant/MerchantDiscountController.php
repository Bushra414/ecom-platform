<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Marketing\Models\MerchantDiscount;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MerchantDiscountController extends Controller
{
    protected function getMerchant(Request $request): ?Merchant
    {
        return $request->user()?->activeMerchant();
    }

    protected function getActiveStore(Request $request, Merchant $merchant): ?Store
    {
        $sessionStoreId = session('active_store_id');
        if ($sessionStoreId) {
            $store = $merchant->stores()->find($sessionStoreId);
            if ($store) {
                return $store;
            }
        }

        $store = $merchant->stores()->first();
        if ($store) {
            session(['active_store_id' => $store->id]);
        }

        return $store;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        $activeStore = $this->getActiveStore($request, $merchant);
        if (! $activeStore) {
            return localized_redirect('merchant.stores.create')
                ->with('error', __('Please create a store first before managing discounts.'));
        }

        $discounts = MerchantDiscount::where('store_id', $activeStore->id)
            ->with(['listings.variant.product'])
            ->withCount('listings')
            ->latest('id')
            ->paginate(15);

        return view('merchant.discounts.index', compact('merchant', 'activeStore', 'discounts'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        $activeStore = $this->getActiveStore($request, $merchant);
        if (! $activeStore) {
            return localized_redirect('merchant.stores.create');
        }

        $listings = $activeStore->listings()
            ->where('status', '!=', ListingStatus::Rejected)
            ->with(['variant.product.brand'])
            ->get();

        return view('merchant.discounts.create', compact('merchant', 'activeStore', 'listings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant) {
            return localized_redirect('merchant.onboarding.business');
        }

        $activeStore = $this->getActiveStore($request, $merchant);
        if (! $activeStore) {
            return localized_redirect('merchant.stores.create');
        }

        $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['integer', 'exists:listings,id'],
        ]);

        // Security check: ensure all listings belong to the active store
        $storeListingIds = $activeStore->listings()->pluck('id')->all();
        $submittedIds = (array) $request->input('listing_ids', []);
        $invalidIds = array_diff($submittedIds, $storeListingIds);

        if (! empty($invalidIds)) {
            throw ValidationException::withMessages([
                'listing_ids' => [__('One or more selected products do not belong to your active store.')],
            ]);
        }

        $discount = MerchantDiscount::create([
            'merchant_id' => $merchant->id,
            'store_id' => $activeStore->id,
            'title' => $request->input('title'),
            'discount_percentage' => (float) $request->input('discount_percentage'),
            'is_active' => true,
            'starts_at' => $request->input('starts_at'),
            'ends_at' => $request->input('ends_at'),
        ]);

        $discount->listings()->sync($submittedIds);

        return localized_redirect('merchant.discounts.index')
            ->with('success', __('تم إنشاء الخصم وتطبيقه على المنتجات المحددة بنجاح!'));
    }

    public function edit(Request $request, MerchantDiscount $discount): View|RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $discount->merchant_id !== $merchant->id) {
            abort(403);
        }

        $activeStore = $discount->store;
        if (! $activeStore) {
            abort(404, 'Store not found for discount.');
        }

        $listings = $activeStore->listings()
            ->where('status', '!=', ListingStatus::Rejected)
            ->with(['variant.product.brand'])
            ->get();

        $selectedListingIds = $discount->listings()->pluck('listings.id')->all();

        return view('merchant.discounts.edit', compact('merchant', 'activeStore', 'discount', 'listings', 'selectedListingIds'));
    }

    public function update(Request $request, MerchantDiscount $discount): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $discount->merchant_id !== $merchant->id) {
            abort(403);
        }

        $activeStore = $discount->store;
        if (! $activeStore) {
            abort(404, 'Store not found for discount.');
        }

        $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['integer', 'exists:listings,id'],
        ]);

        $storeListingIds = $activeStore->listings()->pluck('id')->all();
        $submittedIds = (array) $request->input('listing_ids', []);
        $invalidIds = array_diff($submittedIds, $storeListingIds);

        if (! empty($invalidIds)) {
            throw ValidationException::withMessages([
                'listing_ids' => [__('One or more selected products do not belong to your active store.')],
            ]);
        }

        $discount->update([
            'title' => $request->input('title'),
            'discount_percentage' => (float) $request->input('discount_percentage'),
            'is_active' => $request->boolean('is_active', true),
            'starts_at' => $request->input('starts_at'),
            'ends_at' => $request->input('ends_at'),
        ]);

        $discount->listings()->sync($submittedIds);

        return localized_redirect('merchant.discounts.index')
            ->with('success', __('تم تحديث بيانات الخصم بنجاح!'));
    }

    public function toggleStatus(Request $request, MerchantDiscount $discount): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $discount->merchant_id !== $merchant->id) {
            abort(403);
        }

        $discount->update([
            'is_active' => ! $discount->is_active,
        ]);

        $statusText = $discount->is_active
            ? __('تم تفعيل الخصم بنجاح!')
            : __('تم إيقاف الخصم مؤقتاً بنجاح!');

        return redirect()->back()->with('success', $statusText);
    }

    public function destroy(Request $request, MerchantDiscount $discount): RedirectResponse
    {
        $merchant = $this->getMerchant($request);
        if (! $merchant || $discount->merchant_id !== $merchant->id) {
            abort(403);
        }

        $discount->listings()->detach();
        $discount->delete();

        return localized_redirect('merchant.discounts.index')
            ->with('success', __('تم حذف الخصم بنجاح!'));
    }
}
