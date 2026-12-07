<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Otp\Services\OtpService as IdentityOtpService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResetUserPassword
{
    /**
     * Reset the user's password using a valid reset_token and revoke all Sanctum tokens.
     */
    public function execute(string $identifier, string $resetToken, string $newPassword): void
    {
        $trimmed = trim($identifier);
        $isEmail = filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;

        $user = $isEmail
            ? User::query()->where('email', strtolower($trimmed))->first()
            : $this->findUserByPhone($trimmed);

        if (! $user) {
            throw ValidationException::withMessages([
                'reset_token' => [__('Invalid or expired password reset token.')],
            ]);
        }

        $tokenKey = strtolower((string) ($user->email ?: $user->phone));
        $record = DB::table('password_reset_tokens')->where('email', $tokenKey)->first();

        if (! $record || ! Hash::check($resetToken, (string) $record->token)) {
            throw ValidationException::withMessages([
                'reset_token' => [__('Invalid or expired password reset token.')],
            ]);
        }

        $createdAt = Carbon::parse($record->created_at);
        if ($createdAt->addMinutes(VerifyPasswordResetCode::RESET_TOKEN_TTL_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $tokenKey)->delete();

            throw ValidationException::withMessages([
                'reset_token' => [__('This password reset token has expired. Please request a new code.')],
            ]);
        }

        DB::transaction(function () use ($user, $newPassword, $tokenKey): void {
            $user->password_hash = Hash::make($newPassword);
            $user->save();

            DB::table('password_reset_tokens')->where('email', $tokenKey)->delete();
            $user->tokens()->delete();
        });
    }

    private function findUserByPhone(string $rawPhone): ?User
    {
        $normalized = IdentityOtpService::normalizePhone($rawPhone);

        return User::query()
            ->where('phone', $rawPhone)
            ->orWhere('phone', $normalized)
            ->first();
    }
}
