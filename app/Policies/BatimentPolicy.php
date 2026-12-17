<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Batiment;
use App\Models\User;

class BatimentPolicy
{
    public function view(User $user, Batiment $batiment): bool
    {
        return $batiment->exploitation_id === $user->exploitation_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrateur, Role::Responsable);
    }

    public function delete(User $user, Batiment $batiment): bool
    {
        return $this->view($user, $batiment) && $this->create($user);
    }

    public function update(User $user, Batiment $batiment): bool
    {
        return $this->view($user, $batiment) && $this->create($user);
    }
}
