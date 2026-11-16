<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Http\Requests\AddCartItemRequest;
use App\Modules\Orders\Http\Requests\UpdateCartItemRequest;
use App\Modules\Orders\Http\Resources\CartResource;
use App\Modules\Orders\Models\CartItem;
use App\Modules\Orders\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request->user());
        $summary = $this->cartService->summarize($cart);

        return response()->json([
            'data' => new CartResource($summary),
            'message' => 'Cart retrieved successfully.',
        ]);
    }

    public function storeItem(AddCartItemRequest $request): JsonResponse
    {
        $listing = Listing::query()
            ->where('public_id', $request->string('listing_id')->toString())
            ->firstOrFail();

        $cart = $this->cartService->resolveCart($request->user());
        $this->cartService->addItem($cart, $listing, $request->integer('quantity', 1));
        $summary = $this->cartService->summarize($cart);

        return response()->json([
            'data' => new CartResource($summary),
            'message' => 'Item added to cart successfully.',
        ], 201);
    }

    public function updateItem(UpdateCartItemRequest $request, string $cartItem): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request->user());
        $item = CartItem::query()
            ->where('cart_id', $cart->id)
            ->findOrFail(ctype_digit($cartItem) ? (int) $cartItem : 0);

        $this->cartService->updateItemQuantity($cart, $item, $request->integer('quantity'));
        $summary = $this->cartService->summarize($cart);

        return response()->json([
            'data' => new CartResource($summary),
            'message' => 'Cart updated successfully.',
        ]);
    }

    public function destroyItem(Request $request, string $cartItem): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request->user());
        $item = CartItem::query()
            ->where('cart_id', $cart->id)
            ->findOrFail(ctype_digit($cartItem) ? (int) $cartItem : 0);

        $this->cartService->removeItem($cart, $item);
        $summary = $this->cartService->summarize($cart);

        return response()->json([
            'data' => new CartResource($summary),
            'message' => 'Cart item removed successfully.',
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cartService->resolveCart($request->user());
        $this->cartService->clear($cart);
        $summary = $this->cartService->summarize($cart);

        return response()->json([
            'data' => new CartResource($summary),
            'message' => 'Cart cleared successfully.',
        ]);
    }
}
