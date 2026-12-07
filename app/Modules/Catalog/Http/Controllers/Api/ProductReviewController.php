<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreProductReviewRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductReviewRequest;
use App\Modules\Catalog\Http\Resources\ProductReviewResource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Services\ProductReviewService;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function __construct(
        private readonly ProductReviewService $reviewService,
    ) {}

    public function publicIndex(Request $request, Product $product): JsonResponse
    {
        $summary = $this->reviewService->summarizeForProduct(
            $product,
            min((int) $request->input('per_page', 10), 50)
        );

        $paginator = $summary['reviews'];

        return response()->json([
            'data' => [
                'average_rating' => $summary['average_rating'],
                'total_reviews' => $summary['total_reviews'],
                'distribution' => $summary['distribution'],
                'reviews' => ProductReviewResource::collection($paginator->items()),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'message' => 'Product reviews retrieved successfully.',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $reviews = ProductReview::query()
            ->ownedBy($request->user())
            ->with(['product', 'store', 'user'])
            ->latest('id')
            ->paginate(min((int) $request->input('per_page', 15), 50));

        return response()->json([
            'data' => ProductReviewResource::collection($reviews->items()),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
            'message' => 'Customer reviews retrieved successfully.',
        ]);
    }

    public function store(StoreProductReviewRequest $request): JsonResponse
    {
        $orderItem = OrderItem::findOrFail($request->integer('order_item_id'));

        $review = $this->reviewService->submitReview(
            $request->user(),
            $orderItem,
            $request->safe()->only(['rating', 'title', 'comment'])
        );

        return response()->json([
            'data' => new ProductReviewResource($review),
            'message' => 'Product review submitted successfully.',
        ], 201);
    }

    public function update(UpdateProductReviewRequest $request, string $review): JsonResponse
    {
        $record = ProductReview::query()
            ->ownedBy($request->user())
            ->where('public_id', $review)
            ->firstOrFail();

        $updated = $this->reviewService->updateReview(
            $request->user(),
            $record,
            $request->safe()->only(['rating', 'title', 'comment'])
        );

        return response()->json([
            'data' => new ProductReviewResource($updated),
            'message' => 'Product review updated successfully.',
        ]);
    }

    public function destroy(Request $request, string $review): JsonResponse
    {
        $record = ProductReview::query()
            ->ownedBy($request->user())
            ->where('public_id', $review)
            ->firstOrFail();

        $this->reviewService->deleteReview($request->user(), $record);

        return response()->json([
            'data' => ['deleted' => true],
            'message' => 'Review deleted successfully.',
        ]);
    }
}
