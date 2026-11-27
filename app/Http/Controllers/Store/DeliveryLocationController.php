<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Services\CustomerAddressService;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Services\ShoppingModeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryLocationController extends Controller
{
    public function __construct(
        private readonly CustomerAddressService $addressService,
        private readonly ShoppingModeService $shoppingModeService,
    ) {}

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if ($user !== null && $request->filled('address_id')) {
            $request->validate([
                'address_id' => [
                    'required',
                    'integer',
                    Rule::exists('customer_addresses', 'id')->where('user_id', $user->id),
                ],
            ]);

            $address = CustomerAddress::query()
                ->ownedBy($user)
                ->with(['governorate', 'city'])
                ->findOrFail($request->integer('address_id'));

            $this->addressService->setDefaultForUser($user, $address);

            $location = [
                'governorate_id' => $address->governorate_id,
                'city_id' => $address->city_id,
                'address_id' => $address->id,
                'label_en' => implode(', ', array_filter([
                    $address->governorate?->name_en,
                    $address->city?->name_en,
                ])) ?: $address->title,
                'label_ar' => implode('، ', array_filter([
                    $address->governorate?->name_ar,
                    $address->city?->name_ar,
                ])) ?: $address->title,
            ];
        } else {
            $validated = $request->validate([
                'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
                'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            ]);

            $governorate = Governorate::findOrFail((int) $validated['governorate_id']);
            $city = null;

            if (! empty($validated['city_id'])) {
                $city = City::query()
                    ->where('id', (int) $validated['city_id'])
                    ->where('governorate_id', $governorate->id)
                    ->firstOrFail();
            }

            $location = [
                'governorate_id' => $governorate->id,
                'city_id' => $city?->id,
                'address_id' => null,
                'label_en' => implode(', ', array_filter([$governorate->name_en, $city?->name_en])),
                'label_ar' => implode('، ', array_filter([$governorate->name_ar, $city?->name_ar])),
            ];
        }

        $request->session()->put('delivery_location', $location);

        // Derive matching commercial district from customer's chosen delivery address
        $derivedDistrict = $this->shoppingModeService->deriveDistrictFromCustomerLocation($request);
        if ($derivedDistrict !== null) {
            $request->session()->put(ShoppingModeService::SESSION_DISTRICT_SLUG, $derivedDistrict->slug);
            $location['derived_district'] = [
                'name_ar' => $derivedDistrict->name_ar,
                'name_en' => $derivedDistrict->name_en,
                'slug' => $derivedDistrict->slug,
            ];
        }

        $message = app()->getLocale() === 'ar'
            ? 'تم تحديث منطقة التوصيل بنجاح.'
            : 'Delivery location updated successfully.';

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $location,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
