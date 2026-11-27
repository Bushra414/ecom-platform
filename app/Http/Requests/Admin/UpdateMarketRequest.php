<?php

namespace App\Http\Requests\Admin;

use App\Modules\Stores\Models\Market;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMarketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $market = $this->route('market');
        $marketId = $market instanceof Market ? $market->id : Market::where('public_id', $market)->value('id');

        return [
            'name_ar' => ['required', 'string', 'min:2', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('markets', 'slug')->ignore($marketId)],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', 'in:active,inactive,coming_soon'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'boundary_coordinates' => ['nullable'],
            'banner_image' => ['nullable', 'image', 'max:4096'],
            'banner_image_key' => ['nullable', 'string', 'max:255'],
            'remove_banner_image' => ['nullable', 'boolean'],
            'opening_hours_note' => ['nullable', 'string', 'max:255'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ];
    }
}
