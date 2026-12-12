<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActiviteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lot_id' => $this->lot_id,
            'date' => $this->date->toDateString(),
            'type' => $this->type,
            'description' => $this->description,
            'cout' => (float) $this->cout,
            'par' => $this->whenLoaded('user', fn () => $this->user->name),
        ];
    }
}
