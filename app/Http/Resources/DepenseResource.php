<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lot_id' => $this->lot_id,
            'date' => $this->date->toDateString(),
            'libelle' => $this->libelle,
            'montant' => (float) $this->montant,
            'categorie' => $this->categorie,
            'annulee_at' => $this->annulee_at?->toDateTimeString(),
            'motif_annulation' => $this->motif_annulation,
        ];
    }
}
