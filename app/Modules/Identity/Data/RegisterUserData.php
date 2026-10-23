<?php

namespace App\Modules\Identity\Data;

use Illuminate\Http\Request;

readonly class RegisterUserData
{
    public function __construct(
        public string $name,
        public ?string $email,
        public ?string $phone,
        public string $password,
        public string $locale = 'ar',
        public string $deviceName = 'web',
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            name: (string) $request->validated('name'),
            email: $request->validated('email') ? strtolower(trim((string) $request->validated('email'))) : null,
            phone: $request->validated('phone') ? trim((string) $request->validated('phone')) : null,
            password: (string) $request->validated('password'),
            locale: (string) ($request->validated('locale') ?? 'ar'),
            deviceName: (string) ($request->validated('device_name') ?? $request->header('User-Agent', 'mobile-device')),
        );
    }
}
