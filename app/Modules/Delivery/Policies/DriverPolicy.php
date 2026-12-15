<?php

namespace App\Modules\Delivery\Policies;

use App\Models\User;
use App\Modules\Delivery\Models\Driver;
use Illuminate\Auth\Access\HandlesAuthorization;

class DriverPolicy
{
    use HandlesAuthorization;

    public function view(User $user, Driver $driver): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $driver->user_id !== null && $driver->user_id === $user->id;
    }

    public function update(User $user, Driver $driver): bool
    {
        return $this->view($user, $driver);
    }
}
