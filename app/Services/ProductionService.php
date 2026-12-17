<?php

namespace App\Services;

use App\Models\Lot;
use App\Models\Production;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public const UNITES = [
        'poulets' => ['pieces'],
        'poids_vif' => ['kg'],
        'oeufs' => ['pieces'],
        'fumier' => ['kg'],
    ];

    public function __construct(private DashboardService $dashboard) {}

    public function enregistrer(Lot $lot, array $data): Production
    {
        if ($data['nature'] === 'oeufs' && $lot->type_production !== 'ponte') {
            throw ValidationException::withMessages([
                'nature' => ['Les œufs ne se produisent que dans un lot de ponte.'],
            ]);
        }

        return $lot->productions()->create($data);
    }

    public function annuler(Production $production, User $user, string $motif): Production
    {
        return DB::transaction(function () use ($production, $user, $motif) {
            $production = Production::whereKey($production->id)->lockForUpdate()->firstOrFail();
            if ($production->annulee_at) {
                throw ValidationException::withMessages(['production' => ['Cette production est déjà annulée.']]);
            }

            $production->forceFill([
                'annulee_at' => now(),
                'annulee_par' => $user->id,
                'motif_annulation' => $motif,
            ])->save();
            DB::afterCommit(fn () => $this->dashboard->invalider($production->lot->batiment->exploitation_id));

            return $production;
        });
    }

}
