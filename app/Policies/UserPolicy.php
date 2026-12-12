<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrateur);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrateur);
    }

    public function update(User $user, User $cible): bool
    {
        return $user->hasRole(Role::Administrateur)
            && $cible->exploitation_id === $user->exploitation_id;
    }
}
