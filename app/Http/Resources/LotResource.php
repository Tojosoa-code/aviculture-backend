<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'date_debut' => $this->date_debut->toDateString(),
            'date_fin_prevue' => $this->date_fin_prevue->toDateString(),
            'effectif_initial' => $this->effectif_initial,
            'type_production' => $this->type_production,
            'statut' => $this->statut,
            'peut_cloturer' => $this->statut === 'en_cours',
            'batiment' => $this->whenLoaded('batiment', fn() => [
                'id' => $this->batiment->id,
                'nom' => $this->batiment->nom,
            ]),
        ];
    }
}
