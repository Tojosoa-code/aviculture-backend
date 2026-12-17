<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VaccinationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lot_id' => $this->lot_id,
            'intrant' => $this->whenLoaded('intrant', fn() => [
                'id' => $this->intrant->id,
                'nom' => $this->intrant->nom,
            ]),
            'age_prevu_jours' => $this->age_prevu_jours,
            'date_limite' => $this->date_limite->toDateString(),
            'date_realisee' => $this->date_realisee?->toDateString(),
            'statut' => $this->statut,
            'etat' => $this->etat,
            'peut_annuler' => $this->date_realisee === null && $this->statut !== 'annule',
        ];
    }
}
