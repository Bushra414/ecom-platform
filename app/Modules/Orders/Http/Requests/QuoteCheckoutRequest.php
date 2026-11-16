<?php

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\Enums\FulfillmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuoteCheckoutRequest extends FormRequest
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
            'fulfillments' => ['nullable', 'array'],
            'fulfillments.*' => ['required', 'string', Rule::enum(FulfillmentType::class)],
        ];
    }
}
