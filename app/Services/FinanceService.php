<?php

namespace App\Services;

use App\Models\Depense;
use App\Models\Recette;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function enregistrerDepense(User $user, array $data): Depense
    {
        $depense = $user->exploitation->depenses()->create($data);

        DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));

        return $depense;
    }

    public function enregistrerRecette(User $user, array $data): Recette
    {
        $recette = Recette::create($data);

        DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));

        return $recette;
    }

    public function annulerDepense(Depense $depense, User $user, string $motif): Depense
    {
        return DB::transaction(function () use ($depense, $user, $motif) {
            $depense = Depense::whereKey($depense->id)->lockForUpdate()->firstOrFail();
            if ($depense->exploitation_id !== $user->exploitation_id) {
                abort(404);
            }
            if ($depense->annulee_at) {
                throw \Illuminate\Validation\ValidationException::withMessages(['depense' => ['Cette dépense est déjà annulée.']]);
            }
            $depense->forceFill(['annulee_at' => now(), 'annulee_par' => $user->id, 'motif_annulation' => $motif])->save();
            DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));
            return $depense;
        });
    }

    public function annulerRecette(Recette $recette, User $user, string $motif): Recette
    {
        return DB::transaction(function () use ($recette, $user, $motif) {
            $recette = Recette::whereKey($recette->id)->lockForUpdate()->firstOrFail();
            if ($recette->lot->batiment->exploitation_id !== $user->exploitation_id) {
                abort(404);
            }
            if ($recette->annulee_at) {
                throw \Illuminate\Validation\ValidationException::withMessages(['recette' => ['Cette recette est déjà annulée.']]);
            }
            $recette->forceFill(['annulee_at' => now(), 'annulee_par' => $user->id, 'motif_annulation' => $motif])->save();
            DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));
            return $recette;
        });
    }

}
