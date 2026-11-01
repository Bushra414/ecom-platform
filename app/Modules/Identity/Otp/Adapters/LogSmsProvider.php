<?php

namespace App\Modules\Identity\Otp\Adapters;

use App\Modules\Identity\Otp\Contracts\SmsProvider;
use Illuminate\Support\Facades\Log;

class LogSmsProvider implements SmsProvider
{
    public function sendOtp(string $phone, string $code): bool
    {
        Log::info("SMS OTP dispatched to {$phone}: [Code: {$code}]");

        return true;
    }
}
