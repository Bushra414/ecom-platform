<?php

namespace App\Services;

use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const TYPE_PHONE = 'phone';

    public const TYPE_EMAIL = 'email';

    public const EXPIRATION_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    /**
     * Generate or resend an OTP for the given user and channel.
     */
    public function generate(User $user, string $type, ?string $identifier = null): array
    {
        $identifier = $identifier ?? ($type === self::TYPE_PHONE ? $user->phone : $user->email);

        if (empty($identifier)) {
            throw ValidationException::withMessages([
                $type => [__('No identifier found for this verification type.')],
            ]);
        }

        $existing = OtpVerification::where('user_id', $user->id)
            ->where('type', $type)
            ->latest('id')
            ->first();

        if ($existing && $existing->last_sent_at && $existing->last_sent_at->diffInSeconds(now()) < self::RESEND_COOLDOWN_SECONDS) {
            $remaining = self::RESEND_COOLDOWN_SECONDS - $existing->last_sent_at->diffInSeconds(now());
            throw ValidationException::withMessages([
                'otp' => [__('Please wait :seconds seconds before requesting another code.', ['seconds' => $remaining])],
            ]);
        }

        $code = (string) random_int(100000, 999999);

        OtpVerification::where('user_id', $user->id)
            ->where('type', $type)
            ->whereNull('verified_at')
            ->update(['expires_at' => now()]);

        $otp = OtpVerification::create([
            'user_id' => $user->id,
            'type' => $type,
            'identifier' => $identifier,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRATION_MINUTES),
            'last_sent_at' => now(),
            'verified_at' => null,
        ]);

        // Log OTP in local/testing environment for testing
        if (app()->environment('local', 'testing')) {
            Log::info("OTP Generated [{$type}] for User #{$user->id} ({$identifier}): {$code}");
        }

        return [
            'otp' => $otp,
            'code' => $code, // only exposed here during initial generation
            'expires_at' => $otp->expires_at,
            'cooldown_seconds' => self::RESEND_COOLDOWN_SECONDS,
        ];
    }

    /**
     * Verify the supplied OTP code.
     */
    public function verify(User $user, string $type, string $code): bool
    {
        $cleanCode = trim($code);

        return DB::transaction(function () use ($user, $type, $cleanCode): bool {
            $record = OtpVerification::where('user_id', $user->id)
                ->where('type', $type)
                ->whereNull('verified_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                throw ValidationException::withMessages([
                    'code' => [__('No pending verification code found. Please request a new code.')],
                ]);
            }

            if ($record->isExpired()) {
                throw ValidationException::withMessages([
                    'code' => [__('This verification code has expired. Please request a new code.')],
                ]);
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                throw ValidationException::withMessages([
                    'code' => [__('Too many incorrect attempts. Please request a new verification code.')],
                ]);
            }

            if (! Hash::check($cleanCode, $record->code_hash)) {
                $record->increment('attempts');
                $remaining = self::MAX_ATTEMPTS - $record->attempts;

                throw ValidationException::withMessages([
                    'code' => [__('Invalid verification code. :remaining attempts remaining.', ['remaining' => max(0, $remaining)])],
                ]);
            }

            $record->update([
                'verified_at' => now(),
            ]);

            if ($type === self::TYPE_PHONE) {
                $user->update(['phone_verified_at' => now()]);
            } elseif ($type === self::TYPE_EMAIL) {
                $user->update(['email_verified_at' => now()]);
            }

            return true;
        });
    }

    /**
     * Get remaining cooldown seconds before a new code can be sent.
     */
    public function getRemainingCooldown(User $user, string $type): int
    {
        $existing = OtpVerification::where('user_id', $user->id)
            ->where('type', $type)
            ->latest('id')
            ->first();

        if (! $existing || ! $existing->last_sent_at) {
            return 0;
        }

        $diff = (int) $existing->last_sent_at->diffInSeconds(now());

        return max(0, self::RESEND_COOLDOWN_SECONDS - $diff);
    }
}
