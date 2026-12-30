<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $account): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Suspend or reactivate. Not themselves, or the last admin could lock everyone out.
     */
    public function changeStatus(User $user, User $account): bool
    {
        return $user->hasRole(UserRole::Admin) && ! $user->is($account);
    }
}
