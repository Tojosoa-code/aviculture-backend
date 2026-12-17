<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Intrant extends Model
{
    protected $fillable = [
        'exploitation_id',
        'nom',
        'categorie',
        'unite',
        'quantite_disponible',
        'seuil_minimum',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:2',
            'seuil_minimum' => 'decimal:2',
            'actif' => 'boolean',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function mouvementStocks(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }
}
