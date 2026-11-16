<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Http\Requests\StoreAddressRequest;
use App\Modules\Orders\Http\Requests\UpdateAddressRequest;
use App\Modules\Orders\Http\Resources\CustomerAddressResource;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Services\CustomerAddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function __construct(
        private readonly CustomerAddressService $addressService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $addresses = $this->addressService->listForUser($request->user());

        return response()->json([
            'data' => CustomerAddressResource::collection($addresses),
            'message' => 'Customer addresses retrieved successfully.',
        ]);
    }

    public function store(StoreAddressRequest $request): JsonResponse
    {
        $address = $this->addressService->createForUser($request->user(), $request->validated());

        return response()->json([
            'data' => new CustomerAddressResource($address),
            'message' => 'Customer address created successfully.',
        ], 201);
    }

    public function update(UpdateAddressRequest $request, string $address): JsonResponse
    {
        $record = CustomerAddress::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($address) ? (int) $address : 0);

        $updated = $this->addressService->updateForUser($request->user(), $record, $request->validated());

        return response()->json([
            'data' => new CustomerAddressResource($updated),
            'message' => 'Customer address updated successfully.',
        ]);
    }

    public function setDefault(Request $request, string $address): JsonResponse
    {
        $record = CustomerAddress::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($address) ? (int) $address : 0);

        $updated = $this->addressService->setDefaultForUser($request->user(), $record);

        return response()->json([
            'data' => new CustomerAddressResource($updated),
            'message' => 'Default address updated successfully.',
        ]);
    }

    public function destroy(Request $request, string $address): JsonResponse
    {
        $record = CustomerAddress::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($address) ? (int) $address : 0);

        $this->addressService->deleteForUser($request->user(), $record);

        return response()->json([
            'data' => ['deleted' => true],
            'message' => 'Customer address deleted successfully.',
        ]);
    }
}
