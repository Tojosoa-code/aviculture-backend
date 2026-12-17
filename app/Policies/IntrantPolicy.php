<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Intrant;
use App\Models\User;

class IntrantPolicy
{
    public function view(User $user, Intrant $intrant): bool
    {
        return $intrant->exploitation_id === $user->exploitation_id;
    }

    public function update(User $user, Intrant $intrant): bool
    {
        return $this->view($user, $intrant) && $user->hasRole(Role::Administrateur, Role::Responsable);
    }

    public function delete(User $user, Intrant $intrant): bool
    {
        return $this->update($user, $intrant);
    }

    public function gererStock(User $user, Intrant $intrant): bool
    {
        return $this->view($user, $intrant)
            && $user->hasRole(Role::Administrateur, Role::Responsable);
    }
}
