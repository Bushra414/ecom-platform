<?php

namespace App\Modules\Identity\Otp\Services;

use App\Modules\Identity\Otp\Contracts\SmsProvider;
use App\Modules\Identity\Otp\Enums\OtpStatus;
use App\Modules\Identity\Otp\Models\OtpChallenge;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(
        protected SmsProvider $smsProvider
    ) {}

    /**
     * Normalize Egyptian and international phone numbers to E.164 format.
     */
    public static function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+'.substr($cleaned, 2);
        }

        // Egyptian local numbers: e.g. 01012345678 -> +201012345678
        if (preg_match('/^0(1[0125]\d{8})$/', $cleaned, $matches)) {
            return '+20'.$matches[1];
        }

        // If without + prefix but starts with 20: e.g. 201012345678 -> +201012345678
        if (preg_match('/^20(1[0125]\d{8})$/', $cleaned, $matches)) {
            return '+20'.$matches[1];
        }

        if (! str_starts_with($cleaned, '+')) {
            $cleaned = '+'.$cleaned;
        }

        return $cleaned;
    }

    /**
     * Request an OTP challenge for the given phone number.
     *
     * @throws ValidationException
     */
    public function requestChallenge(string $rawPhone, ?string $ipAddress = null, string $purpose = 'phone_verification'): OtpChallenge
    {
        $phone = self::normalizePhone($rawPhone);

        // Enforce 60-second resend cooldown across ALL recent challenges (prevents exhausted bypass)
        $recent = OtpChallenge::where('phone', $phone)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->first();

        if ($recent) {
            throw ValidationException::withMessages([
                'phone' => ['Please wait at least 60 seconds before requesting a new verification code.'],
            ]);
        }

        // Generate cryptographically secure 6-digit code
        $code = (string) random_int(100000, 999999);

        // Expire any existing pending challenges for this phone
        OtpChallenge::where('phone', $phone)
            ->where('status', OtpStatus::Pending)
            ->update(['status' => OtpStatus::Expired]);

        $challenge = OtpChallenge::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'attempts' => 0,
            'max_attempts' => 3,
            'status' => OtpStatus::Pending,
            'expires_at' => now()->addMinutes(5),
            'ip_address' => $ipAddress,
        ]);

        $this->smsProvider->sendOtp($phone, $code);

        return $challenge;
    }

    /**
     * Verify an OTP challenge.
     *
     * @throws ValidationException
     */
    public function verifyChallenge(string $rawPhone, string $code, ?string $purpose = null): OtpChallenge
    {
        $phone = self::normalizePhone($rawPhone);

        return DB::transaction(function () use ($phone, $code, $purpose): OtpChallenge {
            $query = OtpChallenge::where('phone', $phone)
                ->where('status', OtpStatus::Pending)
                ->latest();

            if ($purpose !== null) {
                $query->where('purpose', $purpose);
            }

            /** @var OtpChallenge|null $challenge */
            $challenge = $query->lockForUpdate()->first();

            if (! $challenge) {
                throw ValidationException::withMessages([
                    'code' => ['No active verification request found for this phone number.'],
                ]);
            }

            if ($challenge->isExpired()) {
                $challenge->update(['status' => OtpStatus::Expired]);

                throw ValidationException::withMessages([
                    'code' => ['The verification code has expired. Please request a new one.'],
                ]);
            }

            if ($challenge->isExhausted()) {
                $challenge->update(['status' => OtpStatus::Exhausted]);

                throw ValidationException::withMessages([
                    'code' => ['Maximum verification attempts exceeded. Please request a new code.'],
                ]);
            }

            if (! Hash::check($code, $challenge->code_hash)) {
                $challenge->increment('attempts');

                if ($challenge->fresh()->attempts >= $challenge->max_attempts) {
                    $challenge->update(['status' => OtpStatus::Exhausted]);
                }

                throw ValidationException::withMessages([
                    'code' => ['The verification code entered is incorrect.'],
                ]);
            }

            $challenge->update([
                'status' => OtpStatus::Verified,
                'verified_at' => now(),
            ]);

            return $challenge;
        });
    }
}
