<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductVariant;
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

        $selectedColor = $request->input('selected_color');
        if (is_string($selectedColor)) {
            $decoded = json_decode($selectedColor, true);
            $selectedColor = is_array($decoded) ? $decoded : null;
        }

        // Validate color selection if product has multiple color variants
        if ($listing->variant?->product && $listing->variant->product->variants()->whereNotNull('color_hex')->count() > 1 && empty($selectedColor['hex'])) {
            return response()->json([
                'message' => 'Please select an available product color before adding to cart.',
            ], 422);
        }

        // Ensure the listing matches the specific color variant for this store
        if (! empty($selectedColor['hex']) && $listing->variant) {
            $hex = strtoupper(trim((string) $selectedColor['hex']));
            if (strtoupper($listing->variant->color_hex ?? '') !== $hex) {
                $colorVariant = ProductVariant::where('product_id', $listing->variant->product_id)
                    ->where('color_hex', $hex)
                    ->first();
                if ($colorVariant) {
                    $colorListing = Listing::where('store_id', $listing->store_id)
                        ->where('product_variant_id', $colorVariant->id)
                        ->first();
                    if ($colorListing) {
                        $listing = $colorListing;
                    }
                }
            }
        }

        $cart = $this->cartService->resolveCart($request->user());
        $this->cartService->addItem($cart, $listing, $request->integer('quantity', 1), $selectedColor);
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
