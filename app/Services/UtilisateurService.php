<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UtilisateurService
{
    public function creer(User $admin, array $data): User
    {
        return User::create(array_merge($data, [
            'exploitation_id' => $admin->exploitation_id,
        ]));
    }

    public function modifier(User $cible, array $data): User
    {
        return DB::transaction(function () use ($cible, $data) {
            $administrateurs = User::where('exploitation_id', $cible->exploitation_id)
                ->where('role', Role::Administrateur->value)
                ->lockForUpdate()
                ->get();

            $retireLeRole = isset($data['role'])
                && $data['role'] !== Role::Administrateur->value
                && $administrateurs->contains('id', $cible->id);

            if ($retireLeRole && $administrateurs->count() <= 1) {
                throw ValidationException::withMessages([
                    'role' => ['Une exploitation doit garder au moins un administrateur.'],
                ]);
            }

            $cible->update($data);

            return $cible;
        });
    }
}
