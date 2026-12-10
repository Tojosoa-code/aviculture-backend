<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vaccination;

class VaccinationPolicy
{
    public function realiser(User $user, Vaccination $vaccination): bool
    {
        return $vaccination->lot->batiment->exploitation_id === $user->exploitation_id;
    }
}
