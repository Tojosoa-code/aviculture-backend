<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vaccination extends Model
{
    protected $fillable = [
        'lot_id',
        'intrant_id',
        'activite_id',
        'age_prevu_jours',
        'date_limite',
        'date_realisee',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_limite' => 'date',
            'date_realisee' => 'date',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class);
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }
}
