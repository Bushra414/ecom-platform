<?php

namespace App\Modules\Merchants\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Actions\SubmitVerification;
use App\Modules\Merchants\Http\Requests\SubmitVerificationRequest;
use App\Modules\Merchants\Http\Resources\MerchantDocumentResource;
use App\Modules\Merchants\Http\Resources\MerchantResource;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantVerificationController extends Controller
{
    /**
     * Get merchant verification status and uploaded documents list.
     */
    public function status(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $merchant->load(['documents', 'verificationReviews.reviewer']);

        return response()->json([
            'data' => [
                'verification_status' => $merchant->verification_status->value,
                'documents' => MerchantDocumentResource::collection($merchant->documents),
                'reviews' => $merchant->verificationReviews->map(fn ($r) => [
                    'decision' => $r->decision,
                    'reason' => $r->reason,
                    'reviewed_at' => $r->created_at?->toIso8601String(),
                ]),
            ],
            'message' => 'Verification status retrieved successfully.',
        ]);
    }

    /**
     * Submit verification documents.
     */
    public function submit(
        Merchant $merchant,
        SubmitVerificationRequest $request,
        SubmitVerification $action
    ): JsonResponse {
        $this->authorize('uploadDocuments', $merchant);

        $documents = [];
        foreach ($request->file('documents') as $index => $docItem) {
            $type = $request->input("documents.{$index}.document_type");
            $documents[] = [
                'file' => $docItem['file'],
                'document_type' => $type,
            ];
        }

        $updated = $action->execute($merchant, $request->user(), $documents);

        return response()->json([
            'data' => new MerchantResource($updated),
            'message' => 'Verification documents submitted successfully for review.',
        ]);
    }
}
