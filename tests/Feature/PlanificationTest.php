<?php

namespace Tests\Feature;

use App\Jobs\VerifierVaccinationsEnRetard;
use App\Models\Intrant;
use App\Models\User;

class PlanificationTest extends ApiTestCase
{
    private function nombreNotifications(string $email): int
    {
        return User::where('email', $email)->firstOrFail()->notifications()->count();
    }

    public function test_le_job_previent_seulement_les_responsables_de_la_ferme_concernee(): void
    {
        (new VerifierVaccinationsEnRetard)->handle();

        $this->assertSame(1, $this->nombreNotifications('responsable@soa.test'));
        $this->assertSame(1, $this->nombreNotifications('admin@soa.test'));
        $this->assertSame(0, $this->nombreNotifications('technicien@soa.test'));
        $this->assertSame(0, $this->nombreNotifications('responsable@tiana.test'));
    }

    public function test_le_tableau_de_bord_est_mis_en_cache_puis_invalide_apres_un_mouvement_de_stock(): void
    {
        $this->connecte('responsable@soa.test');

        $premier = $this->getJson('/api/tableau-de-bord')->json('calcule_le');

        $this->travel(5)->seconds();
        $this->assertSame($premier, $this->getJson('/api/tableau-de-bord')->json('calcule_le'));

        $aliment = Intrant::where('nom', 'Aliment démarrage')->firstOrFail();
        $this->postJson("/api/intrants/{$aliment->id}/mouvements", ['type' => 'entree', 'quantite' => 10])
            ->assertCreated();

        $this->travel(5)->seconds();
        $this->assertNotSame($premier, $this->getJson('/api/tableau-de-bord')->json('calcule_le'));
    }
}
