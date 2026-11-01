<?php

namespace App\Modules\Identity\Otp\Contracts;

interface SmsProvider
{
    /**
     * Send an OTP code or message to the recipient phone number.
     *
     * @param  string  $phone  Normalized E.164 phone number
     * @param  string  $code  Verification code
     * @return bool True if successfully dispatched
     */
    public function sendOtp(string $phone, string $code): bool;
}
