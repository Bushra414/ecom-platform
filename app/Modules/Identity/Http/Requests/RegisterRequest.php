<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('first-name') || $this->filled('last-name')) {
            $fullName = trim(($this->input('first-name') ?? '').' '.($this->input('last-name') ?? ''));
            if ($fullName !== '') {
                $this->merge(['name' => $fullName]);
            }
        }

        if (! $this->has('password_confirmation') && $this->has('password')) {
            $this->merge(['password_confirmation' => $this->input('password')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isMerchant = $this->boolean('is_merchant') || $this->input('role') === 'merchant';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email', 'required_without:phone'],
            'phone' => [
                Rule::requiredIf($isMerchant),
                'nullable',
                'string',
                'max:20',
                'unique:users,phone',
                'required_without:email',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'locale' => ['nullable', 'string', 'in:ar,en'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'in:customer,merchant'],
            'is_merchant' => ['nullable', 'boolean'],
            'in_app_orders' => ['nullable', 'boolean'],
            'sms_delivery' => ['nullable', 'boolean'],
            'in_app_deals' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required_without' => 'Please provide either an email address or a phone number.',
            'phone.required_without' => 'Please provide either a phone number or an email address.',
        ];
    }
}
