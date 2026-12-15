<?php

namespace App\Modules\Listings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'change_type' => ['required', 'string', 'in:restock,damaged,recount,return'],
            'quantity_delta' => ['required_unless:change_type,recount', 'nullable', 'integer', 'not_in:0'],
            'new_quantity' => ['required_if:change_type,recount', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
