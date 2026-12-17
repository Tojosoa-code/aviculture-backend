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
            // Seuls les administrateurs actifs comptent pour garantir qu'un compte
            // réellement utilisable conserve toujours l'administration de la ferme.
            $administrateurs = User::where('exploitation_id', $cible->exploitation_id)
                ->where('role', Role::Administrateur->value)
                ->where('actif', true)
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

            if (($data['actif'] ?? true) === false && $cible->id === auth()->id()) {
                throw ValidationException::withMessages(['actif' => ['Vous ne pouvez pas désactiver votre propre compte.']]);
            }

            $desactiveAdmin = array_key_exists('actif', $data) && $data['actif'] === false
                && $cible->role === Role::Administrateur;
            if ($desactiveAdmin && $administrateurs->count() <= 1) {
                throw ValidationException::withMessages(['actif' => ['Impossible de désactiver le dernier administrateur de l’exploitation.']]);
            }

            $cible->update($data);
            if (($data['actif'] ?? true) === false) {
                $cible->tokens()->delete();
            }

            return $cible;
        });
    }
}
