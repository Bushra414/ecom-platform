<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreProductReviewRequest;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Services\ProductReviewService;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ProductReviewService $reviewService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $eligibleItems = $this->reviewService->getEligibleOrderItemsForUser($user);
        $reviews = ProductReview::query()
            ->ownedBy($user)
            ->with(['product.brand', 'store'])
            ->latest('id')
            ->paginate(10);

        return view('customer.reviews.index', compact('eligibleItems', 'reviews'));
    }

    public function store(StoreProductReviewRequest $request): RedirectResponse|JsonResponse
    {
        $orderItem = OrderItem::findOrFail($request->integer('order_item_id'));

        $review = $this->reviewService->submitReview(
            $request->user(),
            $orderItem,
            $request->safe()->only(['rating', 'title', 'comment'])
        );

        $message = app()->getLocale() === 'ar'
            ? 'شكراً لك! تم نشر تقييمك الموثق بنجاح.'
            : 'Thank you! Your verified review has been published.';

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'id' => $review->public_id,
                    'rating' => $review->rating,
                ],
                'message' => $message,
            ], 201);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, string $reviewPublicId): RedirectResponse
    {
        $review = ProductReview::query()
            ->ownedBy($request->user())
            ->where('public_id', $reviewPublicId)
            ->firstOrFail();

        $this->reviewService->deleteReview($request->user(), $review);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حذف التقييم بنجاح.'
            : 'Your review has been removed.');
    }
}
