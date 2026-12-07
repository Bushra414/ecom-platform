<?php

namespace App\Modules\Stores\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Actions\SaveStoreHours;
use App\Modules\Stores\Actions\SaveStoreLocation;
use App\Modules\Stores\Actions\UpdateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Data\UpdateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Http\Requests\CreateStoreRequest;
use App\Modules\Stores\Http\Requests\SaveStoreHoursRequest;
use App\Modules\Stores\Http\Requests\SaveStoreLocationRequest;
use App\Modules\Stores\Http\Requests\UpdateStoreRequest;
use App\Modules\Stores\Http\Resources\StoreResource;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Services\EvaluateStorePublicationEligibility;
use App\Services\ProductImageResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    /**
     * List stores belonging to a merchant.
     */
    public function index(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $stores = $merchant->stores()
            ->with(['market', 'location', 'categories'])
            ->latest()
            ->get();

        return response()->json([
            'data' => StoreResource::collection($stores),
            'message' => 'Stores retrieved successfully.',
        ]);
    }

    /**
     * Create a new store for a merchant.
     */
    public function store(Merchant $merchant, CreateStoreRequest $request, CreateStore $action): JsonResponse
    {
        $this->authorize('manageStores', $merchant);

        if ($merchant->stores()->exists() && ! $merchant->canCreateAdditionalStore()) {
            return response()->json([
                'message' => 'Merchant is not eligible to create additional stores.',
            ], 403);
        }

        $store = $action->execute($merchant, CreateStoreData::fromRequest($request));

        return response()->json([
            'data' => new StoreResource($store),
            'message' => 'Store created successfully.',
        ], 201);
    }

    /**
     * Show store details.
     */
    public function show(Store $store, Request $request): JsonResponse
    {
        $this->authorize('view', $store);

        $store->load(['merchant', 'market', 'location', 'hours', 'categories']);

        return response()->json([
            'data' => new StoreResource($store),
            'message' => 'Store details retrieved successfully.',
        ]);
    }

    /**
     * Update store profile.
     */
    public function update(Store $store, UpdateStoreRequest $request, UpdateStore $action): JsonResponse
    {
        $this->authorize('update', $store);

        $updated = $action->execute($store, UpdateStoreData::fromRequest($request));

        return response()->json([
            'data' => new StoreResource($updated),
            'message' => 'Store updated successfully.',
        ]);
    }

    /**
     * Save/update physical store location and coordinates.
     */
    public function saveLocation(Store $store, SaveStoreLocationRequest $request, SaveStoreLocation $action): JsonResponse
    {
        $this->authorize('manageLocation', $store);

        $action->execute(
            $store,
            $request->input('address_text'),
            $request->filled('latitude') ? (float) $request->input('latitude') : null,
            $request->filled('longitude') ? (float) $request->input('longitude') : null,
            $request->input('place_id'),
            $request->input('plus_code')
        );

        $store->load('location');

        return response()->json([
            'data' => new StoreResource($store),
            'message' => 'Store location saved successfully.',
        ]);
    }

    /**
     * Batch save store operating hours.
     */
    public function saveHours(Store $store, SaveStoreHoursRequest $request, SaveStoreHours $action): JsonResponse
    {
        $this->authorize('manageHours', $store);

        $action->execute($store, $request->input('hours'));

        $store->load('hours');

        return response()->json([
            'data' => new StoreResource($store),
            'message' => 'Store operating hours saved successfully.',
        ]);
    }

    /**
     * Evaluate publication eligibility for the store.
     */
    public function publicationEligibility(
        Store $store,
        Request $request,
        EvaluateStorePublicationEligibility $evaluator
    ): JsonResponse {
        $this->authorize('view', $store);

        $store->load(['merchant', 'market', 'location']);
        $result = $evaluator->evaluate($store);

        return response()->json([
            'data' => $result,
            'message' => 'Store publication eligibility evaluated successfully.',
        ]);
    }

    /**
     * Public store profile and its catalog listings for the mobile app.
     */
    public function publicProfile(string $slug): JsonResponse
    {
        $isAr = app()->getLocale() === 'ar';
        $store = Store::query()
            ->where('verification_status', StoreVerificationStatus::Verified)
            ->where(function ($q) use ($slug): void {
                $q->where('slug', $slug)
                    ->orWhere('public_id', $slug);
            })
            ->with(['market.city', 'location', 'hours', 'categories'])
            ->first();

        if (! $store) {
            return response()->json([
                'message' => 'Store not found or not currently verified.',
            ], 404);
        }

        $listings = $store->listings()
            ->where('status', ListingStatus::Active)
            ->where('visibility', ListingVisibility::Public)
            ->with(['variant.product.brand', 'variant.product.primaryCategory', 'media', 'discounts'])
            ->latest('id')
            ->take(30)
            ->get()
            ->map(function ($listing) {
                $product = $listing->variant?->product;
                $primaryMedia = $listing->media->firstWhere('is_primary', true) ?? $listing->media->first();

                return [
                    'listing_id' => $listing->public_id,
                    'product_id' => $product?->public_id,
                    'slug' => $product?->slug ?: $product?->public_id,
                    'name_ar' => $product?->name_ar ?? $listing->title,
                    'name_en' => $product?->name_en ?? $listing->title,
                    'brand' => $product?->brand?->name,
                    'price' => (float) ($listing->effective_price ?? $listing->price),
                    'original_price' => (float) $listing->price,
                    'discount_percentage' => $listing->discount_percentage,
                    'stock' => (int) $listing->stock_quantity,
                    'image_url' => ProductImageResolver::resolveVariant(
                        $primaryMedia?->media_path ?? $product?->primary_image_url,
                        'card',
                        $primaryMedia?->variants
                    ),
                ];
            });

        $market = $store->market;
        $city = $market?->city;

        return response()->json([
            'data' => [
                'store' => [
                    'id' => $store->public_id,
                    'name' => $store->name,
                    'name_ar' => $store->name_ar,
                    'name_en' => $store->name_en,
                    'slug' => $store->slug,
                    'description' => $store->description,
                    'contact_phone' => $store->contact_phone,
                    'logo_url' => ProductImageResolver::resolve($store->logo_path),
                    'district' => $market ? ($isAr ? ($market->name_ar ?: $market->name_en) : ($market->name_en ?: $market->name_ar)) : null,
                    'district_ar' => $market?->name_ar,
                    'district_en' => $market?->name_en,
                    'city' => $city ? ($isAr ? ($city->name_ar ?: $city->name_en) : ($city->name_en ?: $city->name_ar)) : null,
                    'address' => $store->location?->address_text,
                    'latitude' => $store->location?->latitude,
                    'longitude' => $store->location?->longitude,
                    'hours' => $store->hours->map(fn ($h) => [
                        'weekday' => $h->weekday,
                        'opens_at' => $h->opens_at,
                        'closes_at' => $h->closes_at,
                        'is_closed' => (bool) $h->is_closed,
                    ]),
                ],
                'listings_count' => $listings->count(),
                'listings' => $listings,
            ],
            'message' => 'Store profile retrieved successfully.',
        ]);
    }
}
