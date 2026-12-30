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

    protected function prepareForValidation(): void
    {
        if (! $this->has('phone')) {
            return;
        }

        $raw = (string) $this->input('phone');
        $raw = strtr($raw, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($raw)) ?? '';

        if (str_starts_with($cleaned, '0020')) {
            $cleaned = '+20'.substr($cleaned, 4);
        } elseif (str_starts_with($cleaned, '20') && strlen($cleaned) === 12) {
            $cleaned = '+'.$cleaned;
        }

        $this->merge(['phone' => $cleaned]);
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
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => app()->getLocale() === 'ar'
                ? 'أدخل رقم موبايل مصري صحيح (مثال: 01012345678).'
                : 'Enter a valid Egyptian mobile number (e.g., 01012345678).',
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
