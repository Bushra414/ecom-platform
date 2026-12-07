<?php

namespace App\Modules\Negotiations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostNegotiationMessageRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:2000'],
            'attached_order_id' => ['nullable', 'string', 'max:40'],
            'attached_suborder_id' => ['nullable', 'string', 'max:40'],
            'attached_listing_id' => ['nullable', 'string', 'max:40'],
        ];
    }
}
