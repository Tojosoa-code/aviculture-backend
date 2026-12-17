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
      ->where('actif', true)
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
      ->whereNull('annulee_at')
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

    $depenses = (float) $exploitation->depenses()->whereNull('annulee_at')->sum('montant');
    $recettes = (float) Recette::whereHas('lot.batiment', $deLaFerme)->whereNull('annulee_at')->sum('montant');

    $margeParLot = $exploitation->lots()
      ->withSum(['recettes as recettes_sum_montant' => fn ($q) => $q->whereNull('annulee_at')], 'montant')
      ->withSum(['depenses as depenses_sum_montant' => fn ($q) => $q->whereNull('annulee_at')], 'montant')
      ->get()
      ->map(function ($lot) {
        $r = (float) $lot->recettes_sum_montant;
        $d = (float) $lot->depenses_sum_montant;

        return ['lot' => $lot->nom, 'recettes' => $r, 'depenses' => $d, 'marge' => $r - $d];
      })
      ->values()
      ->all();

    // Tendance réelle sur les six derniers mois pour alimenter le graphique du dashboard.
    // Les agrégats sont calculés ici (et mis en cache avec le reste du tableau de bord),
    // plutôt que d'utiliser des chiffres fictifs côté navigateur.
    $debutTendance = now()->startOfMonth()->subMonths(5)->toDateString();
    $finTendance = now()->endOfMonth()->toDateString();
    $mois = collect(range(0, 5))->map(function ($decalage) {
      $date = now()->startOfMonth()->subMonths(5 - $decalage);
      return [
        'mois' => $date->format('Y-m'),
        'label' => ucfirst($date->locale('fr')->isoFormat('MMM')),
        'depenses' => 0.0,
        'recettes' => 0.0,
      ];
    })->keyBy('mois');

    $exploitation->depenses()
      ->whereNull('annulee_at')
      ->whereBetween('date', [$debutTendance, $finTendance])
      ->get(['date', 'montant'])
      ->each(function ($ligne) use ($mois) {
        $cle = $ligne->date->format('Y-m');
        if ($mois->has($cle)) {
          $moisCourant = $mois->get($cle);
          $moisCourant['depenses'] += (float) $ligne->montant;
          $mois->put($cle, $moisCourant);
        }
      });

    Recette::whereHas('lot.batiment', $deLaFerme)
      ->whereNull('annulee_at')
      ->whereBetween('date', [$debutTendance, $finTendance])
      ->get(['date', 'montant'])
      ->each(function ($ligne) use ($mois) {
        $cle = $ligne->date->format('Y-m');
        if ($mois->has($cle)) {
          $moisCourant = $mois->get($cle);
          $moisCourant['recettes'] += (float) $ligne->montant;
          $mois->put($cle, $moisCourant);
        }
      });

    $tendanceMensuelle = $mois->values()->map(fn ($ligne) => [
      'mois' => $ligne['mois'],
      'label' => $ligne['label'],
      'depenses' => round($ligne['depenses'], 2),
      'recettes' => round($ligne['recettes'], 2),
    ])->all();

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
      'tendance_mensuelle' => $tendanceMensuelle,
      'taux_vaccinations_dans_les_delais' => $suivies->isEmpty()
        ? null
        : round($aTemps / $suivies->count() * 100, 1),
      'calcule_le' => now()->toDateTimeString(),
    ];
  }
}
