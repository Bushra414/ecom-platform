<?php

namespace App\Modules\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'string', 'exists:listings,public_id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'redirect_to_checkout' => ['sometimes', 'boolean'],
            'selected_color' => ['nullable', 'array'],
            'selected_color.name' => ['nullable', 'string', 'max:100'],
            'selected_color.hex' => ['nullable', 'string', 'max:20'],
        ];
    }
}
