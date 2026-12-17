<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lot_id' => $this->lot_id,
            'date' => $this->date->toDateString(),
            'nature' => $this->nature,
            'quantite' => (float) $this->quantite,
            'unite' => $this->unite,
            'annulee_at' => $this->annulee_at?->toDateTimeString(),
            'motif_annulation' => $this->motif_annulation,
        ];
    }
}
