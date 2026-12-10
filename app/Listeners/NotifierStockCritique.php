<?php

namespace App\Listeners;

use App\Enums\Role;
use App\Events\StockCritique;
use App\Models\User;
use App\Notifications\StockCritiqueNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotifierStockCritique implements ShouldQueue
{
    public function handle(StockCritique $event): void
    {
        $destinataires = User::where('exploitation_id', $event->intrant->exploitation_id)
            ->whereIn('role', [Role::Administrateur->value, Role::Responsable->value])
            ->get();

        Notification::send($destinataires, new StockCritiqueNotification($event->intrant));

        Log::warning('Stock critique', [
            'intrant_id' => $event->intrant->id,
            'destinataires' => $destinataires->count(),
        ]);
    }
}
