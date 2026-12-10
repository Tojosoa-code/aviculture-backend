<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IntrantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'categorie' => $this->categorie,
            'unite' => $this->unite,
            'quantite_disponible' => (float) $this->quantite_disponible,
            'seuil_minimum' => (float) $this->seuil_minimum,
        ];
    }
}
