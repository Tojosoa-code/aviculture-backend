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
}
