<?php

namespace App\Modules\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRefundRequest extends FormRequest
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
            'reason' => ['required', 'string', 'in:defective,wrong_item,not_as_described,damaged_in_transit,missing_parts,other'],
            'description' => ['nullable', 'string', 'max:1500'],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'evidence' => ['nullable', 'array', 'max:3'],
            'evidence.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
