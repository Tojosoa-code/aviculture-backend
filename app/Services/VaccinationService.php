<?php

namespace App\Services;

use App\Models\Lot;
use App\Models\Vaccination;

class VaccinationService
{
  public function programmer(Lot $lot, int $intrantId, int $ageJours): Vaccination
  {
    return $lot->vaccinations()->create([
      'intrant_id' => $intrantId,
      'age_prevu_jours' => $ageJours,
      'date_limite' => $lot->date_debut->copy()->addDays($ageJours),
      'statut' => 'prevu',
    ]);
  }
}
