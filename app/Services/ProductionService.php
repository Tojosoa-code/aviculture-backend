<?php

namespace App\Services;

use App\Models\Lot;
use App\Models\Production;
use Illuminate\Validation\ValidationException;

class ProductionService
{
    public const UNITES = [
        'poulets' => ['pieces'],
        'poids_vif' => ['kg'],
        'oeufs' => ['pieces'],
        'fumier' => ['kg'],
    ];

    public function enregistrer(Lot $lot, array $data): Production
    {
        if ($data['nature'] === 'oeufs' && $lot->type_production !== 'ponte') {
            throw ValidationException::withMessages([
                'nature' => ['Les œufs ne se produisent que dans un lot de ponte.'],
            ]);
        }

        return $lot->productions()->create($data);
    }
}
