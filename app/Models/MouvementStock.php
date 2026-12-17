<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\TypeMouvement;

class MouvementStock extends Model
{
    protected $fillable = ['intrant_id', 'activite_id', 'date', 'type', 'quantite', 'annulation_de_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'quantite' => 'decimal:2',
            'type' => TypeMouvement::class,
        ];
    }

    public function intrant(): BelongsTo
    {
        return $this->belongsTo(Intrant::class);
    }

    public function mouvementAnnule(): BelongsTo
    {
        return $this->belongsTo(self::class, 'annulation_de_id');
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }
}
