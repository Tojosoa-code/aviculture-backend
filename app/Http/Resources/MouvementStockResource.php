<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MouvementStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'intrant_id' => $this->intrant_id,
            'type' => $this->type->value,
            'quantite' => (float) $this->quantite,
            'date' => $this->date->toDateString(),
            'annulation_de_id' => $this->annulation_de_id,
            'activite' => $this->whenLoaded('activite', function ($activite) {
                if (! $activite) {
                    return null;
                }

                return [
                    'type' => $activite->type,
                    'description' => $activite->description,
                    'lot' => $activite->lot?->nom,
                ];
            }),
        ];
    }
}
