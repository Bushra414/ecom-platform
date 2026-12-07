<?php

namespace App\Modules\Catalog\Services;

use App\Models\User;
use App\Modules\Catalog\Enums\ReviewStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ProductReviewService
{
    /**
     * Retrieve delivered/completed order items owned by the user that are eligible for a first review.
     *
     * @return Collection<int, OrderItem>
     */
    public function getEligibleOrderItemsForUser(User $user): Collection
    {
        $reviewedItemIds = ProductReview::query()
            ->ownedBy($user)
            ->pluck('order_item_id')
            ->all();

        return OrderItem::query()
            ->whereHas('suborder', function ($query) use ($user): void {
                $query->whereIn('status', ['delivered', 'completed'])
                    ->whereHas('order', fn ($orderQuery) => $orderQuery->where('customer_id', $user->id));
            })
            ->whereNotIn('id', $reviewedItemIds)
            ->with(['suborder.store.market', 'listing.variant.product.brand', 'variant.product.brand'])
            ->latest('id')
            ->get()
            ->filter(fn (OrderItem $item): bool => ($item->listing?->variant?->product_id ?? $item->variant?->product_id) !== null)
            ->values();
    }

    /**
     * Submit a verified-purchase product review for a delivered order item.
     *
     * @param  array{rating: int, title?: string|null, comment?: string|null}  $data
     */
    public function submitReview(User $user, OrderItem $orderItem, array $data): ProductReview
    {
        $orderItem->loadMissing(['suborder.order', 'listing.variant.product', 'variant.product']);

        $suborder = $orderItem->suborder;
        $order = $suborder?->order;

        abort_if($order === null || $order->customer_id !== $user->id, 404);

        if (! $suborder->isDelivered()) {
            throw ValidationException::withMessages([
                'order_item_id' => [app()->getLocale() === 'ar'
                    ? 'يمكن تقييم المنتج فقط بعد استلام الشحنة.'
                    : 'You can only review products after your shipment has been delivered.'],
            ]);
        }

        $alreadyReviewed = ProductReview::query()
            ->where('user_id', $user->id)
            ->where('order_item_id', $orderItem->id)
            ->exists();

        if ($alreadyReviewed) {
            throw ValidationException::withMessages([
                'order_item_id' => [app()->getLocale() === 'ar'
                    ? 'تم إرسال تقييمك لهذا الصنف من قبل.'
                    : 'You have already reviewed this purchased item.'],
            ]);
        }

        $product = $orderItem->listing?->variant?->product ?? $orderItem->variant?->product;

        if ($product === null) {
            throw ValidationException::withMessages([
                'order_item_id' => [app()->getLocale() === 'ar'
                    ? 'تعذر تحديد المنتج المرتبط بهذا الصنف.'
                    : 'Unable to link this order line item to a canonical product.'],
            ]);
        }

        return ProductReview::create([
            'product_id' => $product->id,
            'listing_id' => $orderItem->listing_id,
            'store_id' => $suborder->store_id,
            'suborder_id' => $suborder->id,
            'order_item_id' => $orderItem->id,
            'user_id' => $user->id,
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'] ?? null,
            'is_verified_purchase' => true,
            'status' => ReviewStatus::Published,
        ])->load(['product.brand', 'store', 'user']);
    }

    /**
     * Update a customer's own product review.
     *
     * @param  array{rating: int, title?: string|null, comment?: string|null}  $data
     */
    public function updateReview(User $user, ProductReview $review, array $data): ProductReview
    {
        abort_if($review->user_id !== $user->id, 404);

        $review->update([
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'] ?? null,
        ]);

        return $review->fresh(['product.brand', 'store', 'user']);
    }

    /**
     * Delete a customer's own product review.
     */
    public function deleteReview(User $user, ProductReview $review): void
    {
        abort_if($review->user_id !== $user->id, 404);

        $review->delete();
    }

    /**
     * Summarize published reviews and distribution for a canonical product page or API.
     *
     * @return array{average_rating: float, total_reviews: int, distribution: array<int, int>, reviews: LengthAwarePaginator}
     */
    public function summarizeForProduct(Product $product, int $perPage = 10): array
    {
        $baseQuery = ProductReview::query()
            ->where('product_id', $product->id)
            ->published();

        $totalReviews = (clone $baseQuery)->count();
        $avgRating = $totalReviews > 0 ? round((float) (clone $baseQuery)->avg('rating'), 1) : 0.0;

        $countsByStar = (clone $baseQuery)
            ->selectRaw('rating, COUNT(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating')
            ->all();

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $distribution[$star] = (int) ($countsByStar[$star] ?? 0);
        }

        $reviews = (clone $baseQuery)
            ->with(['user:id,public_id,first_name,last_name', 'store:id,public_id,name_ar,name_en,slug'])
            ->latest('id')
            ->paginate($perPage);

        return [
            'average_rating' => $avgRating,
            'total_reviews' => $totalReviews,
            'distribution' => $distribution,
            'reviews' => $reviews,
        ];
    }
}
