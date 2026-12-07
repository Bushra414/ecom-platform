<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Data\RegisterUserData;
use App\Modules\Identity\Events\UserRegistered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class RegisterUser
{
    /**
     * Register a new user and assign default customer role.
     *
     * @throws ValidationException
     */
    public function execute(RegisterUserData $data): User
    {
        if (empty($data->email) && empty($data->phone)) {
            throw ValidationException::withMessages([
                'email' => ['At least one contact method (email or phone) is required.'],
            ]);
        }

        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'first_name' => $data->firstName,
                'last_name' => $data->lastName,
                'email' => $data->email,
                'phone' => $data->phone,
                'password_hash' => Hash::make($data->password),
                'locale' => $data->locale,
                'status' => 'active',
                'preferences' => ! empty($data->notifications) ? ['notifications' => $data->notifications] : null,
            ]);

            $user->assignRole('customer');
            if ($data->role === 'merchant') {
                $user->assignRole('merchant');
            }

            event(new UserRegistered($user));

            return $user;
        });
    }
}
