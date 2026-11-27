<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Actions\ApproveListing;
use App\Modules\Moderation\Actions\RejectListing;
use App\Notifications\ListingModerationDecided;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class ProductApprovalController extends Controller
{
    /**
     * Display the product & listing moderation queue.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $search = $request->query('search');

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

        $listings = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all' => Listing::count(),
            'pending' => Listing::where('status', ListingStatus::PendingReview)->count(),
            'active' => Listing::where('status', ListingStatus::Active)->count(),
            'rejected' => Listing::where('status', ListingStatus::Rejected)->count(),
        ];

        return view('admin.products.approval.index', compact('listings', 'counts', 'status', 'search'));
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
}
