<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Data\LoginData;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AuthenticateUser
{
    /**
     * Authenticate a user by email or phone.
     *
     * @throws ValidationException
     */
    public function execute(LoginData $data): User
    {
        $query = User::query();

        if (! empty($data->email)) {
            $query->where('email', $data->email);
        } elseif (! empty($data->phone)) {
            $query->where('phone', $data->phone);
        } elseif (! empty($data->identifier)) {
            $query->where(function ($q) use ($data): void {
                $q->where('email', $data->identifier)
                    ->orWhere('phone', $data->identifier);
            });
        } else {
            throw ValidationException::withMessages([
                'identifier' => [__('auth.failed')],
            ]);
        }

        /** @var User|null $user */
        $user = $query->first();
        $passwordHash = $user?->getAuthPassword();

        if (! $user || empty($passwordHash) || ! Hash::check($data->password, $passwordHash)) {
            throw ValidationException::withMessages([
                'identifier' => [__('auth.failed')],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'identifier' => ['This account is currently suspended or inactive.'],
            ]);
        }

        return $user;
    }
}
