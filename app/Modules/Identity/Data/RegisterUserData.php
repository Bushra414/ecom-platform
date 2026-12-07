<?php

namespace App\Modules\Identity\Data;

use Illuminate\Http\Request;

readonly class RegisterUserData
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $name,
        public ?string $email,
        public ?string $phone,
        public string $password,
        public string $locale = 'ar',
        public string $deviceName = 'web',
        public string $role = 'customer',
        public array $notifications = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        $role = $request->input('role');
        if (! $role && $request->boolean('is_merchant')) {
            $role = 'merchant';
        }

        $rawName = trim((string) $request->validated('name'));
        $firstName = trim((string) ($request->validated('first_name') ?? ''));
        $lastName = trim((string) ($request->validated('last_name') ?? ''));

        if ($firstName === '' && $rawName !== '') {
            $parts = preg_split('/\s+/', $rawName, 2) ?: [];
            $firstName = $parts[0] ?? '';
            if ($lastName === '') {
                $lastName = $parts[1] ?? '';
            }
        }

        $notifications = [
            'in_app_orders' => $request->has('in_app_orders') ? $request->boolean('in_app_orders') : true,
            'email_updates' => $request->has('email_updates') ? $request->boolean('email_updates') : true,
            'sms_delivery' => $request->has('sms_delivery') ? $request->boolean('sms_delivery') : true,
            'in_app_deals' => $request->boolean('in_app_deals'),
        ];

        return new self(
            firstName: $firstName,
            lastName: $lastName,
            name: trim($firstName.' '.$lastName) ?: $rawName,
            email: $request->validated('email') ? strtolower(trim((string) $request->validated('email'))) : null,
            phone: $request->validated('phone') ? trim((string) $request->validated('phone')) : null,
            password: (string) $request->validated('password'),
            locale: (string) ($request->validated('locale') ?? 'ar'),
            deviceName: (string) ($request->validated('device_name') ?? $request->header('User-Agent', 'mobile-device')),
            role: $role === 'merchant' ? 'merchant' : 'customer',
            notifications: $notifications,
        );
    }
}
