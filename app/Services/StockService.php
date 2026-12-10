<?php

namespace App\Services;

use App\Enums\TypeMouvement;
use App\Events\StockCritique;
use App\Models\Activite;
use App\Models\Intrant;
use App\Models\MouvementStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
  public function __construct(private DashboardService $dashboard) {}

  public function enregistrer(
    Intrant $intrant,
    TypeMouvement $type,
    float $quantite,
    ?Activite $activite = null,
  ): MouvementStock {
    return DB::transaction(function () use ($intrant, $type, $quantite, $activite) {
      $intrant = Intrant::whereKey($intrant->id)->lockForUpdate()->firstOrFail();

      $ancien = (float) $intrant->quantite_disponible;
      $nouveau = round($ancien + $type->signe() * $quantite, 2);

      if ($nouveau < 0) {
        throw ValidationException::withMessages([
          'quantite' => ["Stock insuffisant : {$intrant->quantite_disponible} {$intrant->unite} disponible(s)."],
        ]);
      }

      $intrant->update(['quantite_disponible' => $nouveau]);

      $mouvement = $intrant->mouvementStocks()->create([
        'activite_id' => $activite?->id,
        'date' => now()->toDateString(),
        'type' => $type,
        'quantite' => $quantite,
      ]);

      $seuil = (float) $intrant->seuil_minimum;

      if ($ancien > $seuil && $nouveau <= $seuil) {
        StockCritique::dispatch($intrant);
      }

      DB::afterCommit(fn() => $this->dashboard->invalider($intrant->exploitation_id));

      return $mouvement;
    });
  }
}
