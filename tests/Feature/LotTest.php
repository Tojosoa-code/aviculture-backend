<?php

namespace Tests\Feature;

use App\Models\Batiment;

class LotTest extends ApiTestCase
{
    public function test_un_responsable_peut_creer_un_lot_dans_un_batiment_libre(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = Batiment::where('code', 'B2')->firstOrFail();

        $this->postJson('/api/lots', $this->donneesLot($batiment->id))
            ->assertCreated()
            ->assertJsonPath('data.statut', 'en_cours');
    }

    public function test_un_batiment_ne_peut_pas_avoir_deux_lots_en_cours(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = Batiment::where('nom', 'Poulailler A')->firstOrFail();

        $this->postJson('/api/lots', $this->donneesLot($batiment->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('batiment_id');
    }

    public function test_l_effectif_ne_peut_pas_depasser_la_capacite_du_batiment(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = Batiment::where('code', 'B2')->firstOrFail();

        $this->postJson('/api/lots', $this->donneesLot($batiment->id, 300))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('effectif_initial');
    }
}
