<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Negotiations\Services\NegotiationService;
use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CartItem;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const SESSION_TOKEN_KEY = 'cart_session_token';

    /**
     * Resolve or initialize the guest session token without exposing raw Laravel session IDs.
     */
    public function resolveSessionToken(?Request $request = null): string
    {
        $session = $request?->hasSession() ? $request->session() : session();

        $token = $session->get(self::SESSION_TOKEN_KEY);

        if (! is_string($token) || $token === '') {
            $token = (string) Str::ulid();
            $session->put(self::SESSION_TOKEN_KEY, $token);
        }

        return $token;
    }

    /**
     * Retrieve or create the active cart for a logged-in customer or guest session.
     */
    public function resolveCart(?User $user, ?string $sessionToken = null): Cart
    {
        $currency = (string) config('storefront.currency', 'EGP');

        if ($user !== null) {
            return Cart::firstOrCreate(
                ['user_id' => $user->id],
                ['currency' => $currency]
            );
        }

        $token = $sessionToken ?: $this->resolveSessionToken();
        $ttlDays = (int) config('storefront.cart_guest_ttl_days', 30);

        return Cart::firstOrCreate(
            [
                'user_id' => null,
                'session_token' => $token,
            ],
            [
                'currency' => $currency,
                'expires_at' => now()->addDays($ttlDays),
            ]
        );
    }

    /**
     * Merge any anonymous guest cart items into the authenticated customer's persistent cart.
     */
    public function mergeGuestCartIntoUser(User $user, ?string $guestSessionToken): ?Cart
    {
        if (empty($guestSessionToken)) {
            return null;
        }

        return DB::transaction(function () use ($user, $guestSessionToken): ?Cart {
            $guestCart = Cart::query()
                ->whereNull('user_id')
                ->where('session_token', $guestSessionToken)
                ->with('items.listing')
                ->first();

            if ($guestCart === null) {
                return null;
            }

            if ($guestCart->items->isEmpty()) {
                $guestCart->delete();

                return null;
            }

            $userCart = Cart::firstOrCreate(
                ['user_id' => $user->id],
                ['currency' => (string) config('storefront.currency', 'EGP')]
            );

            foreach ($guestCart->items as $guestItem) {
                $listing = $guestItem->listing;

                if ($listing === null || ! $this->isPurchasableListing($listing) || $listing->stock_quantity <= 0) {
                    continue;
                }

                $existingItemQuery = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('listing_id', $listing->id);

                if (! empty($guestItem->selected_color)) {
                    $existingItemQuery->where('selected_color', json_encode($guestItem->selected_color));
                } else {
                    $existingItemQuery->whereNull('selected_color');
                }

                $existingItem = $existingItemQuery->first();

                $combinedQty = ($existingItem?->quantity ?? 0) + $guestItem->quantity;
                $cappedQty = min($combinedQty, $listing->stock_quantity);

                if ($cappedQty <= 0) {
                    continue;
                }

                if ($existingItem !== null) {
                    $existingItem->update([
                        'quantity' => $cappedQty,
                        'unit_price_snapshot' => (float) $listing->effective_price,
                    ]);
                } else {
                    CartItem::create([
                        'cart_id' => $userCart->id,
                        'listing_id' => $listing->id,
                        'store_id' => $listing->store_id,
                        'quantity' => $cappedQty,
                        'unit_price_snapshot' => (float) $listing->effective_price,
                        'selected_color' => $guestItem->selected_color,
                    ]);
                }
            }

            $guestCart->delete();

            return $userCart->fresh('items');
        });
    }

    /**
     * Normalize selected_color payload from JSON string or array.
     *
     * @return array<string, mixed>|null
     */
    public function normalizeSelectedColor(mixed $selectedColor): ?array
    {
        if (is_string($selectedColor)) {
            $decoded = json_decode($selectedColor, true);

            return is_array($decoded) ? $decoded : null;
        }

        return is_array($selectedColor) ? $selectedColor : null;
    }

    /**
     * Validate that a color is chosen when the product has multiple color variants.
     *
     * @param  array<string, mixed>|null  $selectedColor
     *
     * @throws ValidationException
     */
    public function validateColorSelection(Listing $listing, ?array $selectedColor): void
    {
        if ($listing->variant?->product
            && $listing->variant->product->variants()->whereNotNull('color_hex')->count() > 1
            && empty($selectedColor['hex'])) {
            $msg = app()->getLocale() === 'ar'
                ? 'يرجى اختيار لون المنتج قبل الإضافة إلى السلة.'
                : 'Please select an available product color before adding to cart.';

            throw ValidationException::withMessages([
                'selected_color' => [$msg],
            ]);
        }
    }

    /**
     * Resolve the store listing matching the selected color variant, falling back to the original listing.
     *
     * @param  array<string, mixed>|null  $selectedColor
     */
    public function resolveColorVariantListing(Listing $listing, ?array $selectedColor): Listing
    {
        if (empty($selectedColor['hex']) || ! $listing->variant) {
            return $listing;
        }

        $hex = strtoupper(trim((string) $selectedColor['hex']));
        if (strtoupper($listing->variant->color_hex ?? '') === $hex) {
            return $listing;
        }

        $colorVariant = ProductVariant::query()
            ->where('product_id', $listing->variant->product_id)
            ->where('color_hex', $hex)
            ->first();

        if ($colorVariant !== null) {
            $colorListing = Listing::query()
                ->where('store_id', $listing->store_id)
                ->where('product_variant_id', $colorVariant->id)
                ->first();

            if ($colorListing !== null) {
                return $colorListing;
            }
        }

        return $listing;
    }

    public function isPurchasableListing(Listing $listing): bool
    {
        if ($listing->status !== ListingStatus::Active || $listing->visibility !== ListingVisibility::Public) {
            return false;
        }

        $listing->loadMissing('store');
        $store = $listing->store;

        return $store !== null
            && $store->status === StoreStatus::Active
            && $store->verification_status === StoreVerificationStatus::Verified;
    }

    /**
     * Validate, resolve color variant, add item to cart, and return updated cart summary.
     *
     * @return array<string, mixed>
     */
    public function addListingToCart(Cart $cart, string $listingPublicId, int $quantity = 1, mixed $rawSelectedColor = null): array
    {
        $listing = Listing::query()
            ->where('public_id', $listingPublicId)
            ->firstOrFail();

        $selectedColor = $this->normalizeSelectedColor($rawSelectedColor);
        $this->validateColorSelection($listing, $selectedColor);
        $listing = $this->resolveColorVariantListing($listing, $selectedColor);

        $this->addItem($cart, $listing, $quantity, $selectedColor);

        return $this->summarize($cart);
    }

    /**
     * Add or increment an active listing inside the customer's cart.
     */
    public function addItem(Cart $cart, Listing $listing, int $quantity = 1, ?array $selectedColor = null): CartItem
    {
        if (! $this->isPurchasableListing($listing)) {
            throw ValidationException::withMessages([
                'listing_id' => [app()->getLocale() === 'ar'
                    ? 'عذراً، هذا العرض غير متاح للشراء حالياً.'
                    : 'Sorry, this store offer is not currently active for purchase.'],
            ]);
        }

        if ($listing->stock_quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => [app()->getLocale() === 'ar'
                    ? 'نفذت الكمية المتاحة لهذا المنتج في المحل.'
                    : 'This item is currently out of stock at this store.'],
            ]);
        }

        return DB::transaction(function () use ($cart, $listing, $quantity, $selectedColor): CartItem {
            $listing = Listing::query()->whereKey($listing->id)->lockForUpdate()->firstOrFail();

            $candidates = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('listing_id', $listing->id)
                ->whereNull('negotiation_id')
                ->lockForUpdate()
                ->get();

            $normalizedTargetColor = ! empty($selectedColor) ? $selectedColor : null;
            $existing = $candidates->first(function (CartItem $item) use ($normalizedTargetColor): bool {
                $itemColor = ! empty($item->selected_color) ? $item->selected_color : null;

                return $itemColor == $normalizedTargetColor;
            });

            $targetQuantity = ($existing?->quantity ?? 0) + $quantity;

            if ($targetQuantity > $listing->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => [app()->getLocale() === 'ar'
                        ? "الكمية المطلوبة تتجاوز المخزون المتاح ({$listing->stock_quantity} قطعة)."
                        : "Requested quantity exceeds available store stock ({$listing->stock_quantity} available)."],
                ]);
            }

            if ($existing !== null) {
                $existing->update([
                    'quantity' => $targetQuantity,
                    'unit_price_snapshot' => (float) $listing->effective_price,
                ]);

                return $existing->fresh();
            }

            return CartItem::create([
                'cart_id' => $cart->id,
                'listing_id' => $listing->id,
                'store_id' => $listing->store_id,
                'quantity' => $targetQuantity,
                'unit_price_snapshot' => (float) $listing->effective_price,
                'selected_color' => $selectedColor,
            ]);
        });
    }

    /**
     * Update a cart line item's quantity (or remove it when quantity <= 0).
     */
    public function updateItemQuantity(Cart $cart, CartItem $item, int $quantity): ?CartItem
    {
        abort_if($item->cart_id !== $cart->id, 404);

        if ($quantity <= 0) {
            $item->delete();

            return null;
        }

        $listing = $item->listing()->with('store')->firstOrFail();

        if (! $this->isPurchasableListing($listing)) {
            throw ValidationException::withMessages([
                'quantity' => [app()->getLocale() === 'ar'
                    ? 'تم إيقاف هذا العرض مؤقتاً من قبل التاجر.'
                    : 'This store offer has been paused by the merchant.'],
            ]);
        }

        if ($quantity > $listing->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => [app()->getLocale() === 'ar'
                    ? "الحد الأقصى المتاح في المحل هو {$listing->stock_quantity} قطعة."
                    : "Only {$listing->stock_quantity} unit(s) currently available in store stock."],
            ]);
        }

        $item->update([
            'quantity' => $quantity,
            'negotiation_id' => null,
            'unit_price_snapshot' => (float) $listing->effective_price,
        ]);

        return $item->fresh();
    }

    /**
     * Add an accepted customer negotiation agreement to the shopping cart at the locked price.
     *
     * @return array<string, mixed>
     */
    public function addNegotiatedItem(User $user, Cart $cart, Negotiation $negotiation): array
    {
        return DB::transaction(function () use ($user, $cart, $negotiation): array {
            $lockedNegotiation = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $listing = Listing::query()->with(['store', 'discounts'])->whereKey($lockedNegotiation->listing_id)->lockForUpdate()->firstOrFail();

            if (! $this->isPurchasableListing($listing)) {
                throw ValidationException::withMessages([
                    'negotiation' => [app()->getLocale() === 'ar'
                        ? 'عذراً، هذا العرض لم يعد متاحاً للشراء.'
                        : 'Sorry, this store offer is not currently active for purchase.'],
                ]);
            }

            if ($listing->stock_quantity < $lockedNegotiation->quantity) {
                throw ValidationException::withMessages([
                    'negotiation' => [app()->getLocale() === 'ar'
                        ? "المخزون المتاح ({$listing->stock_quantity}) أقل من الكمية المتفق عليها ({$lockedNegotiation->quantity})."
                        : "Available store stock ({$listing->stock_quantity}) is below the agreed quantity ({$lockedNegotiation->quantity})."],
                ]);
            }

            app(NegotiationService::class)->validateAcceptedForCheckout(
                $lockedNegotiation,
                $user,
                $listing,
                $lockedNegotiation->quantity
            );

            CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('negotiation_id', $lockedNegotiation->id)
                ->delete();

            CartItem::create([
                'cart_id' => $cart->id,
                'listing_id' => $listing->id,
                'store_id' => $listing->store_id,
                'quantity' => $lockedNegotiation->quantity,
                'unit_price_snapshot' => round((float) $lockedNegotiation->accepted_unit_price, 2),
                'selected_color' => $lockedNegotiation->selected_color,
                'negotiation_id' => $lockedNegotiation->id,
            ]);

            return $this->summarize($cart);
        });
    }

    /**
     * Remove a specific item from the cart.
     */
    public function removeItem(Cart $cart, CartItem $item): void
    {
        abort_if($item->cart_id !== $cart->id, 404);

        $item->delete();
    }

    /**
     * Empty all items from the cart.
     */
    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    /**
     * Build a structured store-grouped cart summary with live stock & pricing checks.
     *
     * @return array{
     *     cart: Cart,
     *     cart_id: string,
     *     currency: string,
     *     item_count: int,
     *     unique_count: int,
     *     subtotal: float,
     *     has_blocking_issues: bool,
     *     stores: Collection<int, array<string, mixed>>
     * }
     */
    public function summarize(Cart $cart): array
    {
        $items = $cart->items()
            ->with([
                'listing.media',
                'listing.warranty',
                'listing.discounts',
                'listing.variant.product.brand',
                'store.market',
                'store.location',
                'negotiation',
            ])
            ->get();

        $hasBlockingIssues = false;
        $totalSubtotal = 0.0;
        $itemCount = 0;

        $groupedStores = $items->groupBy('store_id')->map(function (Collection $storeItems) use ($cart, &$hasBlockingIssues, &$totalSubtotal, &$itemCount): array {
            $firstItem = $storeItems->first();
            $store = $firstItem->store;
            $storeSubtotal = 0.0;
            $storeWeightKg = 0.0;

            $lineItems = $storeItems->map(function (CartItem $cartItem) use ($cart, &$hasBlockingIssues, &$storeSubtotal, &$storeWeightKg, &$totalSubtotal, &$itemCount): array {
                $listing = $cartItem->listing;
                $product = $listing?->variant?->product;
                $negotiation = $cartItem->negotiation;
                $pricingSource = 'catalog';
                $livePrice = $listing !== null ? (float) $listing->effective_price : (float) $cartItem->unit_price_snapshot;
                $snapshotPrice = (float) $cartItem->unit_price_snapshot;
                $unitWeightKg = $listing !== null ? $this->resolveUnitWeightKg($listing) : 0.500;
                $lineWeightKg = round($unitWeightKg * $cartItem->quantity, 3);
                $storeWeightKg += $lineWeightKg;

                $issueMessage = null;
                if ($cartItem->negotiation_id !== null) {
                    if ($negotiation === null || $listing === null) {
                        $issueMessage = app()->getLocale() === 'ar'
                            ? 'اتفاق التفاوض لم يعد متاحاً.'
                            : 'Negotiated agreement is no longer available.';
                        $hasBlockingIssues = true;
                    } else {
                        try {
                            app(NegotiationService::class)->validateAcceptedForCheckout(
                                $negotiation,
                                $cart->user ?? new User(['id' => $cart->user_id]),
                                $listing,
                                $cartItem->quantity
                            );
                            $livePrice = round((float) $negotiation->accepted_unit_price, 2);
                            $pricingSource = 'negotiated';
                        } catch (ValidationException $e) {
                            $issueMessage = collect($e->errors())->flatten()->first();
                            $hasBlockingIssues = true;
                        }
                    }
                }

                $priceChanged = abs($livePrice - $snapshotPrice) > 0.01;

                if ($issueMessage === null && ($listing === null || ! $this->isPurchasableListing($listing))) {
                    $issueMessage = app()->getLocale() === 'ar'
                        ? 'هذا العرض لم يعد متاحاً للشراء.'
                        : 'This offer is no longer active.';
                    $hasBlockingIssues = true;
                } elseif ($issueMessage === null && $listing->stock_quantity < $cartItem->quantity) {
                    $issueMessage = app()->getLocale() === 'ar'
                        ? "المخزون المتاح حالياً: {$listing->stock_quantity}."
                        : "Only {$listing->stock_quantity} left in stock.";
                    $hasBlockingIssues = true;
                }

                $lineTotal = round($livePrice * $cartItem->quantity, 2);
                $storeSubtotal += $lineTotal;
                $totalSubtotal += $lineTotal;
                $itemCount += $cartItem->quantity;

                return [
                    'cart_item' => $cartItem,
                    'listing' => $listing,
                    'product' => $product,
                    'selected_color' => $cartItem->selected_color,
                    'negotiation_id' => $cartItem->negotiation_id,
                    'negotiation_public_id' => $negotiation?->public_id,
                    'pricing_source' => $pricingSource,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $livePrice,
                    'snapshot_price' => $snapshotPrice,
                    'price_changed' => $priceChanged,
                    'line_total' => $lineTotal,
                    'unit_weight_kg' => $unitWeightKg,
                    'line_weight_kg' => $lineWeightKg,
                    'stock_available' => $listing?->stock_quantity ?? 0,
                    'has_issue' => $issueMessage !== null,
                    'issue_message' => $issueMessage,
                ];
            })->values();

            return [
                'store' => $store,
                'store_id' => $store?->public_id,
                'store_numeric_id' => $store?->id,
                'store_name_ar' => $store?->name_ar ?? 'متجر معتمد',
                'store_name_en' => $store?->name_en ?? $store?->name_ar ?? 'Verified Store',
                'market_name_ar' => $store?->market?->name_ar,
                'market_name_en' => $store?->market?->name_en,
                'has_coordinates' => $store?->location !== null
                    && $store->location->latitude !== null
                    && $store->location->longitude !== null,
                'subtotal' => round($storeSubtotal, 2),
                'estimated_weight_kg' => round($storeWeightKg, 3),
                'items' => $lineItems,
            ];
        })->values();

        $totalWeightKg = round((float) $groupedStores->sum('estimated_weight_kg'), 3);

        return [
            'cart' => $cart,
            'cart_id' => $cart->public_id,
            'currency' => $cart->currency ?? (string) config('storefront.currency', 'EGP'),
            'item_count' => $itemCount,
            'unique_count' => $items->count(),
            'subtotal' => round($totalSubtotal, 2),
            'estimated_weight_kg' => $totalWeightKg,
            'has_blocking_issues' => $hasBlockingIssues,
            'stores' => $groupedStores,
        ];
    }

    public function resolveUnitWeightKg(Listing $listing): float
    {
        $variantWeight = $listing->variant?->weight_kg;
        if ($variantWeight !== null && (float) $variantWeight > 0) {
            return round((float) $variantWeight, 3);
        }

        $productWeight = $listing->variant?->product?->weight_kg;
        if ($productWeight !== null && (float) $productWeight > 0) {
            return round((float) $productWeight, 3);
        }

        return (float) config('storefront.default_unit_weight_kg', 0.500);
    }
}
