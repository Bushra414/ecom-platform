<?php

namespace App\Modules\Identity\Otp\Adapters;

use App\Modules\Identity\Otp\Contracts\SmsProvider;
use Illuminate\Support\Facades\Log;

class LogSmsProvider implements SmsProvider
{
    public function sendOtp(string $phone, string $code): bool
    {
        if (app()->environment('local', 'testing')) {
            Log::info("SMS OTP dispatched to {$phone}: [Code: {$code}]");

            return true;
        }

        Log::warning('LogSmsProvider is active in a non-local environment; OTP code was not logged.');

        return false;
    }
}
