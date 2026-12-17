<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Activite extends Model
{
    protected $fillable = ['lot_id', 'user_id', 'date', 'type', 'description', 'cout'];

    protected function casts(): array
    {
        return [
            'annulee_at' => 'datetime',
            'date' => 'date',
            'cout' => 'decimal:2',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mouvementStocks(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function vaccination(): HasOne
    {
        return $this->hasOne(Vaccination::class);
    }
}
