<?php

namespace App\Modules\Stores\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Stores\Actions\RequestMarketAddition;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Http\Requests\MarketAdditionRequestForm;
use App\Modules\Stores\Http\Resources\MarketResource;
use App\Modules\Stores\Models\Market;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketController extends Controller
{
    /**
     * List all commercial markets and districts.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status', 'active');

        $markets = Market::query()
            ->with('city')
            ->withCount(['stores' => function ($q): void {
                $q->where('status', StoreStatus::Active)
                    ->where('verification_status', StoreVerificationStatus::Verified);
            }])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('stores_count')
            ->orderBy('name_ar')
            ->get();

        return response()->json([
            'data' => MarketResource::collection($markets),
            'message' => 'Markets retrieved successfully.',
        ]);
    }

    /**
     * Show single market details.
     */
    public function show(Market $market): JsonResponse
    {
        return response()->json([
            'data' => new MarketResource($market),
            'message' => 'Market details retrieved successfully.',
        ]);
    }

    /**
     * Submit a request to add an unlisted market or commercial district.
     */
    public function requestAddition(
        MarketAdditionRequestForm $request,
        RequestMarketAddition $action
    ): JsonResponse {
        $marketRequest = $action->execute(
            $request->user(),
            $request->input('requested_market_name'),
            $request->input('city_name'),
            $request->input('notes')
        );

        return response()->json([
            'data' => [
                'id' => $marketRequest->public_id,
                'requested_market_name' => $marketRequest->requested_market_name,
                'status' => $marketRequest->status,
                'submitted_at' => $marketRequest->created_at?->toIso8601String(),
            ],
            'message' => 'Market addition request submitted successfully.',
        ], 201);
    }
}
