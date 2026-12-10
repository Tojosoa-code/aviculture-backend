<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class VaccinationsEnRetardNotification extends Notification
{
    public function __construct(public Collection $vaccinations) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $liste = $this->vaccinations
            ->map(fn($v) => "{$v->intrant->nom} / {$v->lot->nom} (limite {$v->date_limite->toDateString()})")
            ->implode(' ; ');

        return [
            'type' => 'vaccinations_en_retard',
            'nombre' => $this->vaccinations->count(),
            'message' => "{$this->vaccinations->count()} vaccination(s) en retard : {$liste}.",
        ];
    }
}
