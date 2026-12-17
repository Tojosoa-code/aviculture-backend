<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Lot;
use App\Models\User;

class LotPolicy
{
    public function view(User $user, Lot $lot): bool
    {
        return $lot->batiment->exploitation_id === $user->exploitation_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrateur, Role::Responsable);
    }

    public function cloturer(User $user, Lot $lot): bool
    {
        return $this->view($user, $lot) && $user->hasRole(Role::Administrateur, Role::Responsable);
    }

    public function programmerVaccination(User $user, Lot $lot): bool
    {
        return $this->view($user, $lot)
            && $user->hasRole(Role::Administrateur, Role::Responsable);
    }
}
