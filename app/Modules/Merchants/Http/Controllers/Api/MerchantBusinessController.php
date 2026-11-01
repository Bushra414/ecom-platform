<?php

namespace App\Modules\Merchants\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Actions\UpdateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Data\UpdateMerchantData;
use App\Modules\Merchants\Http\Requests\CreateMerchantRequest;
use App\Modules\Merchants\Http\Requests\UpdateMerchantRequest;
use App\Modules\Merchants\Http\Resources\MerchantResource;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantBusinessController extends Controller
{
    /**
     * List all merchant businesses owned or managed by the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $merchants = Merchant::query()
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->with(['categories'])
            ->latest()
            ->get();

        return response()->json([
            'data' => MerchantResource::collection($merchants),
            'message' => 'Merchants retrieved successfully.',
        ]);
    }

    /**
     * Create a new merchant business and assign the user as owner.
     */
    public function store(CreateMerchantRequest $request, CreateMerchant $action): JsonResponse
    {
        $user = $request->user();
        $merchant = $action->execute($user, CreateMerchantData::fromRequest($request));

        return response()->json([
            'data' => new MerchantResource($merchant),
            'message' => 'Merchant business registered successfully.',
        ], 201);
    }

    /**
     * Show merchant business details.
     */
    public function show(Merchant $merchant, Request $request): JsonResponse
    {
        $this->authorize('view', $merchant);

        $merchant->load(['categories', 'members']);

        return response()->json([
            'data' => new MerchantResource($merchant),
            'message' => 'Merchant details retrieved successfully.',
        ]);
    }

    /**
     * Update merchant business profile.
     */
    public function update(Merchant $merchant, UpdateMerchantRequest $request, UpdateMerchant $action): JsonResponse
    {
        $this->authorize('update', $merchant);

        $updated = $action->execute($merchant, UpdateMerchantData::fromRequest($request));

        return response()->json([
            'data' => new MerchantResource($updated),
            'message' => 'Merchant profile updated successfully.',
        ]);
    }
}
