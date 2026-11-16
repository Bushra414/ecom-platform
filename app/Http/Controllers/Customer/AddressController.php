<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Http\Requests\StoreAddressRequest;
use App\Modules\Orders\Http\Requests\UpdateAddressRequest;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Services\CustomerAddressService;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function __construct(
        private readonly CustomerAddressService $addressService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $addresses = $this->addressService->listForUser($user);
        $governorates = Governorate::query()->with('cities')->orderBy('id')->get();

        return view('customer.addresses.index', [
            'addresses' => $addresses,
            'governorates' => $governorates,
        ]);
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $this->addressService->createForUser($request->user(), $request->validated());

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حفظ عنوان التوصيل الجديد بنجاح.'
            : 'Delivery address saved successfully.');
    }

    public function update(UpdateAddressRequest $request, string $address): RedirectResponse
    {
        $record = CustomerAddress::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($address) ? (int) $address : 0);

        $this->addressService->updateForUser($request->user(), $record, $request->validated());

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تحديث بيانات العنوان بنجاح.'
            : 'Delivery address updated successfully.');
    }

    public function setDefault(Request $request, string $address): RedirectResponse
    {
        $record = CustomerAddress::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($address) ? (int) $address : 0);

        $this->addressService->setDefaultForUser($request->user(), $record);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تعيين العنوان الافتراضي للتوصيل.'
            : 'Default delivery address updated.');
    }

    public function destroy(Request $request, string $address): RedirectResponse
    {
        $record = CustomerAddress::query()
            ->ownedBy($request->user())
            ->findOrFail(ctype_digit($address) ? (int) $address : 0);

        $this->addressService->deleteForUser($request->user(), $record);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حذف العنوان بنجاح.'
            : 'Delivery address removed.');
    }

    public function citiesForGovernorate(Governorate $governorate): JsonResponse
    {
        $cities = City::query()
            ->where('governorate_id', $governorate->id)
            ->orderBy('name_en')
            ->get()
            ->map(fn (City $city): array => [
                'id' => $city->id,
                'name' => $city->name,
                'name_ar' => $city->name_ar,
                'name_en' => $city->name_en,
            ]);

        return response()->json([
            'data' => $cities,
        ]);
    }
}
