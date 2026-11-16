<?php

namespace App\Modules\Identity\Data;

use Laravel\Socialite\Contracts\User as SocialiteUser;

readonly class GoogleUserData
{
    public function __construct(
        public string $googleId,
        public string $name,
        public string $email,
        public bool $emailVerified,
        public ?string $avatar,
        public string $locale = 'ar',
        public string $role = 'customer',
    ) {}

    /**
     * Build a normalized DTO from a Socialite OAuth user.
     */
    public static function fromSocialiteUser(
        SocialiteUser $socialiteUser,
        string $locale = 'ar',
        string $role = 'customer',
    ): self {
        $rawUser = property_exists($socialiteUser, 'user') && is_array($socialiteUser->user)
            ? $socialiteUser->user
            : [];

        if (array_key_exists('email_verified', $rawUser)) {
            $emailVerified = (bool) $rawUser['email_verified'];
        } elseif (array_key_exists('verified_email', $rawUser)) {
            $emailVerified = (bool) $rawUser['verified_email'];
        } else {
            $emailVerified = true;
        }

        $email = strtolower(trim((string) $socialiteUser->getEmail()));
        $name = trim((string) ($socialiteUser->getName() ?: $socialiteUser->getNickname() ?: ''));

        return new self(
            googleId: trim((string) $socialiteUser->getId()),
            name: $name,
            email: $email,
            emailVerified: $emailVerified,
            avatar: $socialiteUser->getAvatar() ?: null,
            locale: in_array($locale, ['ar', 'en'], true) ? $locale : 'ar',
            role: $role === 'merchant' ? 'merchant' : 'customer',
        );
    }
}
