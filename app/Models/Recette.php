<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recette extends Model
{
    protected $fillable = ['lot_id', 'date', 'libelle', 'montant', 'source'];

    protected function casts(): array
    {
        return [
            'annulee_at' => 'datetime',
            'date' => 'date',
            'montant' => 'decimal:2',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
