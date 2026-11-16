<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize HTML checkbox boolean inputs such as "on" and "off".
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('remember')) {
            return;
        }

        $remember = $this->input('remember');

        if (is_string($remember)) {
            $normalized = filter_var(trim($remember), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($normalized !== null) {
                $this->merge(['remember' => $normalized]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['nullable', 'string', 'max:255', 'required_without_all:email,phone'],
            'email' => ['nullable', 'string', 'max:255', 'required_without_all:identifier,phone'],
            'phone' => ['nullable', 'string', 'max:20', 'required_without_all:identifier,email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required_without_all' => 'Please enter your email or phone number.',
        ];
    }
}
