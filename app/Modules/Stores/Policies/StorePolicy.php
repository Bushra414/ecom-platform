<?php

namespace App\Modules\Stores\Policies;

use App\Models\User;
use App\Modules\Stores\Models\Store;
use Illuminate\Auth\Access\HandlesAuthorization;

class StorePolicy
{
    use HandlesAuthorization;

    public function view(User $user, Store $store): bool
    {
        if ($user->hasRole('super_admin') || $user->can('manage-markets')) {
            return true;
        }

        return $store->merchant->hasMember($user);
    }

    public function update(User $user, Store $store): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $store->merchant->members()
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'manager', 'staff'])
            ->where('status', 'active')
            ->exists();
    }

    public function manageHours(User $user, Store $store): bool
    {
        return $this->update($user, $store);
    }

    public function manageLocation(User $user, Store $store): bool
    {
        return $this->update($user, $store);
    }

    public function delete(User $user, Store $store): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $store->merchant->hasOwner($user);
    }
}
