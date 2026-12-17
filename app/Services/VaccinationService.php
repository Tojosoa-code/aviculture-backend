<?php

namespace App\Services;

use App\Enums\TypeMouvement;
use App\Models\Activite;
use App\Models\Lot;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VaccinationService
{
    public function __construct(
        private StockService $stock,
        private DashboardService $dashboard,
        private RegistreService $registre,
    ) {
    }

    public function programmer(Lot $lot, int $intrantId, int $ageJours): Vaccination
    {
        $vaccination = $lot->vaccinations()->create([
            'intrant_id' => $intrantId,
            'age_prevu_jours' => $ageJours,
            'date_limite' => $lot->date_debut->copy()->addDays($ageJours),
            'statut' => 'prevu',
        ]);

        DB::afterCommit(fn () => $this->dashboard->invalider($lot->batiment->exploitation_id));

        return $vaccination;
    }

    public function realiser(Vaccination $vaccination, User $user, float $quantite): Vaccination
    {
        return DB::transaction(function () use ($vaccination, $user, $quantite) {
            $vaccination = Vaccination::whereKey($vaccination->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($vaccination->date_realisee !== null) {
                throw ValidationException::withMessages([
                    'vaccination' => ['Cette vaccination est déjà enregistrée comme faite.'],
                ]);
            }

            $activite = Activite::create([
                'lot_id' => $vaccination->lot_id,
                'user_id' => $user->id,
                'date' => now()->toDateString(),
                'type' => 'vaccination',
                'description' => 'Vaccination : ' . $vaccination->intrant->nom,
            ]);

            $this->stock->enregistrer(
                $vaccination->intrant,
                TypeMouvement::Consommation,
                $quantite,
                $activite,
            );

            $vaccination->update([
                'activite_id' => $activite->id,
                'date_realisee' => now()->toDateString(),
                'statut' => 'fait',
            ]);

            // Le maillon est ajouté au registre signé dans la MÊME transaction :
            // si le stock est insuffisant, rien n'est enregistré, pas même un rang.
            $this->registre->sceller($vaccination, $user, $quantite);

            DB::afterCommit(fn () => $this->dashboard->invalider($vaccination->lot->batiment->exploitation_id));

            return $vaccination;
        });
    }

    public function annuler(Vaccination $vaccination, User $user): Vaccination
    {
        return DB::transaction(function () use ($vaccination, $user) {
            $vaccination = Vaccination::whereKey($vaccination->id)->lockForUpdate()->firstOrFail();
            if ($vaccination->lot->batiment->exploitation_id !== $user->exploitation_id) {
                abort(404);
            }
            if ($vaccination->date_realisee !== null || $vaccination->rang !== null || $vaccination->empreinte !== null) {
                throw ValidationException::withMessages([
                    'vaccination' => ['Une vaccination réalisée et signée ne peut pas être annulée.'],
                ]);
            }
            if ($vaccination->statut === 'annule') {
                throw ValidationException::withMessages(['vaccination' => ['Cette vaccination est déjà annulée.']]);
            }

            $vaccination->update(['statut' => 'annule']);
            DB::afterCommit(fn () => $this->dashboard->invalider($vaccination->lot->batiment->exploitation_id));
            return $vaccination;
        });
    }

}
