<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Exploitation;
use App\Models\Recette;
use App\Models\Vaccination;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
  private const TTL_SECONDES = 300;

  public function statistiques(int $exploitationId): array
  {
    return Cache::remember(
      $this->cle($exploitationId),
      self::TTL_SECONDES,
      fn() => $this->calculer($exploitationId),
    );
  }

  public function invalider(int $exploitationId): void
  {
    Cache::forget($this->cle($exploitationId));
  }

  private function cle(int $exploitationId): string
  {
    return "tableau_de_bord:{$exploitationId}";
  }

  private function calculer(int $exploitationId): array
  {
    $exploitation = Exploitation::findOrFail($exploitationId);
    $deLaFerme = fn($q) => $q->where('exploitation_id', $exploitationId);
    $aujourdhui = now()->toDateString();

    $stocks = $exploitation->intrants()
      ->orderBy('nom')
      ->get()
      ->map(fn($i) => [
        'id' => $i->id,
        'nom' => $i->nom,
        'unite' => $i->unite,
        'quantite_disponible' => (float) $i->quantite_disponible,
        'seuil_minimum' => (float) $i->seuil_minimum,
        'critique' => (float) $i->quantite_disponible <= (float) $i->seuil_minimum,
      ])
      ->values()
      ->all();

    $enRetard = Vaccination::whereNull('date_realisee')
      ->whereDate('date_limite', '<', $aujourdhui)
      ->whereHas('lot.batiment', $deLaFerme)
      ->count();

    $suivies = Vaccination::whereHas('lot.batiment', $deLaFerme)
      ->where(function ($q) use ($aujourdhui) {
        $q->whereNotNull('date_realisee')
          ->orWhereDate('date_limite', '<', $aujourdhui);
      })
      ->get();

    $aTemps = $suivies
      ->filter(fn($v) => $v->date_realisee !== null && $v->date_realisee->lte($v->date_limite))
      ->count();

    $activites = Activite::whereHas('lot.batiment', $deLaFerme)
      ->with(['lot:id,nom', 'user:id,name'])
      ->latest('date')
      ->latest('id')
      ->take(5)
      ->get()
      ->map(fn($a) => [
        'date' => $a->date->toDateString(),
        'type' => $a->type,
        'lot' => $a->lot->nom,
        'par' => $a->user->name,
      ])
      ->values()
      ->all();

    $depenses = (float) $exploitation->depenses()->sum('montant');
    $recettes = (float) Recette::whereHas('lot.batiment', $deLaFerme)->sum('montant');

    $margeParLot = $exploitation->lots()
      ->withSum('recettes', 'montant')
      ->withSum('depenses', 'montant')
      ->get()
      ->map(function ($lot) {
        $r = (float) $lot->recettes_sum_montant;
        $d = (float) $lot->depenses_sum_montant;

        return ['lot' => $lot->nom, 'recettes' => $r, 'depenses' => $d, 'marge' => $r - $d];
      })
      ->values()
      ->all();

    return [
      'batiments' => $exploitation->batiments()->count(),
      'lots_actifs' => $exploitation->lots()->where('lots.statut', 'en_cours')->count(),
      'stocks' => $stocks,
      'alertes' => [
        'stocks_critiques' => count(array_filter($stocks, fn($s) => $s['critique'])),
        'vaccinations_en_retard' => $enRetard,
      ],
      'activites_recentes' => $activites,
      'finances' => [
        'depenses' => $depenses,
        'recettes' => $recettes,
        'marge' => $recettes - $depenses,
      ],
      'marge_par_lot' => $margeParLot,
      'taux_vaccinations_dans_les_delais' => $suivies->isEmpty()
        ? null
        : round($aTemps / $suivies->count() * 100, 1),
      'calcule_le' => now()->toDateTimeString(),
    ];
  }
}
