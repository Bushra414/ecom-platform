<?php

namespace App\Modules\Listings\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Actions\SubmitListingForReview;
use App\Modules\Listings\Actions\UpdateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Data\UpdateListingData;
use App\Modules\Listings\Http\Requests\CreateListingRequest;
use App\Modules\Listings\Http\Requests\UpdateListingRequest;
use App\Modules\Listings\Http\Resources\ListingResource;
use App\Modules\Listings\Models\Listing;
use App\Modules\Stores\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    /**
     * List listings for a specific store.
     */
    public function index(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $status = $request->input('status');

        $listings = $store->listings()
            ->with(['variant.product.brand', 'warranty', 'media'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => ListingResource::collection($listings->items()),
            'meta' => [
                'current_page' => $listings->currentPage(),
                'last_page' => $listings->lastPage(),
                'per_page' => $listings->perPage(),
                'total' => $listings->total(),
            ],
            'message' => 'Listings retrieved successfully.',
        ]);
    }

    /**
     * Create a new product listing in a store.
     */
    public function store(Store $store, CreateListingRequest $request, CreateListing $action): JsonResponse
    {
        $this->authorize('update', $store);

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
}
