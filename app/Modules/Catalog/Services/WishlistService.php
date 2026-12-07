<?php

namespace App\Modules\Catalog\Services;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WishlistService
{
    /**
     * Toggle a product in the customer's wishlist.
     *
     * @return array{saved: bool, count: int, wishlist: ?Wishlist}
     */
    public function toggle(User $user, Product $product, ?Listing $listing = null): array
    {
        $existing = Wishlist::query()
            ->ownedBy($user)
            ->where('product_id', $product->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return [
                'saved' => false,
                'count' => Wishlist::query()->ownedBy($user)->count(),
                'wishlist' => null,
            ];
        }

        $wishlist = Wishlist::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'listing_id' => $listing?->id,
        ]);

        return [
            'saved' => true,
            'count' => Wishlist::query()->ownedBy($user)->count(),
            'wishlist' => $wishlist->load('product.brand'),
        ];
    }

    /**
     * List paginated wishlist items enriched with lowest active live offer per product.
     */
    public function listForUser(User $user, int $perPage = 12): LengthAwarePaginator
    {
        $paginator = Wishlist::query()
            ->ownedBy($user)
            ->with([
                'product.brand',
                'product.primaryCategory',
                'listing.store.market',
                'listing.media',
            ])
            ->latest('id')
            ->paginate($perPage);

        $productIds = collect($paginator->items())->pluck('product_id')->unique()->filter()->values();

        if ($productIds->isNotEmpty()) {
            $activeOffersByProduct = Listing::query()
                ->where('status', ListingStatus::Active)
                ->where('stock_quantity', '>', 0)
                ->whereHas('variant', fn ($q) => $q->whereIn('product_id', $productIds))
                ->with(['variant', 'store.market', 'media', 'discounts'])
                ->orderBy('price')
                ->get()
                ->groupBy(fn (Listing $l): int => (int) $l->variant?->product_id);

            foreach ($paginator->items() as $wishlistItem) {
                $offers = $activeOffersByProduct->get($wishlistItem->product_id, collect());
                $wishlistItem->setAttribute('best_active_listing', $offers->first());
                $wishlistItem->setAttribute('active_offers_count', $offers->count());
            }
        }

        return $paginator;
    }
}
