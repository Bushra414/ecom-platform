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

        $pendingMerchants = Merchant::query()
            ->where('verification_status', VerificationStatus::Pending)
            ->with(['members.user'])
            ->latest()
            ->take(20)
            ->get();

        $pendingListings = Listing::query()
            ->where('status', ListingStatus::PendingReview)
            ->with(['merchant', 'store', 'variant.product'])
            ->latest()
            ->take(20)
            ->get();

        $pendingProposals = CatalogProposal::query()
            ->where('status', 'pending')
            ->with(['merchant', 'brand', 'category'])
            ->latest()
            ->take(20)
            ->get();

        $pendingRefunds = RefundRequest::query()
            ->where('status', 'pending')
            ->with(['order', 'merchant', 'customer'])
            ->latest()
            ->take(20)
            ->get();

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
            'pendingMerchants',
            'pendingListings',
            'pendingProposals',
            'pendingRefunds',
            'counts'
        ));
    }
}
