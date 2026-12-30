<?php

namespace App\Modules\Moderation\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Http\Resources\ListingResource;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Actions\ApproveListing;
use App\Modules\Moderation\Actions\RejectListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListingModerationController extends Controller
{
    /**
     * List listings in the moderation queue.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status', ListingStatus::PendingReview->value);

        $listings = Listing::query()
            ->with(['variant.product.brand', 'store.merchant', 'warranty', 'media'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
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
            'message' => 'Listing moderation queue retrieved successfully.',
        ]);
    }

    /**
     * Make a moderation decision on a listing (approve or reject).
     */
    public function decide(
        Listing $listing,
        Request $request,
        ApproveListing $approveAction,
        RejectListing $rejectAction
    ): JsonResponse {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === 'approved') {
            $updated = $approveAction->execute($listing, $request->user(), $validated['reason'] ?? null);
            $message = 'Listing approved and store publication eligibility re-evaluated.';
        } else {
            $updated = $rejectAction->execute($listing, $request->user(), $validated['reason']);
            $message = 'Listing rejected successfully.';
        }

        return response()->json([
            'data' => new ListingResource($updated),
            'message' => $message,
        ]);
    }

    /**
     * Make a batch moderation decision on multiple pending listings.
     */
    public function batchDecide(
        Request $request,
        ApproveListing $approveAction,
        RejectListing $rejectAction
    ): JsonResponse {
        $validated = $request->validate([
            'listing_ids' => ['required', 'array', 'min:1', 'max:200'],
            'listing_ids.*' => ['string'],
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ]);

        $listings = Listing::query()
            ->with(['variant.product', 'store.merchant'])
            ->whereIn('public_id', $validated['listing_ids'])
            ->get();

        $processed = [];
        $skipped = 0;

        foreach ($listings as $listing) {
            if ($listing->status !== ListingStatus::PendingReview) {
                $skipped++;

                continue;
            }

            if ($validated['decision'] === 'approved') {
                $approveAction->execute($listing, $request->user(), $validated['reason'] ?? null);
            } else {
                $rejectAction->execute($listing, $request->user(), (string) $validated['reason']);
            }

            $processed[] = $listing->public_id;
        }

        return response()->json([
            'data' => [
                'processed' => count($processed),
                'skipped' => $skipped,
                'listing_ids' => $processed,
            ],
            'message' => 'Batch listing moderation decision completed.',
        ]);
    }
}
