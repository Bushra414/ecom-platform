<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Http\Resources\OrderItemResource;
use App\Modules\Orders\Http\Resources\RefundRequestResource;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Models\Store;
use App\Services\Images\ImageUploadService;
use App\Support\Traits\PaginationMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class MerchantDisputeController extends Controller
{
    use PaginationMeta;

    public function __construct(
        private readonly OrderFulfillmentService $fulfillmentService,
        private readonly ImageUploadService $imageUploadService,
    ) {}

    /**
     * List refund requests & disputes across all stores of a merchant business.
     */
    public function businessIndex(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $baseQuery = RefundRequest::query()->where('merchant_id', $merchant->id);

        return $this->buildIndexResponse($baseQuery, $request);
    }

    /**
     * List refund requests & disputes for a specific store.
     */
    public function storeIndex(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $baseQuery = RefundRequest::query()->whereHas('suborder', function (Builder $query) use ($store): void {
            $query->where('store_id', $store->id);
        });

        return $this->buildIndexResponse($baseQuery, $request);
    }

    /**
     * Show full refund request details including customer evidence and ordered items.
     */
    public function show(RefundRequest $refundRequest, Request $request): JsonResponse
    {
        $refundRequest->loadMissing([
            'merchant',
            'order.customer',
            'suborder.store',
            'suborder.items.listing',
        ]);

        $this->authorize('view', $refundRequest->merchant);

        return response()->json([
            'data' => $this->serializeDispute($refundRequest, $request, includeItems: true),
            'message' => 'Dispute details retrieved successfully.',
        ]);
    }

    /**
     * Submit merchant response (accept or contest) with optional evidence images (max 3).
     */
    public function respond(RefundRequest $refundRequest, Request $request): JsonResponse
    {
        $refundRequest->loadMissing(['merchant', 'suborder.store']);
        $this->authorize('update', $refundRequest->merchant);

        $validated = $request->validate([
            'response' => ['required', 'string', 'in:accepted,contested'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'restock_items' => ['nullable', 'boolean'],
            'merchant_evidence' => ['nullable', 'array', 'max:3'],
            'merchant_evidence.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $evidencePaths = [];
        $uploadedFiles = $request->file('merchant_evidence', []);
        if (is_array($uploadedFiles) && $uploadedFiles !== []) {
            $suborderRef = $refundRequest->suborder?->public_id ?? $refundRequest->public_id;
            foreach (array_slice($uploadedFiles, 0, 3) as $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $evidencePaths[] = $this->imageUploadService->upload($file, 'refunds', $suborderRef)['object_key'];
                }
            }
        }

        $updated = $this->fulfillmentService->respondToDispute(
            refundRequest: $refundRequest,
            response: $validated['response'],
            notes: $validated['notes'] ?? null,
            evidenceMedia: $evidencePaths !== [] ? $evidencePaths : null,
            actor: $request->user(),
            restockItems: $request->boolean('restock_items'),
            ipAddress: $request->ip(),
        );

        $updated->load([
            'merchant',
            'order.customer',
            'suborder.store',
            'suborder.items.listing',
        ]);

        return response()->json([
            'data' => $this->serializeDispute($updated, $request, includeItems: true),
            'message' => $validated['response'] === 'accepted'
                ? 'Refund request accepted.'
                : 'Dispute contested and submitted for review.',
        ]);
    }

    private function buildIndexResponse(Builder $baseQuery, Request $request): JsonResponse
    {
        $status = trim((string) $request->query('status', 'all'));

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'under_review' => (clone $baseQuery)->where('status', 'under_review')->count(),
            'resolved' => (clone $baseQuery)->whereIn('status', ['approved', 'refunded', 'rejected'])->count(),
        ];

        $query = (clone $baseQuery)->with([
            'order.customer',
            'suborder.store',
        ]);

        if ($status === 'resolved') {
            $query->whereIn('status', ['approved', 'refunded', 'rejected']);
        } elseif ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $paginator = $query->latest('id')->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => collect($paginator->items())
                ->map(fn (RefundRequest $refund): array => $this->serializeDispute($refund, $request, includeItems: false))
                ->values()
                ->all(),
            'counts' => $counts,
            'meta' => $this->paginationMeta($paginator),
            'message' => 'Disputes retrieved successfully.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDispute(RefundRequest $refundRequest, Request $request, bool $includeItems): array
    {
        $base = RefundRequestResource::make($refundRequest)->resolve($request);
        $customer = $refundRequest->order?->customer;
        $suborder = $refundRequest->suborder;
        $store = $suborder?->store;

        $payload = array_merge($base, [
            'order_number' => $refundRequest->order?->order_number,
            'suborder_number' => $suborder?->suborder_number,
            'suborder_status' => $suborder?->status,
            'store_id' => $store?->public_id,
            'store_name' => $store?->name,
            'can_respond' => in_array($refundRequest->merchant_response, [null, 'pending'], true)
                && ! in_array($refundRequest->status, ['approved', 'refunded', 'rejected'], true),
            'customer' => $customer ? [
                'name' => trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')),
                'phone' => $customer->phone,
            ] : null,
        ]);

        if ($includeItems && $suborder !== null && $suborder->relationLoaded('items')) {
            $payload['items'] = OrderItemResource::collection($suborder->items)->resolve($request);
        }

        return $payload;
    }
}
