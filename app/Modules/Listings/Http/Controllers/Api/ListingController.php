<?php

namespace App\Modules\Listings\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Actions\SubmitListingForReview;
use App\Modules\Listings\Actions\UpdateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Data\UpdateListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Http\Requests\CreateListingRequest;
use App\Modules\Listings\Http\Requests\UpdateListingRequest;
use App\Modules\Listings\Http\Resources\ListingResource;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingMedia;
use App\Modules\Listings\Models\ListingWarranty;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Store;
use App\Services\Images\ImageUploadService;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ListingController extends Controller
{
    use PaginationMeta;

    /**
     * List listings across all authorized stores of a merchant business.
     */
    public function businessIndex(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $listings = $this->applyListingFilters(
            Listing::query()
                ->where('merchant_id', $merchant->id)
                ->with(['variant.product.brand', 'variant.product.primaryCategory', 'store', 'warranty', 'media']),
            $request
        )->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => ListingResource::collection($listings->items()),
            'meta' => $this->paginationMeta($listings),
            'message' => 'Merchant listings retrieved successfully.',
        ]);
    }

    /**
     * List listings for a specific store.
     */
    public function index(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $listings = $this->applyListingFilters(
            $store->listings()->with(['variant.product.brand', 'variant.product.primaryCategory', 'warranty', 'media']),
            $request
        )->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => ListingResource::collection($listings->items()),
            'meta' => $this->paginationMeta($listings),
            'message' => 'Listings retrieved successfully.',
        ]);
    }

    private function applyListingFilters(mixed $query, Request $request): mixed
    {
        $status = $request->input('status');
        $q = trim((string) $request->input('q', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $brandId = $request->filled('brand_id') ? (int) $request->input('brand_id') : null;
        $stockFilter = $request->input('stock_filter');
        $sort = $request->input('sort', 'newest');

        return $query
            ->when($status, fn ($builder) => $builder->where('status', $status))
            ->when($q !== '', function ($builder) use ($q): void {
                $like = '%'.$q.'%';
                $builder->where(function ($sub) use ($like): void {
                    $sub->where('seller_sku', 'like', $like)
                        ->orWhereHas('variant.product', function ($pq) use ($like): void {
                            $pq->where('name_ar', 'like', $like)
                                ->orWhere('name_en', 'like', $like)
                                ->orWhere('model', 'like', $like);
                        });
                });
            })
            ->when($categoryId !== null, function ($builder) use ($categoryId): void {
                $builder->whereHas('variant.product', fn ($pq) => $pq->where('primary_category_id', $categoryId));
            })
            ->when($brandId !== null, function ($builder) use ($brandId): void {
                $builder->whereHas('variant.product', fn ($pq) => $pq->where('brand_id', $brandId));
            })
            ->when($stockFilter === 'low_stock', fn ($builder) => $builder->where('stock_quantity', '>', 0)->where('stock_quantity', '<=', 5))
            ->when($stockFilter === 'out_of_stock', fn ($builder) => $builder->where('stock_quantity', '<=', 0))
            ->when($stockFilter === 'in_stock', fn ($builder) => $builder->where('stock_quantity', '>', 5))
            ->when($sort === 'price_asc', fn ($builder) => $builder->orderBy('price'))
            ->when($sort === 'price_desc', fn ($builder) => $builder->orderByDesc('price'))
            ->when($sort === 'stock_asc', fn ($builder) => $builder->orderBy('stock_quantity'))
            ->when(! in_array($sort, ['price_asc', 'price_desc', 'stock_asc'], true), fn ($builder) => $builder->latest());
    }

    /**
     * Create a new product listing in a store.
     */
    public function store(Store $store, CreateListingRequest $request, CreateListing $action): JsonResponse
    {
        $this->authorize('update', $store);

        $store->loadMissing('merchant');
        if ($store->status === StoreStatus::Suspended
            || $store->merchant?->status !== MerchantStatus::Active) {
            return response()->json([
                'message' => 'Store or merchant is currently suspended.',
            ], 403);
        }

        $variant = ProductVariant::with('product')->find($request->input('product_variant_id'));
        if ($variant?->product?->primary_category_id && ! $store->isCategoryAllowed((int) $variant->product->primary_category_id)) {
            return response()->json([
                'message' => 'This product category is not allowed for the selected store.',
            ], 422);
        }

        $listing = $action->execute(
            $store,
            $request->user(),
            CreateListingData::fromRequest($request)
        );

        return response()->json([
            'data' => new ListingResource($listing),
            'message' => 'Listing created successfully.',
        ], 201);
    }

    /**
     * Show single listing detail.
     */
    public function show(Listing $listing, Request $request): JsonResponse
    {
        $this->authorize('view', $listing);

        $listing->load(['variant.product.brand', 'store.merchant', 'warranty', 'media']);

        return response()->json([
            'data' => new ListingResource($listing),
            'message' => 'Listing details retrieved successfully.',
        ]);
    }

    /**
     * Update an existing listing.
     */
    public function update(Listing $listing, UpdateListingRequest $request, UpdateListing $action): JsonResponse
    {
        $this->authorize('update', $listing);

        $updated = $action->execute(
            $listing,
            $request->user(),
            UpdateListingData::fromRequest($request)
        );

        return response()->json([
            'data' => new ListingResource($updated),
            'message' => 'Listing updated successfully.',
        ]);
    }

    /**
     * Submit a draft or rejected listing for moderation review.
     */
    public function publish(Listing $listing, Request $request, SubmitListingForReview $action): JsonResponse
    {
        $this->authorize('publish', $listing);

        $submitted = $action->execute($listing, $request->user());

        return response()->json([
            'data' => new ListingResource($submitted),
            'message' => 'Listing submitted for moderation review successfully.',
        ]);
    }

    /**
     * Get the audit status history for a listing.
     */
    public function statusHistory(Listing $listing, Request $request): JsonResponse
    {
        $this->authorize('view', $listing);

        $history = $listing->statusHistory()
            ->with('actor:id,public_id,name')
            ->get();

        return response()->json([
            'data' => $history->map(fn ($h) => [
                'from_status' => $h->from_status,
                'to_status' => $h->to_status,
                'reason' => $h->reason,
                'actor' => $h->actor?->name,
                'created_at' => $h->created_at?->toIso8601String(),
            ]),
            'message' => 'Status history retrieved successfully.',
        ]);
    }

    /**
     * Duplicate an existing listing as a new draft in the same store.
     */
    public function duplicate(Listing $listing): JsonResponse
    {
        $this->authorize('update', $listing);

        $copy = DB::transaction(function () use ($listing): Listing {
            $listing->loadMissing(['warranty', 'media']);

            $copy = Listing::create([
                'store_id' => $listing->store_id,
                'merchant_id' => $listing->merchant_id,
                'product_variant_id' => $listing->product_variant_id,
                'price' => $listing->price,
                'compare_at_price' => $listing->compare_at_price,
                'currency' => $listing->currency ?? 'EGP',
                'condition' => $listing->condition ?? 'new',
                'stock_quantity' => 0,
                'seller_sku' => $listing->seller_sku ? ($listing->seller_sku.'-COPY') : null,
                'status' => ListingStatus::Draft,
                'visibility' => ListingVisibility::Hidden,
            ]);

            if ($listing->warranty) {
                ListingWarranty::create([
                    'listing_id' => $copy->id,
                    'warranty_type' => $listing->warranty->warranty_type,
                    'duration_months' => $listing->warranty->duration_months,
                    'terms_ar' => $listing->warranty->terms_ar,
                    'terms_en' => $listing->warranty->terms_en,
                ]);
            }

            foreach ($listing->media as $media) {
                ListingMedia::create([
                    'listing_id' => $copy->id,
                    'object_key' => $media->object_key,
                    'variants' => $media->variants,
                    'format' => $media->format,
                    'width' => $media->width,
                    'height' => $media->height,
                    'file_size_bytes' => $media->file_size_bytes,
                    'original_key' => $media->original_key,
                    'sort_order' => $media->sort_order,
                ]);
            }

            return $copy;
        });

        $copy->load(['variant.product.brand', 'warranty', 'media']);

        return response()->json([
            'data' => new ListingResource($copy),
            'message' => 'Listing duplicated as draft.',
        ], 201);
    }

    /**
     * Toggle listing between active and paused states.
     */
    public function toggleStatus(Listing $listing): JsonResponse
    {
        $this->authorize('update', $listing);

        if (! in_array($listing->status, [ListingStatus::Active, ListingStatus::Paused], true)) {
            return response()->json([
                'message' => 'Only active or paused listings can be toggled.',
            ], 422);
        }

        $next = $listing->status === ListingStatus::Active
            ? ListingStatus::Paused
            : ListingStatus::Active;

        $listing->update(['status' => $next]);
        $listing->load(['variant.product.brand', 'warranty', 'media']);

        return response()->json([
            'data' => new ListingResource($listing),
            'message' => 'Listing status updated.',
        ]);
    }

    /**
     * Upload one or more product images to a listing.
     */
    public function uploadMedia(Listing $listing, Request $request, ImageUploadService $imageUploadService): JsonResponse
    {
        $this->authorize('update', $listing);

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:8'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $nextSortOrder = ((int) $listing->media()->max('sort_order')) + 1;
        if ($listing->media()->count() === 0) {
            $nextSortOrder = 0;
        }

        foreach ((array) $request->file('images', []) as $file) {
            $uploaded = $imageUploadService->upload($file, 'listings', $listing->id);

            ListingMedia::create([
                'listing_id' => $listing->id,
                'object_key' => $uploaded['object_key'],
                'variants' => $uploaded['variants'],
                'format' => $uploaded['format'],
                'width' => $uploaded['width'],
                'height' => $uploaded['height'],
                'file_size_bytes' => $uploaded['file_size_bytes'],
                'original_key' => $uploaded['original_key'],
                'sort_order' => $nextSortOrder++,
            ]);
        }

        $listing->load(['variant.product.brand', 'warranty', 'media']);

        return response()->json([
            'data' => new ListingResource($listing),
            'message' => 'Listing media uploaded successfully.',
        ], 201);
    }

    /**
     * Reorder listing media (sort_order = 0 becomes primary image).
     */
    public function reorderMedia(Listing $listing, Request $request): JsonResponse
    {
        $this->authorize('update', $listing);

        $validated = $request->validate([
            'media_ids' => ['required', 'array', 'min:1'],
            'media_ids.*' => ['required', 'integer'],
        ]);

        $mediaIds = array_values(array_unique(array_map('intval', $validated['media_ids'])));
        $ownedIds = $listing->media()->pluck('id')->map(fn ($id): int => (int) $id)->all();

        foreach ($mediaIds as $index => $mediaId) {
            if (in_array($mediaId, $ownedIds, true)) {
                ListingMedia::where('id', $mediaId)
                    ->where('listing_id', $listing->id)
                    ->update(['sort_order' => $index]);
            }
        }

        $listing->load(['variant.product.brand', 'warranty', 'media']);

        return response()->json([
            'data' => new ListingResource($listing),
            'message' => 'Listing media reordered successfully.',
        ]);
    }

    /**
     * Remove a media item from a listing.
     */
    public function deleteMedia(Listing $listing, int $mediaId): JsonResponse
    {
        $this->authorize('update', $listing);

        $media = $listing->media()->where('id', $mediaId)->firstOrFail();
        if (! empty($media->object_key)) {
            Storage::disk('public')->delete($media->object_key);
        }
        $media->delete();

        $listing->load(['variant.product.brand', 'warranty', 'media']);

        return response()->json([
            'data' => new ListingResource($listing),
            'message' => 'Listing media removed successfully.',
        ]);
    }

    /**
     * Soft-delete a merchant listing.
     */
    public function destroy(Listing $listing): JsonResponse
    {
        $this->authorize('update', $listing);

        DB::transaction(function () use ($listing): void {
            $listing->update([
                'status' => ListingStatus::Paused,
                'visibility' => ListingVisibility::Hidden,
            ]);
            $listing->discounts()->detach();
            $listing->delete();
        });

        return response()->json([
            'message' => 'Listing deleted successfully.',
        ]);
    }
}
