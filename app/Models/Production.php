<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Production extends Model
{
    protected $fillable = ['lot_id', 'date', 'nature', 'quantite', 'unite'];

    protected function casts(): array
    {
        return [
            'annulee_at' => 'datetime',
            'date' => 'date',
            'quantite' => 'decimal:2',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }
}
