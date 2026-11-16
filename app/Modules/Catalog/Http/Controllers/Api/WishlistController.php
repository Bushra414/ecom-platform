<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\ToggleWishlistRequest;
use App\Modules\Catalog\Http\Resources\WishlistItemResource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\WishlistService;
use App\Modules\Listings\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(
        private readonly WishlistService $wishlistService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->wishlistService->listForUser(
            $request->user(),
            min((int) $request->input('per_page', 15), 50)
        );

        return response()->json([
            'data' => WishlistItemResource::collection($items->items()),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
            'message' => 'Wishlist retrieved successfully.',
        ]);
    }

    public function toggle(ToggleWishlistRequest $request): JsonResponse
    {
        $product = Product::query()
            ->where('public_id', $request->string('product_id')->toString())
            ->firstOrFail();

        $listing = $request->filled('listing_id')
            ? Listing::query()->where('public_id', $request->string('listing_id')->toString())->first()
            : null;

        $result = $this->wishlistService->toggle($request->user(), $product, $listing);

        return response()->json([
            'data' => [
                'saved' => $result['saved'],
                'count' => $result['count'],
            ],
            'message' => $result['saved']
                ? 'Product saved to wishlist.'
                : 'Product removed from wishlist.',
        ]);
    }
}
