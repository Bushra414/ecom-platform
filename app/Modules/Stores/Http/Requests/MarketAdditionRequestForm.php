<?php

namespace App\Modules\Stores\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MarketAdditionRequestForm extends FormRequest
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
            'requested_market_name' => ['required', 'string', 'min:3', 'max:255'],
            'city_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
