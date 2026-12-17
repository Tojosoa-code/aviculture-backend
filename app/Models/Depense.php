<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Depense extends Model
{
    protected $fillable = ['exploitation_id', 'lot_id', 'date', 'libelle', 'montant', 'categorie'];

    protected function casts(): array
    {
        return [
            'annulee_at' => 'datetime',
            'date' => 'date',
            'montant' => 'decimal:2',
        ];
    }

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
