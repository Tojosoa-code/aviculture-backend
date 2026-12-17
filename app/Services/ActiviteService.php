<?php

namespace App\Services;

use App\Enums\TypeMouvement;
use App\Models\Activite;
use App\Models\Intrant;
use App\Models\Lot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActiviteService
{
    public function __construct(
        private StockService $stock,
        private DashboardService $dashboard,
    ) {
    }

    public function enregistrer(Lot $lot, User $user, array $data): Activite
    {
        return DB::transaction(function () use ($lot, $user, $data) {
            $activite = Activite::create([
                'lot_id' => $lot->id,
                'user_id' => $user->id,
                'date' => $data['date'] ?? now()->toDateString(),
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'cout' => $data['cout'] ?? 0,
            ]);

            if (! empty($data['intrant_id'])) {
                $this->stock->enregistrer(
                    Intrant::findOrFail($data['intrant_id']),
                    TypeMouvement::Consommation,
                    (float) $data['quantite'],
                    $activite,
                );
            }

            DB::afterCommit(fn () => $this->dashboard->invalider($lot->batiment->exploitation_id));

            return $activite;
        });
    }

    public function annuler(Activite $activite, User $user, string $motif): Activite
    {
        return DB::transaction(function () use ($activite, $user, $motif) {
            $activite = Activite::whereKey($activite->id)->lockForUpdate()->firstOrFail();

            if ($activite->annulee_at) {
                throw \Illuminate\Validation\ValidationException::withMessages(['activite' => ['Cette activité est déjà annulée.']]);
            }

            if ($activite->vaccination()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'activite' => ['Une activité issue d’une vaccination réalisée ne peut pas être annulée. Elle fait partie du registre cryptographique.'],
                ]);
            }

            foreach ($activite->mouvementStocks()->lockForUpdate()->get() as $mouvement) {
                if ($mouvement->annulation_de_id) {
                    continue;
                }

                $typeInverse = match ($mouvement->type->value) {
                    'stock_initial', 'entree' => TypeMouvement::Sortie,
                    'sortie', 'consommation' => TypeMouvement::Entree,
                    default => throw new \LogicException('Type de mouvement non compensable.'),
                };

                $this->stock->enregistrer(
                    $mouvement->intrant,
                    $typeInverse,
                    (float) $mouvement->quantite,
                    $activite,
                    $mouvement,
                );
            }

            $activite->forceFill([
                'annulee_at' => now(),
                'annulee_par' => $user->id,
                'motif_annulation' => $motif,
            ])->save();

            DB::afterCommit(fn () => $this->dashboard->invalider($activite->lot->batiment->exploitation_id));

            return $activite;
        });
    }

}
