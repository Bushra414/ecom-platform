<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Merchants\Models\MerchantVerificationReview;
use App\Modules\Moderation\Actions\ApproveMerchantVerification;
use App\Modules\Moderation\Actions\RejectMerchantVerification;
use App\Notifications\MerchantVerificationDecided;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class MerchantVerificationController extends Controller
{
    /**
     * Display the merchant verification review queue.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $search = $request->query('search');

        $query = Merchant::query()
            ->with(['documents', 'users', 'categories', 'stores']);

        if ($status !== 'all') {
            $query->where('verification_status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search): void {
                $q->where('display_name', 'like', "%{$search}%")
                    ->orWhere('legal_name', 'like', "%{$search}%")
                    ->orWhereHas('users', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $merchants = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all' => Merchant::count(),
            'pending' => Merchant::where('verification_status', VerificationStatus::Pending)->count(),
            'needs_changes' => Merchant::where('verification_status', VerificationStatus::NeedsChanges)->count(),
            'approved' => Merchant::where('verification_status', VerificationStatus::Approved)->count(),
            'rejected' => Merchant::where('verification_status', VerificationStatus::Rejected)->count(),
        ];

        return view('admin.merchants.verification.index', compact('merchants', 'counts', 'status', 'search'));
    }

    /**
     * Show detailed review page for a specific merchant.
     */
    public function show(Merchant $merchant): View
    {
        $merchant->load([
            'documents.uploader',
            'documents.reviewer',
            'users',
            'categories',
            'verificationReviews.reviewer',
            'stores.market',
            'stores.location',
            'stores.storeType',
            'stores.governorate',
            'stores.city',
            'stores.categories',
        ]);

        return view('admin.merchants.verification.show', compact('merchant'));
    }

    /**
     * Submit an approval, rejection, or corrections flag for a specific onboarding stage.
     */
    public function flagStage(Merchant $merchant, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'string', 'in:stage1,stage2,stage3'],
            'decision' => ['required', 'string', 'in:approved,verified,rejected,needs_changes,ok,flag'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $stage = $validated['stage'];
        $rawDecision = $validated['decision'];

        $decision = match ($rawDecision) {
            'ok', 'verified' => 'approved',
            'flag' => 'needs_changes',
            default => $rawDecision,
        };

        $stageLabels = [
            'stage1' => 'Stage 1: Business Identity',
            'stage2' => 'Stage 2: Storefront & Location',
            'stage3' => 'Stage 3: Legal Documents',
        ];

        $notes = $validated['notes'] ?? null;
        $label = $stageLabels[$stage] ?? $stage;

        $defaultReason = ($decision === 'approved')
            ? "{$label} verified and approved by reviewer."
            : ($decision === 'needs_changes'
                ? "{$label} flagged: corrections or adjustments requested."
                : "{$label} rejected by reviewer.");

        MerchantVerificationReview::create([
            'merchant_id' => $merchant->id,
            'reviewer_id' => $request->user()?->id,
            'stage' => $stage,
            'decision' => $decision,
            'reason' => $notes ?: $defaultReason,
            'created_at' => now(),
        ]);

        $decisionText = match ($decision) {
            'approved' => 'verified',
            'needs_changes' => 'flagged for changes',
            'rejected' => 'rejected',
            default => $decision,
        };

        return localized_redirect('admin.merchants.verification.show', $merchant)
            ->with('success', "{$label} has been marked as {$decisionText}.");
    }

    /**
     * Submit an approval, rejection, or changes requested decision.
     */
    public function decide(
        Merchant $merchant,
        Request $request,
        ApproveMerchantVerification $approveAction,
        RejectMerchantVerification $rejectAction
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected,needs_changes'],
            'notes' => ['required_if:decision,rejected,needs_changes', 'nullable', 'string', 'max:1000'],
        ]);

        $decision = $validated['decision'];
        $notes = $validated['notes'] ?? null;
        $reviewer = $request->user();

        if ($decision === 'approved') {
            $approveAction->execute($merchant, $reviewer, $notes);
            $flashMessage = "Merchant \"{$merchant->display_name}\" has been successfully approved and verified.";
        } else {
            $needsChanges = ($decision === 'needs_changes');
            $rejectAction->execute($merchant, $reviewer, (string) $notes, $needsChanges);
            $flashMessage = $needsChanges
                ? "Requested document corrections for \"{$merchant->display_name}\"."
                : "Verification for \"{$merchant->display_name}\" has been rejected.";
        }

        // Send in-app database notification to merchant owner(s)
        $owners = $merchant->users()->wherePivot('role', 'owner')->get();
        if ($owners->isNotEmpty()) {
            Notification::send($owners, new MerchantVerificationDecided($merchant, $reviewer, $decision, $notes));
        }

        return localized_redirect('admin.merchants.verification.show', $merchant)
            ->with('success', $flashMessage);
    }
}
