<?php

namespace App\Modules\Negotiations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartNegotiationRequest extends FormRequest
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
            'store_id' => ['nullable', 'string', 'max:40'],
            'order_id' => ['nullable', 'string', 'max:40'],
            'suborder_id' => ['nullable', 'string', 'max:40'],
            'attached_order_id' => ['nullable', 'string', 'max:40'],
            'attached_suborder_id' => ['nullable', 'string', 'max:40'],
            'attached_listing_id' => ['nullable', 'string', 'max:40'],
            'proposed_total' => ['nullable', 'numeric', 'min:0.01'],
            'proposed_unit_price' => ['nullable', 'numeric', 'min:0.01'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
