<?php

namespace App\Modules\Listings\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Http\Requests\AdjustInventoryRequest;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Models\Store;
use App\Services\ProductImageResolver;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MerchantInventoryController extends Controller
{
    use PaginationMeta;

    private const LOW_STOCK_THRESHOLD = 5;

    /**
     * Store-scoped inventory overview & paginated SKU stock rows.
     */
    public function index(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $baseQuery = $store->listings()
            ->where('status', '!=', ListingStatus::Rejected);

        $totalSkus = (clone $baseQuery)->count();
        $inStockCount = (clone $baseQuery)->where('stock_quantity', '>', self::LOW_STOCK_THRESHOLD)->count();
        $lowStockCount = (clone $baseQuery)
            ->where('stock_quantity', '>', 0)
            ->where('stock_quantity', '<=', self::LOW_STOCK_THRESHOLD)
            ->count();
        $outOfStockCount = (clone $baseQuery)->where('stock_quantity', '<=', 0)->count();

        $reservedUnits = 0;
        if (Schema::hasTable('stock_reservations')) {
            $reservedUnits = (int) DB::table('stock_reservations')
                ->join('listings', 'listings.id', '=', 'stock_reservations.listing_id')
                ->where('listings.store_id', $store->id)
                ->where('stock_reservations.status', 'active')
                ->where('stock_reservations.expires_at', '>', now())
                ->sum('stock_reservations.quantity');
        }

        $q = trim((string) $request->input('q', ''));
        $stockFilter = $request->input('stock_filter');
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;

        $paginator = (clone $baseQuery)
            ->with(['variant.product.brand', 'variant.product.primaryCategory', 'media'])
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('seller_sku', 'like', $like)
                        ->orWhereHas('variant.product', function ($pq) use ($like): void {
                            $pq->where('name_ar', 'like', $like)
                                ->orWhere('name_en', 'like', $like)
                                ->orWhere('model', 'like', $like);
                        });
                });
            })
            ->when($categoryId !== null, function ($query) use ($categoryId): void {
                $query->whereHas('variant.product', fn ($pq) => $pq->where('primary_category_id', $categoryId));
            })
            ->when($stockFilter === 'low_stock', fn ($query) => $query->where('stock_quantity', '>', 0)->where('stock_quantity', '<=', self::LOW_STOCK_THRESHOLD))
            ->when($stockFilter === 'out_of_stock', fn ($query) => $query->where('stock_quantity', '<=', 0))
            ->when($stockFilter === 'in_stock', fn ($query) => $query->where('stock_quantity', '>', self::LOW_STOCK_THRESHOLD))
            ->orderBy('stock_quantity')
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 20), 50));

        $listingIds = collect($paginator->items())->pluck('id')->all();

        $soldByListing = empty($listingIds)
            ? collect()
            : InventoryMovement::query()
                ->whereIn('listing_id', $listingIds)
                ->where('change_type', 'sale')
                ->selectRaw('listing_id, SUM(ABS(quantity_delta)) as total_sold')
                ->groupBy('listing_id')
                ->pluck('total_sold', 'listing_id');

        $reservedByListing = collect();
        if (! empty($listingIds) && Schema::hasTable('stock_reservations')) {
            $reservedByListing = DB::table('stock_reservations')
                ->whereIn('listing_id', $listingIds)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->selectRaw('listing_id, SUM(quantity) as total_reserved')
                ->groupBy('listing_id')
                ->pluck('total_reserved', 'listing_id');
        }

        $items = collect($paginator->items())->map(function (Listing $listing) use ($soldByListing, $reservedByListing): array {
            $product = $listing->variant?->product;
            $firstMedia = $listing->media->sortBy('sort_order')->first();
            $available = (int) $listing->stock_quantity;

            return [
                'listing_id' => $listing->public_id,
                'title' => $product?->name_ar ?? $product?->name_en ?? $listing->seller_sku ?? '',
                'name_ar' => $product?->name_ar ?? '',
                'name_en' => $product?->name_en ?? '',
                'seller_sku' => $listing->seller_sku,
                'status' => $listing->status?->value,
                'price' => (float) $listing->price,
                'available_stock' => $available,
                'reserved_stock' => (int) ($reservedByListing[$listing->id] ?? 0),
                'sold_quantity' => (int) ($soldByListing[$listing->id] ?? 0),
                'is_low_stock' => $available > 0 && $available <= self::LOW_STOCK_THRESHOLD,
                'is_out_of_stock' => $available <= 0,
                'image_url' => ProductImageResolver::resolveVariant(
                    $firstMedia?->object_key ?? $product?->primary_image_url,
                    'thumbnail',
                    $firstMedia?->variants
                ),
            ];
        })->values()->all();

        return response()->json([
            'data' => [
                'summary' => [
                    'total_skus' => $totalSkus,
                    'in_stock' => $inStockCount,
                    'low_stock' => $lowStockCount,
                    'out_of_stock' => $outOfStockCount,
                    'reserved_units' => $reservedUnits,
                    'low_stock_threshold' => self::LOW_STOCK_THRESHOLD,
                ],
                'items' => $items,
            ],
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Store inventory retrieved successfully.',
        ]);
    }

    /**
     * Paginated audited inventory movement history for a listing.
     */
    public function movements(Listing $listing, Request $request): JsonResponse
    {
        $this->authorize('view', $listing);

        $paginator = InventoryMovement::query()
            ->where('listing_id', $listing->id)
            ->with('user:id,public_id,name')
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 25), 50));

        $data = collect($paginator->items())->map(fn (InventoryMovement $movement): array => [
            'id' => $movement->public_id,
            'change_type' => $movement->change_type,
            'quantity_before' => (int) $movement->quantity_before,
            'quantity_delta' => (int) $movement->quantity_delta,
            'quantity_after' => (int) $movement->quantity_after,
            'reason' => $movement->reason,
            'reference_type' => $movement->reference_type,
            'reference_id' => $movement->reference_id,
            'actor' => $movement->user?->name,
            'created_at' => $movement->created_at?->toIso8601String(),
        ])->values()->all();

        return response()->json([
            'data' => $data,
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Inventory movement history retrieved successfully.',
        ]);
    }

    /**
     * Perform an audited manual stock adjustment inside a locked transaction.
     */
    public function adjust(Listing $listing, AdjustInventoryRequest $request): JsonResponse
    {
        $this->authorize('update', $listing);

        $changeType = (string) $request->input('change_type');
        $reason = trim((string) $request->input('reason'));

        $result = DB::transaction(function () use ($listing, $request, $changeType, $reason): array {
            /** @var Listing $locked */
            $locked = Listing::query()->where('id', $listing->id)->lockForUpdate()->firstOrFail();

            $before = (int) $locked->stock_quantity;
            if ($changeType === 'recount') {
                $after = (int) $request->input('new_quantity');
                $delta = $after - $before;
            } elseif ($changeType === 'damaged') {
                $delta = -abs((int) $request->input('quantity_delta'));
                $after = $before + $delta;
            } else {
                $delta = (int) $request->input('quantity_delta');
                $after = $before + $delta;
            }

            if ($after < 0) {
                return ['error' => 'Stock quantity cannot become negative.'];
            }

            $locked->update(['stock_quantity' => $after]);

            $movement = InventoryMovement::create([
                'listing_id' => $locked->id,
                'store_id' => $locked->store_id,
                'merchant_id' => $locked->merchant_id,
                'user_id' => $request->user()?->id,
                'change_type' => $changeType,
                'quantity_before' => $before,
                'quantity_delta' => $delta,
                'quantity_after' => $after,
                'reason' => $reason,
            ]);

            return ['listing' => $locked, 'movement' => $movement];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
                'errors' => ['quantity_delta' => [$result['error']]],
            ], 422);
        }

        /** @var Listing $updatedListing */
        $updatedListing = $result['listing'];
        /** @var InventoryMovement $movement */
        $movement = $result['movement'];

        return response()->json([
            'data' => [
                'listing_id' => $updatedListing->public_id,
                'available_stock' => (int) $updatedListing->stock_quantity,
                'movement' => [
                    'id' => $movement->public_id,
                    'change_type' => $movement->change_type,
                    'quantity_before' => (int) $movement->quantity_before,
                    'quantity_delta' => (int) $movement->quantity_delta,
                    'quantity_after' => (int) $movement->quantity_after,
                    'reason' => $movement->reason,
                    'created_at' => $movement->created_at?->toIso8601String(),
                ],
            ],
            'message' => 'Stock adjusted successfully.',
        ]);
    }
}
