<?php

namespace App\Modules\Stores\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Actions\SaveStoreHours;
use App\Modules\Stores\Actions\SaveStoreLocation;
use App\Modules\Stores\Actions\UpdateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Data\UpdateStoreData;
use App\Modules\Stores\Http\Requests\CreateStoreRequest;
use App\Modules\Stores\Http\Requests\SaveStoreHoursRequest;
use App\Modules\Stores\Http\Requests\SaveStoreLocationRequest;
use App\Modules\Stores\Http\Requests\UpdateStoreRequest;
use App\Modules\Stores\Http\Resources\StoreResource;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Services\EvaluateStorePublicationEligibility;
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
}
