<?php

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\Enums\FulfillmentType;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Stores\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PlaceCheckoutRequest extends FormRequest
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
            'address_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_addresses', 'id')->where('user_id', $this->user()?->id),
            ],
            'new_address' => ['nullable', 'array'],
            'new_address.title' => ['required_with:new_address', 'string', 'max:64'],
            'new_address.recipient_name' => ['required_with:new_address', 'string', 'max:255'],
            'new_address.phone' => ['required_with:new_address', 'string', 'regex:/^(\+?20|0)?1[0125][0-9]{8}$/'],
            'new_address.governorate_id' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->filled('new_address') && ! $this->filled('new_address.latitude')),
                'integer',
                'exists:governorates,id',
            ],
            'new_address.city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'new_address.street_address' => ['required_with:new_address', 'string', 'max:500'],
            'new_address.building_no' => ['nullable', 'string', 'max:32'],
            'new_address.floor_no' => ['nullable', 'string', 'max:32'],
            'new_address.apartment_no' => ['nullable', 'string', 'max:32'],
            'new_address.landmark' => ['nullable', 'string', 'max:255'],
            'new_address.plus_code' => ['nullable', 'string', 'max:64'],
            'new_address.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'new_address.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'new_address.is_default' => ['nullable', 'boolean'],
            'fulfillments' => ['nullable', 'array'],
            'fulfillments.*' => ['required', 'string', Rule::enum(FulfillmentType::class)],
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
            'quote_token' => ['nullable', 'string', 'max:128'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['new_address.governorate_id', 'new_address.city_id'])) {
                    return;
                }

                $govId = $this->input('new_address.governorate_id');
                $cityId = $this->input('new_address.city_id');

                if (! empty($govId) && ! empty($cityId)) {
                    $belongs = City::query()
                        ->where('id', (int) $cityId)
                        ->where('governorate_id', (int) $govId)
                        ->exists();

                    if (! $belongs) {
                        $validator->errors()->add(
                            'new_address.city_id',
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
