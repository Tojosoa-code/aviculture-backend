<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BatimentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'capacite' => $this->capacite,
            'etat' => $this->etat,
            'lot_actif' => $this->whenLoaded('lots', fn () => $this->lots->first()?->nom),
            'peut_supprimer' => ! $this->lots()->exists(),
        ];
    }
}
