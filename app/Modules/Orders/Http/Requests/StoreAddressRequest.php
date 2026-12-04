<?php

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Stores\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:64'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(\+?20|0)?1[0125][0-9]{8}$/'],
            'governorate_id' => ['nullable', 'required_without:latitude', 'integer', 'exists:governorates,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'street_address' => ['required', 'string', 'max:500'],
            'building_no' => ['nullable', 'string', 'max:32'],
            'floor_no' => ['nullable', 'string', 'max:32'],
            'apartment_no' => ['nullable', 'string', 'max:32'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'plus_code' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['governorate_id', 'city_id'])) {
                    return;
                }

                $cityId = $this->input('city_id');
                $governorateId = $this->integer('governorate_id');

                if (! empty($governorateId) && $cityId !== null && $cityId !== '') {
                    $belongs = City::query()
                        ->where('id', (int) $cityId)
                        ->where('governorate_id', $governorateId)
                        ->exists();

                    if (! $belongs) {
                        $validator->errors()->add(
                            'city_id',
                            app()->getLocale() === 'ar'
                                ? 'المدينة المختارة لا تتبع المحافظة المحددة.'
                                : 'The selected city does not belong to the chosen governorate.'
                        );
                    }
                }
            },
        ];
    }
}
