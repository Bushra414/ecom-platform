<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;

final class ResolveActor
{
    /**
     * Resolve actor context: user details, platform roles/permissions, and merchant memberships.
     *
     * @return array<string, mixed>
     */
    public function execute(User $user): array
    {
        $prefs = is_array($user->preferences) ? $user->preferences : [];

        return [
            'id' => $user->public_id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'locale' => $user->locale,
            'status' => $user->status,
            'email_verified' => ! is_null($user->email_verified_at),
            'phone_verified' => ! is_null($user->phone_verified_at),
            'gender' => $prefs['gender'] ?? null,
            'birthdate' => $prefs['birthdate'] ?? null,
            'nationality' => $prefs['nationality'] ?? null,
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'memberships' => [], // Populated as Merchant module tables are added in Phase 2
        ];
    }
}
