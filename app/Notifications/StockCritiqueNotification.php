<?php

namespace App\Notifications;

use App\Models\Intrant;
use Illuminate\Notifications\Notification;

class StockCritiqueNotification extends Notification
{
    public function __construct(public Intrant $intrant) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'stock_critique',
            'intrant_id' => $this->intrant->id,
            'message' => "Stock critique : {$this->intrant->nom} "
                . "({$this->intrant->quantite_disponible} {$this->intrant->unite}, "
                . "seuil {$this->intrant->seuil_minimum}).",
        ];
    }
}
