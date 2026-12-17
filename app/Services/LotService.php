<?php

namespace App\Services;

use App\Models\Batiment;
use App\Models\Lot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LotService
{
  public function __construct(private DashboardService $dashboard) {}

  public function creer(array $data): Lot
  {
    return DB::transaction(function () use ($data) {
      $batiment = Batiment::whereKey($data['batiment_id'])
        ->lockForUpdate()
        ->firstOrFail();

      if ($batiment->etat !== 'actif') {
        throw ValidationException::withMessages([
          'batiment_id' => ['Ce bâtiment est hors service.'],
        ]);
      }

      if ($data['effectif_initial'] > $batiment->capacite) {
        throw ValidationException::withMessages([
          'effectif_initial' => ["L'effectif dépasse la capacité du bâtiment ({$batiment->capacite})."],
        ]);
      }

      if ($batiment->lots()->where('statut', 'en_cours')->exists()) {
        throw ValidationException::withMessages([
          'batiment_id' => ['Ce bâtiment a déjà un lot en cours.'],
        ]);
      }

      $lot = $batiment->lots()->create($data + ['statut' => 'en_cours']);

      DB::afterCommit(fn() => $this->dashboard->invalider($batiment->exploitation_id));

      return $lot;
    });
  }

  public function cloturer(Lot $lot): Lot
  {
    return DB::transaction(function () use ($lot) {
      $lot = Lot::whereKey($lot->id)->lockForUpdate()->firstOrFail();

      if ($lot->statut !== 'en_cours') {
        throw ValidationException::withMessages([
          'lot' => ['Ce lot n’est pas actuellement en cours.'],
        ]);
      }

      $vaccinationEnAttente = $lot->vaccinations()
        ->whereNull('date_realisee')
        ->where('statut', '!=', 'annule')
        ->exists();

      if ($vaccinationEnAttente) {
        throw ValidationException::withMessages([
          'lot' => ['Réalisez ou annulez les vaccinations programmées avant de clôturer ce lot.'],
        ]);
      }

      $lot->update(['statut' => 'termine']);
      DB::afterCommit(fn () => $this->dashboard->invalider($lot->batiment->exploitation_id));

      return $lot;
    });
  }
}
