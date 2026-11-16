<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Http\Requests\AddCartItemRequest;
use App\Modules\Orders\Http\Requests\UpdateCartItemRequest;
use App\Modules\Orders\Models\CartItem;
use App\Modules\Orders\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request): View
    {
        $cart = $this->cartService->resolveCart(
            $request->user(),
            $this->cartService->resolveSessionToken($request)
        );

        $cartSummary = $this->cartService->summarize($cart);

        return view('store.checkout.cart', compact('cartSummary'));
    }

    public function store(AddCartItemRequest $request): RedirectResponse|JsonResponse
    {
        $listing = Listing::query()
            ->where('public_id', $request->string('listing_id')->toString())
            ->firstOrFail();

        $cart = $this->cartService->resolveCart(
            $request->user(),
            $this->cartService->resolveSessionToken($request)
        );

        $this->cartService->addItem($cart, $listing, $request->integer('quantity', 1));
        $summary = $this->cartService->summarize($cart);

        $message = app()->getLocale() === 'ar'
            ? 'تمت إضافة المنتج إلى سلة التسوق بنجاح.'
            : 'Item added to your shopping cart.';

        if ($request->boolean('redirect_to_checkout')) {
            return localized_redirect('checkout.index')->with('success', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'count' => $summary['item_count'],
                    'subtotal' => $summary['subtotal'],
                    'subtotal_formatted' => 'EGP '.number_format($summary['subtotal'], 2),
                ],
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        $cart = $this->cartService->resolveCart(
            $request->user(),
            $this->cartService->resolveSessionToken($request)
        );

        $this->cartService->updateItemQuantity($cart, $cartItem, $request->integer('quantity'));
        $summary = $this->cartService->summarize($cart);

        $message = app()->getLocale() === 'ar'
            ? 'تم تحديث كمية الصنف في السلة.'
            : 'Cart item quantity updated.';

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'count' => $summary['item_count'],
                    'subtotal' => $summary['subtotal'],
                    'subtotal_formatted' => 'EGP '.number_format($summary['subtotal'], 2),
                ],
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse|JsonResponse
    {
        $cart = $this->cartService->resolveCart(
            $request->user(),
            $this->cartService->resolveSessionToken($request)
        );

        $this->cartService->removeItem($cart, $cartItem);
        $summary = $this->cartService->summarize($cart);

        $message = app()->getLocale() === 'ar'
            ? 'تم حذف الصنف من سلة التسوق.'
            : 'Item removed from cart.';

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'count' => $summary['item_count'],
                    'subtotal' => $summary['subtotal'],
                    'subtotal_formatted' => 'EGP '.number_format($summary['subtotal'], 2),
                ],
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function clear(Request $request): RedirectResponse|JsonResponse
    {
        $cart = $this->cartService->resolveCart(
            $request->user(),
            $this->cartService->resolveSessionToken($request)
        );

        $this->cartService->clear($cart);

        $message = app()->getLocale() === 'ar'
            ? 'تم تفريغ سلة التسوق.'
            : 'Shopping cart cleared.';

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'count' => 0,
                    'subtotal' => 0.0,
                    'subtotal_formatted' => 'EGP 0.00',
                ],
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
