<?php

namespace App\Modules\Merchants\Policies;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Auth\Access\HandlesAuthorization;

class MerchantPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Merchant $merchant): bool
    {
        if ($user->hasRole('super_admin') || $user->can('review-merchant-verifications')) {
            return true;
        }

        return $merchant->hasMember($user);
    }

    public function update(User $user, Merchant $merchant): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $merchant->members()
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'manager', 'staff'])
            ->where('status', 'active')
            ->exists();
    }

    public function uploadDocuments(User $user, Merchant $merchant): bool
    {
        return $this->update($user, $merchant);
    }

    public function manageStores(User $user, Merchant $merchant): bool
    {
        return $this->update($user, $merchant);
    }

    public function managePayouts(User $user, Merchant $merchant): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $merchant->hasOwner($user);
    }

    public function manageTeam(User $user, Merchant $merchant): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $merchant->hasOwner($user);
    }

    public function delete(User $user, Merchant $merchant): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $merchant->hasOwner($user);
    }
}
