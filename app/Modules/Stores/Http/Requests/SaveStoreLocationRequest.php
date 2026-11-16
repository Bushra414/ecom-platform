<?php

namespace App\Modules\Stores\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveStoreLocationRequest extends FormRequest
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
            'address_text' => ['required', 'string', 'min:5', 'max:500'],
            'plus_code' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'place_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
