<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Data\GoogleUserData;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Events\UserRegistered;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AuthenticateWithGoogle
{
    /**
     * Authenticate an existing customer/merchant or register a new account from Google OAuth.
     *
     * @return array{user: User, is_new: bool}
     *
     * @throws ValidationException
     */
    public function execute(GoogleUserData $data): array
    {
        if ($data->googleId === '' || $data->email === '') {
            throw ValidationException::withMessages([
                'google' => [__('auth.google_failed')],
            ]);
        }

        if (! $data->emailVerified) {
            throw ValidationException::withMessages([
                'google' => [__('auth.google_email_unverified')],
            ]);
        }

        return DB::transaction(function () use ($data): array {
            $user = User::query()->where('google_id', $data->googleId)->first()
                ?? User::query()->where('email', $data->email)->first();

            if ($user !== null) {
                if ($user->hasRole(['admin', 'super_admin'])) {
                    throw ValidationException::withMessages([
                        'google' => [__('auth.google_admin_blocked')],
                    ]);
                }

                if ($user->status !== UserStatus::Active->value) {
                    throw ValidationException::withMessages([
                        'google' => [__('auth.google_account_inactive')],
                    ]);
                }

                if ($user->google_id !== null && $user->google_id !== $data->googleId) {
                    throw ValidationException::withMessages([
                        'google' => [__('auth.google_account_conflict')],
                    ]);
                }

                if ($user->google_id === null) {
                    $user->google_id = $data->googleId;

                    // Prevent pre-hijacking: if an unverified password account existed before Google linking, clear its password
                    if ($user->email_verified_at === null) {
                        $user->password_hash = null;
                    }
                }

                if ($user->email_verified_at === null) {
                    $user->email_verified_at = now();
                }

                if ($data->avatar !== null) {
                    $user->avatar = $data->avatar;
                }

                if (trim((string) $user->name) === '' && $data->name !== '') {
                    $user->name = $data->name;
                }

                if ($user->isDirty()) {
                    $user->save();
                }

                return [
                    'user' => $user,
                    'is_new' => false,
                ];
            }

            $fallbackName = strstr($data->email, '@', true);

            $user = User::create([
                'name' => $data->name !== '' ? $data->name : ($fallbackName !== false && $fallbackName !== '' ? $fallbackName : 'User'),
                'email' => $data->email,
                'phone' => null,
                'google_id' => $data->googleId,
                'avatar' => $data->avatar,
                'password_hash' => null,
                'locale' => $data->locale,
                'status' => UserStatus::Active->value,
                'email_verified_at' => now(),
                'preferences' => [
                    'notifications' => [
                        'in_app_orders' => true,
                        'sms_delivery' => true,
                        'in_app_deals' => false,
                        'email_invoices' => true,
                        'price_drop_alerts' => true,
                    ],
                ],
            ]);

            $user->assignRole('customer');
            if ($data->role === 'merchant') {
                $user->assignRole('merchant');
            }

            event(new UserRegistered($user));

            return [
                'user' => $user,
                'is_new' => true,
            ];
        });
    }
}
