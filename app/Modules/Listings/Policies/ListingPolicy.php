<?php

namespace App\Modules\Listings\Policies;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use Illuminate\Auth\Access\HandlesAuthorization;

class ListingPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Listing $listing): bool
    {
        if ($user->hasRole('super_admin') || $user->can('moderate-catalog')) {
            return true;
        }

        return $listing->merchant->hasMember($user);
    }

    public function update(User $user, Listing $listing): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $listing->merchant->members()
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'manager', 'staff'])
            ->where('status', 'active')
            ->exists();
    }

    public function publish(User $user, Listing $listing): bool
    {
        return $this->update($user, $listing);
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $this->update($user, $listing);
    }
}
