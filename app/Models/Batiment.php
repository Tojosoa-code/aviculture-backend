<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batiment extends Model
{
    protected $fillable = ['exploitation_id', 'code', 'nom', 'capacite', 'etat'];

    public function exploitation(): BelongsTo
    {
        return $this->belongsTo(Exploitation::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class);
    }
}
