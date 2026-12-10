<?php

namespace App\Jobs;

use App\Enums\Role;
use App\Models\User;
use App\Models\Vaccination;
use App\Notifications\VaccinationsEnRetardNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class VerifierVaccinationsEnRetard implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $enRetard = Vaccination::whereNull('date_realisee')
            ->whereDate('date_limite', '<', now()->toDateString())
            ->with(['lot.batiment', 'intrant'])
            ->get();

        $parFerme = $enRetard->groupBy(fn($v) => $v->lot->batiment->exploitation_id);

        foreach ($parFerme as $exploitationId => $vaccinations) {
            $destinataires = User::where('exploitation_id', $exploitationId)
                ->whereIn('role', [Role::Administrateur->value, Role::Responsable->value])
                ->get();

            Notification::send($destinataires, new VaccinationsEnRetardNotification($vaccinations));
        }

        Log::info('Vérification des vaccinations en retard', [
            'en_retard' => $enRetard->count(),
            'exploitations' => $parFerme->count(),
        ]);
    }
}
