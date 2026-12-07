<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Otp\Contracts\SmsProvider;
use App\Modules\Identity\Otp\Services\OtpService as IdentityOtpService;
use App\Notifications\ResetPasswordOtpNotification;
use App\Services\OtpService;

class RequestPasswordReset
{
    public function __construct(
        protected OtpService $otpService,
        protected SmsProvider $smsProvider,
    ) {}

    /**
     * Request a 6-digit password reset code for an email or phone identifier.
     *
     * @return array{dispatched: bool, channel: ?string, debug_code: ?string}
     */
    public function execute(string $identifier): array
    {
        $trimmed = trim($identifier);
        $isEmail = filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;

        $user = $isEmail
            ? User::query()->where('email', strtolower($trimmed))->first()
            : $this->findUserByPhone($trimmed);

        if (! $user) {
            return [
                'dispatched' => false,
                'channel' => null,
                'debug_code' => null,
            ];
        }

        $channel = $isEmail ? OtpService::TYPE_EMAIL : OtpService::TYPE_PHONE;
        $targetIdentifier = $isEmail ? $user->email : $user->phone;

        $result = $this->otpService->generate($user, $channel, $targetIdentifier);

        if ($channel === OtpService::TYPE_EMAIL) {
            $user->notify(new ResetPasswordOtpNotification($result['code']));
        } else {
            $this->smsProvider->sendOtp((string) $user->phone, $result['code']);
        }

        return [
            'dispatched' => true,
            'channel' => $channel,
            'debug_code' => app()->environment('local', 'testing') ? $result['code'] : null,
        ];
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
