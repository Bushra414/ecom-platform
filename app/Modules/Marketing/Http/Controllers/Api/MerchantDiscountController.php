<?php

namespace App\Modules\Marketing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Marketing\Models\MerchantDiscount;
use App\Modules\Stores\Models\Store;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MerchantDiscountController extends Controller
{
    use PaginationMeta;

    /**
     * List store-scoped merchant discounts / promotional campaigns.
     */
    public function index(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $paginator = MerchantDiscount::query()
            ->where('store_id', $store->id)
            ->with(['listings.variant.product'])
            ->withCount('listings')
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 20), 50));

        $data = collect($paginator->items())->map(fn (MerchantDiscount $discount): array => $this->formatDiscount($discount))->values()->all();

        return response()->json([
            'data' => $data,
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Store discounts retrieved successfully.',
        ]);
    }

    /**
     * Create a new promotional discount across selected store listings.
     */
    public function store(Store $store, Request $request): JsonResponse
    {
        $this->authorize('update', $store);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:95'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['required', 'string'],
        ]);

        $listingIds = $this->resolveStoreListingIds($store, (array) $validated['listing_ids']);
        if ($listingIds === null) {
            return response()->json([
                'message' => 'One or more selected products do not belong to the selected store.',
                'errors' => ['listing_ids' => ['One or more selected products do not belong to the selected store.']],
            ], 422);
        }

        $discount = MerchantDiscount::create([
            'merchant_id' => $store->merchant_id,
            'store_id' => $store->id,
            'title' => trim((string) $validated['title']),
            'discount_percentage' => (float) $validated['discount_percentage'],
            'is_active' => true,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
        ]);

        $discount->listings()->sync($listingIds);
        $discount->load(['listings.variant.product'])->loadCount('listings');
        $this->clearPromoCaches();

        return response()->json([
            'data' => $this->formatDiscount($discount),
            'message' => 'Promotional discount created successfully.',
        ], 201);
    }

    /**
     * Update an existing promotional discount.
     */
    public function update(string $discountId, Request $request): JsonResponse
    {
        $discount = $this->resolveDiscount($discountId);
        $store = $discount->store;
        if (! $store) {
            abort(404);
        }

        $this->authorize('update', $store);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'discount_percentage' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:95'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'listing_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'listing_ids.*' => ['required', 'string'],
        ]);

        $listingIds = null;
        if (array_key_exists('listing_ids', $validated)) {
            $listingIds = $this->resolveStoreListingIds($store, (array) $validated['listing_ids']);
            if ($listingIds === null) {
                return response()->json([
                    'message' => 'One or more selected products do not belong to the selected store.',
                    'errors' => ['listing_ids' => ['One or more selected products do not belong to the selected store.']],
                ], 422);
            }
        }

        $discount->update([
            'title' => array_key_exists('title', $validated) ? trim((string) $validated['title']) : $discount->title,
            'discount_percentage' => array_key_exists('discount_percentage', $validated) ? (float) $validated['discount_percentage'] : $discount->discount_percentage,
            'starts_at' => array_key_exists('starts_at', $validated) ? $validated['starts_at'] : $discount->starts_at,
            'ends_at' => array_key_exists('ends_at', $validated) ? $validated['ends_at'] : $discount->ends_at,
        ]);

        if ($listingIds !== null) {
            $discount->listings()->sync($listingIds);
        }

        $discount->load(['listings.variant.product'])->loadCount('listings');
        $this->clearPromoCaches();

        return response()->json([
            'data' => $this->formatDiscount($discount),
            'message' => 'Promotional discount updated successfully.',
        ]);
    }

    /**
     * Toggle active/paused state of a promotional discount.
     */
    public function toggle(string $discountId): JsonResponse
    {
        $discount = $this->resolveDiscount($discountId);
        $store = $discount->store;
        if (! $store) {
            abort(404);
        }

        $this->authorize('update', $store);

        $discount->update(['is_active' => ! $discount->is_active]);
        $discount->load(['listings.variant.product'])->loadCount('listings');
        $this->clearPromoCaches();

        return response()->json([
            'data' => $this->formatDiscount($discount),
            'message' => 'Promotional discount status updated.',
        ]);
    }

    /**
     * Delete a promotional discount.
     */
    public function destroy(string $discountId): JsonResponse
    {
        $discount = $this->resolveDiscount($discountId);
        $store = $discount->store;
        if (! $store) {
            abort(404);
        }

        $this->authorize('update', $store);

        $discount->listings()->detach();
        $discount->delete();
        $this->clearPromoCaches();

        return response()->json([
            'message' => 'Promotional discount deleted successfully.',
        ]);
    }

    /**
     * Resolve submitted public_id or integer listing IDs and enforce store ownership.
     *
     * @param  array<int, string>  $submitted
     * @return array<int, int>|null
     */
    private function resolveStoreListingIds(Store $store, array $submitted): ?array
    {
        $submitted = array_values(array_unique(array_filter(array_map('strval', $submitted))));
        if (empty($submitted)) {
            return null;
        }

        $listings = $store->listings()
            ->where(function ($query) use ($submitted): void {
                $query->whereIn('public_id', $submitted)
                    ->orWhereIn('id', array_filter($submitted, 'is_numeric'));
            })
            ->get(['id', 'public_id']);

        if ($listings->count() !== count($submitted)) {
            return null;
        }

        return $listings->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    private function resolveDiscount(string $discountId): MerchantDiscount
    {
        return MerchantDiscount::query()
            ->where('public_id', $discountId)
            ->when(is_numeric($discountId), fn ($q) => $q->orWhere('id', (int) $discountId))
            ->firstOrFail();
    }

    private function clearPromoCaches(): void
    {
        Cache::forget('mobile_home_feed:ar');
        Cache::forget('mobile_home_feed:en');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDiscount(MerchantDiscount $discount): array
    {
        return [
            'id' => $discount->public_id,
            'title' => $discount->title,
            'discount_percentage' => (float) $discount->discount_percentage,
            'is_active' => (bool) $discount->is_active,
            'is_currently_active' => $discount->isCurrentlyActive(),
            'starts_at' => $discount->starts_at?->toIso8601String(),
            'ends_at' => $discount->ends_at?->toIso8601String(),
            'listings_count' => $discount->listings_count ?? $discount->listings->count(),
            'listings' => $discount->listings->map(function (Listing $listing): array {
                $product = $listing->variant?->product;

                return [
                    'id' => $listing->public_id,
                    'title' => $product?->name_ar ?? $product?->name_en ?? $listing->seller_sku ?? '',
                    'price' => (float) $listing->price,
                    'effective_price' => (float) $listing->effective_price,
                ];
            })->values()->all(),
            'created_at' => $discount->created_at?->toIso8601String(),
        ];
    }
}
