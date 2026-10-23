<?php

namespace App\Modules\Identity\Data;

use Illuminate\Http\Request;

readonly class LoginData
{
    public function __construct(
        public ?string $identifier,
        public ?string $email,
        public ?string $phone,
        public string $password,
        public bool $remember = false,
        public string $deviceName = 'web',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $rawIdentifier = (string) ($request->validated('identifier') ?? $request->validated('email') ?? $request->validated('phone') ?? '');
        $rawIdentifier = trim($rawIdentifier);

        $email = null;
        $phone = null;

        if (filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL)) {
            $email = strtolower($rawIdentifier);
        } elseif ($rawIdentifier !== '') {
            $phone = $rawIdentifier;
        }

        return new self(
            identifier: $rawIdentifier ?: null,
            email: $email,
            phone: $phone,
            password: (string) $request->validated('password'),
            remember: (bool) $request->boolean('remember'),
            deviceName: (string) ($request->validated('device_name') ?? $request->header('User-Agent', 'client-device')),
        );
    }
}
