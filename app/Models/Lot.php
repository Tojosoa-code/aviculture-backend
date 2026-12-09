<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lot extends Model
{
    protected $fillable = [
        'batiment_id',
        'nom',
        'date_debut',
        'date_fin_prevue',
        'effectif_initial',
        'type_production',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin_prevue' => 'date',
        ];
    }

    public function batiment(): BelongsTo
    {
        return $this->belongsTo(Batiment::class);
    }

    public function activites(): HasMany
    {
        return $this->hasMany(Activite::class);
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function recettes(): HasMany
    {
        return $this->hasMany(Recette::class);
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class);
    }
}
