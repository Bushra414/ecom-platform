<?php

namespace App\Modules\Moderation\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Http\Resources\MerchantResource;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Moderation\Actions\ApproveMerchantVerification;
use App\Modules\Moderation\Actions\RejectMerchantVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerificationDecisionController extends Controller
{
    /**
     * List merchants awaiting verification review.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status', VerificationStatus::Pending->value);

        $merchants = Merchant::query()
            ->with(['documents', 'members.user', 'categories'])
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => MerchantResource::collection($merchants->items()),
            'meta' => [
                'current_page' => $merchants->currentPage(),
                'last_page' => $merchants->lastPage(),
                'per_page' => $merchants->perPage(),
                'total' => $merchants->total(),
            ],
            'message' => 'Verification review queue retrieved successfully.',
        ]);
    }

    /**
     * Make a verification decision (approve, reject, or request changes).
     */
    public function decide(
        Merchant $merchant,
        Request $request,
        ApproveMerchantVerification $approveAction,
        RejectMerchantVerification $rejectAction
    ): JsonResponse {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected,needs_changes'],
            'reason' => ['required_if:decision,rejected,needs_changes', 'nullable', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === 'approved') {
            $updated = $approveAction->execute($merchant, $request->user(), $validated['reason'] ?? null);
            $message = 'Merchant verification approved successfully.';
        } else {
            $needsChanges = ($validated['decision'] === 'needs_changes');
            $updated = $rejectAction->execute($merchant, $request->user(), $validated['reason'], $needsChanges);
            $message = $needsChanges
                ? 'Merchant requested to submit document corrections.'
                : 'Merchant verification rejected.';
        }

        return response()->json([
            'data' => new MerchantResource($updated),
            'message' => $message,
        ]);
    }
}
