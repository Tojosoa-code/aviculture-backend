<?php

namespace Tests\Feature;

use App\Models\Batiment;
use App\Models\Lot;

class IsolationTest extends ApiTestCase
{
    public function test_un_utilisateur_ne_voit_que_les_lots_de_sa_ferme(): void
    {
        $this->connecte('responsable@soa.test');

        $this->getJson('/api/lots')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nom', 'Lot Soa 01');
    }

    public function test_un_utilisateur_ne_peut_pas_lire_un_lot_d_une_autre_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $lot = Lot::where('nom', 'Lot Tiana 01')->firstOrFail();

        $this->getJson("/api/lots/{$lot->id}")->assertForbidden();
    }

    public function test_on_ne_peut_pas_creer_un_lot_dans_le_batiment_d_une_autre_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = Batiment::where('nom', 'Poulailler 1')->firstOrFail();

        $this->postJson('/api/lots', $this->donneesLot($batiment->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('batiment_id');
    }

    public function test_le_tableau_de_bord_est_propre_a_chaque_ferme(): void
    {
        $this->connecte('responsable@tiana.test');

        $this->getJson('/api/tableau-de-bord')
            ->assertOk()
            ->assertJsonPath('batiments', 1)
            ->assertJsonCount(0, 'stocks');
    }
}
