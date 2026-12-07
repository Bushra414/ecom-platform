<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Otp\Services\OtpService as IdentityOtpService;
use App\Services\OtpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VerifyPasswordResetCode
{
    public const RESET_TOKEN_TTL_MINUTES = 15;

    public function __construct(
        protected OtpService $otpService,
    ) {}

    /**
     * Verify the 6-digit password reset OTP and issue a short-lived reset_token.
     *
     * @return array{reset_token: string, expires_in_minutes: int}
     */
    public function execute(string $identifier, string $code): array
    {
        $trimmed = trim($identifier);
        $isEmail = filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;

        $user = $isEmail
            ? User::query()->where('email', strtolower($trimmed))->first()
            : $this->findUserByPhone($trimmed);

        if (! $user) {
            throw ValidationException::withMessages([
                'code' => [__('Invalid or expired verification code.')],
            ]);
        }

        $channel = $isEmail ? OtpService::TYPE_EMAIL : OtpService::TYPE_PHONE;
        $this->otpService->verify($user, $channel, $code);

        $resetToken = Str::random(64);
        $tokenKey = $this->tokenKey($user);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $tokenKey],
            [
                'token' => Hash::make($resetToken),
                'created_at' => now(),
            ]
        );

        return [
            'reset_token' => $resetToken,
            'expires_in_minutes' => self::RESET_TOKEN_TTL_MINUTES,
        ];
    }

    public function tokenKey(User $user): string
    {
        return strtolower((string) ($user->email ?: $user->phone));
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
