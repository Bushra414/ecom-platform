<?php

namespace App\Modules\Negotiations\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Negotiations\Http\Requests\PostNegotiationMessageRequest;
use App\Modules\Negotiations\Http\Requests\SubmitNegotiationOfferRequest;
use App\Modules\Negotiations\Http\Resources\NegotiationResource;
use App\Modules\Negotiations\Services\NegotiationService;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantNegotiationController extends Controller
{
    use PaginationMeta;

    public function __construct(
        private readonly NegotiationService $negotiationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $merchant = $request->user()->activeMerchant();
        abort_if($merchant === null, 403, 'Active merchant membership required.');

        $negotiations = $this->negotiationService->listForMerchant(
            $merchant,
            $request->string('status', 'all')->toString(),
            min((int) $request->input('per_page', 20), 50)
        );

        return response()->json([
            'data' => NegotiationResource::collection($negotiations->items()),
            'meta' => $this->paginationMeta($negotiations),
            'message' => 'Merchant negotiations retrieved successfully.',
        ]);
    }

    public function show(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'merchant');
        $this->negotiationService->markMessagesRead($request->user(), 'merchant', $record);

        return response()->json([
            'data' => new NegotiationResource($record),
            'message' => 'Negotiation details retrieved successfully.',
        ]);
    }

    public function postMessage(PostNegotiationMessageRequest $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'merchant');
        $this->negotiationService->postMessage($request->user(), 'merchant', $record, $request->validated());
        $fresh = $this->negotiationService->loadForActor($record->public_id, $request->user(), 'merchant');

        return response()->json([
            'data' => new NegotiationResource($fresh),
            'message' => 'Reply sent successfully.',
        ], 201);
    }

    public function submitOffer(SubmitNegotiationOfferRequest $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'merchant');
        $updated = $this->negotiationService->submitOffer($request->user(), 'merchant', $record, $request->validated());

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Counter-offer submitted successfully.',
        ]);
    }

    public function accept(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'merchant');
        $updated = $this->negotiationService->acceptOffer($request->user(), 'merchant', $record);

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Customer offer accepted.',
        ]);
    }

    public function reject(Request $request, string $negotiation): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'merchant');
        $updated = $this->negotiationService->rejectOffer($request->user(), 'merchant', $record, $data['reason'] ?? null);

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Negotiation declined.',
        ]);
    }
}
