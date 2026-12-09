<?php

namespace App\Policies;

use App\Models\Lot;
use App\Models\User;

class LotPolicy
{
    public function view(User $user, Lot $lot): bool
    {
        return $lot->batiment->exploitation_id === $user->exploitation_id;
    }
}
