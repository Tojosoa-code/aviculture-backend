<?php

namespace App\Services;

use App\Models\Batiment;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatimentService
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function creer(User $user, array $data): Batiment
    {
        return DB::transaction(function () use ($user, $data) {
            $exploitation = Exploitation::whereKey($user->exploitation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->verifierCapaciteTotale($exploitation, (int) $data['capacite'], null);

            $batiment = $exploitation->batiments()->create($data + ['etat' => 'actif']);

            DB::afterCommit(fn () => $this->dashboard->invalider($exploitation->id));

            return $batiment;
        });
    }

    public function modifier(Batiment $batiment, array $data): Batiment
    {
        return DB::transaction(function () use ($batiment, $data) {
            $exploitation = Exploitation::whereKey($batiment->exploitation_id)
                ->lockForUpdate()
                ->firstOrFail();
            $batiment = Batiment::whereKey($batiment->id)->lockForUpdate()->firstOrFail();

            $lotActif = $batiment->lots()->where('statut', 'en_cours')->first();

            if ($lotActif && isset($data['capacite']) && $data['capacite'] < $lotActif->effectif_initial) {
                throw ValidationException::withMessages([
                    'capacite' => ["La capacité ne peut pas être inférieure à l'effectif du lot en cours ({$lotActif->effectif_initial})."],
                ]);
            }

            if ($lotActif && ($data['etat'] ?? $batiment->etat) !== 'actif') {
                throw ValidationException::withMessages([
                    'etat' => ['Un bâtiment qui héberge un lot en cours doit rester actif.'],
                ]);
            }

            if (isset($data['capacite'])) {
                $this->verifierCapaciteTotale($exploitation, (int) $data['capacite'], $batiment->id);
            }

            $batiment->update($data);

            DB::afterCommit(fn () => $this->dashboard->invalider($exploitation->id));

            return $batiment;
        });
    }


    public function supprimer(Batiment $batiment): void
    {
        DB::transaction(function () use ($batiment) {
            $batiment = Batiment::whereKey($batiment->id)->lockForUpdate()->firstOrFail();
            if ($batiment->lots()->exists()) {
                throw ValidationException::withMessages([
                    'batiment' => ['Ce bâtiment possède un historique de lots. Mettez-le hors service plutôt que de le supprimer.'],
                ]);
            }

            $exploitationId = $batiment->exploitation_id;
            $batiment->delete();
            DB::afterCommit(fn () => $this->dashboard->invalider($exploitationId));
        });
    }

    private function verifierCapaciteTotale(Exploitation $exploitation, int $capacite, ?int $exclureId): void
    {
        $autres = (int) $exploitation->batiments()
            ->when($exclureId, fn ($q) => $q->where('id', '!=', $exclureId))
            ->sum('capacite');

        if ($autres + $capacite > $exploitation->capacite) {
            throw ValidationException::withMessages([
                'capacite' => ["La capacité totale des bâtiments dépasserait celle de l'exploitation ({$exploitation->capacite})."],
            ]);
        }
    }
}
