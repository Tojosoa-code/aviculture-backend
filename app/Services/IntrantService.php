<?php

namespace App\Services;

use App\Models\Intrant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IntrantService
{
    public function __construct(private DashboardService $dashboard) {}

    public function changerEtat(Intrant $intrant, User $user, bool $actif): Intrant
    {
        if ($intrant->exploitation_id !== $user->exploitation_id) {
            abort(404);
        }

        return DB::transaction(function () use ($intrant, $user, $actif) {
            $intrant = Intrant::whereKey($intrant->id)->lockForUpdate()->firstOrFail();

            if (! $actif && $intrant->categorie === 'vaccin') {
                $vaccinationEnAttente = $intrant->vaccinations()
                    ->whereNull('date_realisee')
                    ->where('statut', '!=', 'annule')
                    ->exists();

                if ($vaccinationEnAttente) {
                    throw ValidationException::withMessages([
                        'intrant' => ['Ce vaccin possède des vaccinations programmées. Réalisez-les ou annulez-les avant d’archiver cet intrant.'],
                    ]);
                }
            }

            $intrant->update(['actif' => $actif]);
            DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));
            return $intrant->refresh();
        });
    }

    public function supprimer(Intrant $intrant, User $user): void
    {
        DB::transaction(function () use ($intrant, $user) {
            $intrant = Intrant::whereKey($intrant->id)->lockForUpdate()->firstOrFail();
            if ($intrant->exploitation_id !== $user->exploitation_id) {
                abort(404);
            }

            if ((float) $intrant->quantite_disponible !== 0.0
                || $intrant->mouvementStocks()->exists()
                || $intrant->vaccinations()->exists()) {
                throw ValidationException::withMessages([
                    'intrant' => ['Cet intrant possède un stock ou un historique. Archivez-le plutôt que de le supprimer.'],
                ]);
            }

            $intrant->delete();
            DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));
        });
    }
}
