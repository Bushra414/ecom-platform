<?php

namespace App\Modules\Negotiations\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Negotiations\Http\Requests\PostNegotiationMessageRequest;
use App\Modules\Negotiations\Http\Requests\StartNegotiationRequest;
use App\Modules\Negotiations\Http\Requests\SubmitNegotiationOfferRequest;
use App\Modules\Negotiations\Http\Resources\NegotiationResource;
use App\Modules\Negotiations\Services\NegotiationService;
use App\Modules\Orders\Http\Resources\CartResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CartService;
use App\Services\ProductImageResolver;
use App\Support\Traits\PaginationMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerNegotiationController extends Controller
{
    use PaginationMeta;

    public function __construct(
        private readonly NegotiationService $negotiationService,
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $negotiations = $this->negotiationService->listForCustomer(
            $request->user(),
            $request->string('status', 'all')->toString(),
            min((int) $request->input('per_page', 20), 50)
        );

        return response()->json([
            'data' => NegotiationResource::collection($negotiations->items()),
            'meta' => $this->paginationMeta($negotiations),
            'message' => 'Negotiations retrieved successfully.',
        ]);
    }

    public function store(StartNegotiationRequest $request): JsonResponse
    {
        $negotiation = $this->negotiationService->startForCustomer(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'data' => new NegotiationResource($negotiation),
            'message' => 'Negotiation conversation started.',
        ], 201);
    }

    public function show(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $this->negotiationService->markMessagesRead($request->user(), 'customer', $record);

        return response()->json([
            'data' => new NegotiationResource($record),
            'message' => 'Negotiation details retrieved successfully.',
        ]);
    }

    /**
     * Return attachable customer orders and active store listings for dragging into a thread.
     */
    public function attachables(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');

        $orders = Order::query()
            ->ownedBy($request->user())
            ->with(['suborders' => fn ($q) => $q->where('store_id', $record->store_id)])
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->public_id,
                'order_number' => $order->order_number,
                'total_amount' => (float) $order->total_amount,
                'status' => $order->status?->value ?? (string) $order->status,
                'store_suborder_id' => $order->suborders->first()?->public_id,
                'store_suborder_number' => $order->suborders->first()?->suborder_number,
            ]);

        $listings = Listing::query()
            ->where('store_id', $record->store_id)
            ->where('status', ListingStatus::Active)
            ->where('visibility', ListingVisibility::Public)
            ->with(['media', 'variant.product'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (Listing $listing): array => [
                'id' => $listing->public_id,
                'product_name_ar' => $listing->variant?->product?->name_ar,
                'product_name_en' => $listing->variant?->product?->name_en,
                'effective_price' => (float) $listing->effective_price,
                'stock_quantity' => $listing->stock_quantity,
                'image_url' => ProductImageResolver::resolve(
                    $listing->media?->first()?->object_key ?? $listing->variant?->product?->primary_image_key
                ),
            ]);

        return response()->json([
            'data' => [
                'orders' => $orders,
                'listings' => $listings,
            ],
            'message' => 'Attachable items retrieved successfully.',
        ]);
    }

    public function postMessage(PostNegotiationMessageRequest $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $message = $this->negotiationService->postMessage($request->user(), 'customer', $record, $request->validated());
        $fresh = $this->negotiationService->loadForActor($record->public_id, $request->user(), 'customer');

        return response()->json([
            'data' => new NegotiationResource($fresh),
            'latest_message_id' => $message->public_id,
            'message' => 'Message sent successfully.',
        ], 201);
    }

    public function submitOffer(SubmitNegotiationOfferRequest $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $updated = $this->negotiationService->submitOffer($request->user(), 'customer', $record, $request->validated());

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Offer submitted successfully.',
        ]);
    }

    public function accept(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $updated = $this->negotiationService->acceptOffer($request->user(), 'customer', $record);

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Negotiation offer accepted.',
        ]);
    }

    public function reject(Request $request, string $negotiation): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $updated = $this->negotiationService->rejectOffer($request->user(), 'customer', $record, $data['reason'] ?? null);

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Negotiation offer declined.',
        ]);
    }

    public function cancel(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $updated = $this->negotiationService->cancel($request->user(), $record);

        return response()->json([
            'data' => new NegotiationResource($updated),
            'message' => 'Negotiation cancelled.',
        ]);
    }

    public function addToCart(Request $request, string $negotiation): JsonResponse
    {
        $record = $this->negotiationService->loadForActor($negotiation, $request->user(), 'customer');
        $cart = $this->cartService->resolveCart($request->user());
        $summary = $this->cartService->addNegotiatedItem($request->user(), $cart, $record);

        return response()->json([
            'data' => new CartResource($summary),
            'message' => 'Negotiated deal added to your cart.',
        ]);
    }
}
