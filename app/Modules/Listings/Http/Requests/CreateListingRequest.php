<?php

namespace App\Modules\Listings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateListingRequest extends FormRequest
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
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0.01', 'max:99999999'],
            'condition' => ['required', 'string', 'in:new,used,refurbished'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'seller_sku' => ['nullable', 'string', 'max:100'],
            'warranty_type' => ['nullable', 'string', 'in:none,seller,manufacturer,platform'],
            'warranty_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'warranty_terms_ar' => ['nullable', 'string', 'max:1000'],
            'warranty_terms_en' => ['nullable', 'string', 'max:1000'],
            'media_keys' => ['nullable', 'array'],
            'media_keys.*' => ['string', 'max:255', 'regex:/^(?:products|listings)\/[a-zA-Z0-9_\-\/]+\.(jpg|jpeg|png|webp|gif)$/i', 'not_regex:/\.\./'],
            'submit_for_review' => ['nullable', 'boolean'],
        ];
    }
}
