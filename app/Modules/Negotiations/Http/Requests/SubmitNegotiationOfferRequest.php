<?php

namespace App\Modules\Negotiations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitNegotiationOfferRequest extends FormRequest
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
            'offered_total' => ['nullable', 'numeric', 'min:0.01', 'required_without:offered_unit_price'],
            'offered_unit_price' => ['nullable', 'numeric', 'min:0.01', 'required_without:offered_total'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
