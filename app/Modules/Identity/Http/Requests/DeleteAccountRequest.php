<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class DeleteAccountRequest extends FormRequest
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
        $hasPassword = ! empty($this->user()?->getAuthPassword());

        return [
            'current_password' => [$hasPassword ? 'required' : 'nullable', 'string'],
            'confirmation' => ['required', 'string', 'in:DELETE,delete,حذف'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $user = $this->user();
            $hasPassword = ! empty($user?->getAuthPassword());

            if ($hasPassword && ! Hash::check((string) $this->input('current_password'), (string) $user->getAuthPassword())) {
                $validator->errors()->add('current_password', __('The provided current password does not match our records.'));
            }
        });
    }
}
