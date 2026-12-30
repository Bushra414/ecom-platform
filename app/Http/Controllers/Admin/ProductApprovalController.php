<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\BulkProductImport;
use App\Modules\Catalog\Models\BulkProductImportRow;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Actions\ApproveListing;
use App\Modules\Moderation\Actions\RejectListing;
use App\Modules\Stores\Models\Store;
use App\Notifications\ListingModerationDecided;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class ProductApprovalController extends Controller
{
    /**
     * Display the product & listing moderation queue.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        $search = $request->query('search');
        $storeId = $request->query('store_id');
        $perPage = in_array((int) $request->query('per_page', 15), [15, 50, 100], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $query = Listing::query()
            ->with([
                'variant.product.brand',
                'variant.product.primaryCategory',
                'store.market',
                'media',
            ]);

        if ($status !== 'all') {
            $mappedStatus = match ($status) {
                'pending', 'pending_review' => ListingStatus::PendingReview,
                'active' => ListingStatus::Active,
                'rejected' => ListingStatus::Rejected,
                'draft' => ListingStatus::Draft,
                'paused' => ListingStatus::Paused,
                'archived' => ListingStatus::Archived,
                default => ListingStatus::PendingReview,
            };
            $query->where('status', $mappedStatus);
        }

        if ($storeId !== null && $storeId !== '') {
            $query->whereHas('store', fn ($sq) => $sq->where('public_id', $storeId));
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('seller_sku', 'like', "%{$search}%")
                    ->orWhere('public_id', 'like', "%{$search}%")
                    ->orWhereHas('store', function ($sq) use ($search): void {
                        $sq->where(function ($subQ) use ($search): void {
                            $subQ->where('name_ar', 'like', "%{$search}%")
                                ->orWhere('name_en', 'like', "%{$search}%");
                        });
                    })
                    ->orWhereHas('variant.product', function ($pq) use ($search): void {
                        $pq->where('name_ar', 'like', "%{$search}%")
                            ->orWhere('name_en', 'like', "%{$search}%")
                            ->orWhere('model', 'like', "%{$search}%");
                    });
            });
        }

        $listings = $query->latest()->paginate($perPage)->withQueryString();

        $listingIds = $listings->getCollection()->pluck('id')->all();
        $batchMap = [];
        if (! empty($listingIds)) {
            $batchRows = BulkProductImportRow::query()
                ->with('import:id,public_id,original_filename')
                ->whereIn('result_listing_id', $listingIds)
                ->get(['result_listing_id', 'bulk_product_import_id']);
            foreach ($batchRows as $row) {
                if ($row->import && $row->result_listing_id) {
                    $batchMap[$row->result_listing_id] = $row->import;
                }
            }
        }

        $stores = Store::query()
            ->whereHas('listings')
            ->orderBy('name_en')
            ->get(['id', 'public_id', 'name_en', 'name_ar']);

        $counts = [
            'all' => Listing::count(),
            'pending' => Listing::where('status', ListingStatus::PendingReview)->count(),
            'active' => Listing::where('status', ListingStatus::Active)->count(),
            'rejected' => Listing::where('status', ListingStatus::Rejected)->count(),
        ];

        return view('admin.products.approval.index', compact(
            'listings',
            'counts',
            'status',
            'search',
            'storeId',
            'perPage',
            'stores',
            'batchMap'
        ));
    }

    /**
     * Show detailed review page for a specific listing and its product.
     */
    public function show(Listing $listing): View
    {
        $listing->load([
            'variant.product.brand',
            'variant.product.primaryCategory',
            'store.merchant.users',
            'store.market',
            'media',
            'warranty',
            'statusHistory.actor',
        ]);

        return view('admin.products.approval.show', compact('listing'));
    }

    /**
     * Submit an approval or rejection decision for a listing.
     */
    public function decide(
        Listing $listing,
        Request $request,
        ApproveListing $approveAction,
        RejectListing $rejectAction
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ]);

        $decision = $validated['decision'];
        $reason = $validated['reason'] ?? null;
        $reviewer = $request->user();

        if ($decision === 'approved') {
            $approveAction->execute($listing, $reviewer, $reason);
            $productName = $listing->variant?->product?->name_en ?? $listing->seller_sku;
            $flashMessage = "Listing \"{$productName}\" has been successfully approved and published.";
        } else {
            $rejectAction->execute($listing, $reviewer, (string) $reason);
            $productName = $listing->variant?->product?->name_en ?? $listing->seller_sku;
            $flashMessage = "Listing \"{$productName}\" has been rejected.";
        }

        // Send in-app database notification to merchant owner(s)
        $owners = $listing->merchant?->users()->wherePivot('role', 'owner')->get();
        if ($owners && $owners->isNotEmpty()) {
            Notification::send($owners, new ListingModerationDecided($listing, $reviewer, $decision, $reason));
        }

        return localized_redirect('admin.products.approval.show', $listing)
            ->with('success', $flashMessage);
    }

    /**
     * Approve or reject multiple selected listings from the moderation queue.
     */
    public function batchDecide(
        Request $request,
        ApproveListing $approveAction,
        RejectListing $rejectAction
    ): RedirectResponse {
        $validated = $request->validate([
            'listing_ids' => ['required', 'array', 'min:1', 'max:200'],
            'listing_ids.*' => ['string'],
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ]);

        $listings = Listing::query()
            ->with(['variant.product', 'merchant', 'store'])
            ->whereIn('public_id', $validated['listing_ids'])
            ->get();

        $result = $this->applyBatchDecision(
            $listings,
            $request->user(),
            $validated['decision'],
            $validated['reason'] ?? null,
            $approveAction,
            $rejectAction
        );

        $verb = $validated['decision'] === 'approved' ? 'Approved' : 'Rejected';
        $message = "{$verb} {$result['processed']} listing(s)".($result['skipped'] > 0 ? " ({$result['skipped']} skipped as no longer pending)." : '.');

        return localized_redirect('admin.products.approval.index')
            ->with('success', $message);
    }

    /**
     * View all listings generated by a single merchant bulk upload batch.
     */
    public function batchShow(BulkProductImport $import): View
    {
        $import->load(['merchant', 'store.market', 'user']);

        $listingIds = $import->rows()
            ->whereNotNull('result_listing_id')
            ->pluck('result_listing_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $listings = empty($listingIds)
            ? collect()
            : Listing::query()
                ->with([
                    'variant.product.brand',
                    'variant.product.primaryCategory',
                    'media',
                    'warranty',
                ])
                ->whereIn('id', $listingIds)
                ->latest()
                ->get();

        $counts = [
            'total' => $listings->count(),
            'pending' => $listings->where('status', ListingStatus::PendingReview)->count(),
            'active' => $listings->where('status', ListingStatus::Active)->count(),
            'rejected' => $listings->where('status', ListingStatus::Rejected)->count(),
        ];

        return view('admin.products.approval.batch', compact('import', 'listings', 'counts'));
    }

    /**
     * Approve or reject all pending (or selected) listings from a bulk upload batch.
     */
    public function batchImportDecide(
        BulkProductImport $import,
        Request $request,
        ApproveListing $approveAction,
        RejectListing $rejectAction
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
            'listing_ids' => ['nullable', 'array'],
            'listing_ids.*' => ['string'],
        ]);

        $batchListingIds = $import->rows()
            ->whereNotNull('result_listing_id')
            ->pluck('result_listing_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $query = Listing::query()
            ->with(['variant.product', 'merchant', 'store'])
            ->whereIn('id', $batchListingIds);

        if (! empty($validated['listing_ids'])) {
            $query->whereIn('public_id', $validated['listing_ids']);
        }

        $result = $this->applyBatchDecision(
            $query->get(),
            $request->user(),
            $validated['decision'],
            $validated['reason'] ?? null,
            $approveAction,
            $rejectAction
        );

        $verb = $validated['decision'] === 'approved' ? 'Approved' : 'Rejected';
        $message = "{$verb} {$result['processed']} listing(s) in batch".($result['skipped'] > 0 ? " ({$result['skipped']} skipped as no longer pending)." : '.');

        return localized_redirect('admin.products.approval.batches.show', $import)
            ->with('success', $message);
    }

    /**
     * @param  Collection<int, Listing>  $listings
     * @return array{processed: int, skipped: int, processed_ids: array<int, string>}
     */
    private function applyBatchDecision(
        Collection $listings,
        User $reviewer,
        string $decision,
        ?string $reason,
        ApproveListing $approveAction,
        RejectListing $rejectAction
    ): array {
        $processed = 0;
        $skipped = 0;
        $processedIds = [];

        foreach ($listings as $listing) {
            if ($listing->status !== ListingStatus::PendingReview) {
                $skipped++;

                continue;
            }

            if ($decision === 'approved') {
                $approveAction->execute($listing, $reviewer, $reason);
            } else {
                $rejectAction->execute($listing, $reviewer, (string) $reason);
            }

            $owners = $listing->merchant?->users()->wherePivot('role', 'owner')->get();
            if ($owners && $owners->isNotEmpty()) {
                Notification::send($owners, new ListingModerationDecided($listing, $reviewer, $decision, $reason));
            }

            $processed++;
            $processedIds[] = $listing->public_id;
        }

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'processed_ids' => $processedIds,
        ];
    }
}
