<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\CatalogProposal;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\RefundRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkQueueController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'all');
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'oldest'); // oldest (SLA first) | newest
        $priority = $request->query('priority', 'all'); // all | high | normal

        $direction = $sort === 'newest' ? 'desc' : 'asc';
        $slaThreshold = now()->subHours(24);

        $merchantQuery = Merchant::query()
            ->where('verification_status', VerificationStatus::Pending)
            ->with(['members.user'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('display_name', 'like', "%{$search}%")
                    ->orWhere('legal_name', 'like', "%{$search}%");
            }))
            ->when($priority === 'high', fn ($q) => $q->where('created_at', '<=', $slaThreshold))
            ->when($priority === 'normal', fn ($q) => $q->where('created_at', '>', $slaThreshold))
            ->orderBy('created_at', $direction);

        $listingQuery = Listing::query()
            ->where('status', ListingStatus::PendingReview)
            ->with(['merchant', 'store', 'variant.product'])
            ->when($search !== '', fn ($q) => $q->whereHas('variant.product', function ($sub) use ($search): void {
                $sub->where('name_ar', 'like', "%{$search}%")->orWhere('name_en', 'like', "%{$search}%");
            }))
            ->when($priority === 'high', fn ($q) => $q->where('created_at', '<=', $slaThreshold))
            ->when($priority === 'normal', fn ($q) => $q->where('created_at', '>', $slaThreshold))
            ->orderBy('created_at', $direction);

        $proposalQuery = CatalogProposal::query()
            ->where('status', 'pending')
            ->with(['merchant', 'brand', 'category'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('suggested_gtin', 'like', "%{$search}%");
            }))
            ->when($priority === 'high', fn ($q) => $q->where('created_at', '<=', $slaThreshold))
            ->when($priority === 'normal', fn ($q) => $q->where('created_at', '>', $slaThreshold))
            ->orderBy('created_at', $direction);

        $refundQuery = RefundRequest::query()
            ->where('status', 'pending')
            ->with(['order', 'merchant', 'customer'])
            ->when($search !== '', fn ($q) => $q->where('reason', 'like', "%{$search}%")
                ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%")))
            ->when($priority === 'high', fn ($q) => $q->where('created_at', '<=', $slaThreshold))
            ->when($priority === 'normal', fn ($q) => $q->where('created_at', '>', $slaThreshold))
            ->orderBy('created_at', $direction);

        $pendingMerchants = $tab === 'kyc'
            ? $merchantQuery->paginate(15)->withQueryString()
            : $merchantQuery->take(10)->get();

        $pendingListings = $tab === 'listings'
            ? $listingQuery->paginate(15)->withQueryString()
            : $listingQuery->take(10)->get();

        $pendingProposals = $tab === 'proposals'
            ? $proposalQuery->paginate(15)->withQueryString()
            : $proposalQuery->take(10)->get();

        $pendingRefunds = $tab === 'refunds'
            ? $refundQuery->paginate(15)->withQueryString()
            : $refundQuery->take(10)->get();

        $kycCount = Merchant::where('verification_status', VerificationStatus::Pending)->count();
        $listingsCount = Listing::where('status', ListingStatus::PendingReview)->count();
        $proposalsCount = CatalogProposal::where('status', 'pending')->count();
        $refundsCount = RefundRequest::where('status', 'pending')->count();

        $counts = [
            'all' => $kycCount + $listingsCount + $proposalsCount + $refundsCount,
            'kyc' => $kycCount,
            'listings' => $listingsCount,
            'proposals' => $proposalsCount,
            'refunds' => $refundsCount,
        ];

        return view('admin.work-queue.index', compact(
            'tab',
            'search',
            'sort',
            'priority',
            'pendingMerchants',
            'pendingListings',
            'pendingProposals',
            'pendingRefunds',
            'counts'
        ));
    }
}
