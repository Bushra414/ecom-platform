<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\ToggleWishlistRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Wishlist;
use App\Modules\Catalog\Services\WishlistService;
use App\Modules\Listings\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(
        private readonly WishlistService $wishlistService,
    ) {}

    public function index(Request $request): View
    {
        $wishlistItems = $this->wishlistService->listForUser($request->user(), 12);

        return view('customer.wishlist.index', compact('wishlistItems'));
    }

    public function toggle(ToggleWishlistRequest $request): RedirectResponse|JsonResponse
    {
        $product = Product::query()
            ->where('public_id', $request->string('product_id')->toString())
            ->firstOrFail();

        $listing = $request->filled('listing_id')
            ? Listing::query()->where('public_id', $request->string('listing_id')->toString())->first()
            : null;

        $result = $this->wishlistService->toggle($request->user(), $product, $listing);

        $message = $result['saved']
            ? (app()->getLocale() === 'ar' ? 'تمت إضافة المنتج إلى قائمة الرغبات.' : 'Product saved to your wishlist.')
            : (app()->getLocale() === 'ar' ? 'تمت إزالة المنتج من قائمة الرغبات.' : 'Product removed from your wishlist.');

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'saved' => $result['saved'],
                    'count' => $result['count'],
                ],
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, string $wishlist): RedirectResponse
    {
        $record = Wishlist::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($wishlist) ? (int) $wishlist : 0);

        $record->delete();

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تمت إزالة المنتج من قائمة الرغبات.'
            : 'Removed from your wishlist.');
    }
}
