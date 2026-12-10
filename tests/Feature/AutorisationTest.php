<?php

namespace Tests\Feature;

use App\Models\Batiment;
use App\Models\Intrant;
use App\Models\Lot;

class AutorisationTest extends ApiTestCase
{
    public function test_un_technicien_ne_peut_pas_creer_un_lot(): void
    {
        $this->connecte('technicien@soa.test');
        $batiment = Batiment::where('code', 'B2')->firstOrFail();

        $this->postJson('/api/lots', $this->donneesLot($batiment->id))->assertForbidden();
    }

    public function test_un_technicien_ne_peut_pas_programmer_une_vaccination(): void
    {
        $this->connecte('technicien@soa.test');
        $lot = Lot::where('nom', 'Lot Soa 01')->firstOrFail();
        $vaccin = Intrant::where('nom', 'Vaccin exemple')->firstOrFail();

        $this->postJson("/api/lots/{$lot->id}/vaccinations", [
            'intrant_id' => $vaccin->id,
            'age_prevu_jours' => 21,
        ])->assertForbidden();
    }

    public function test_un_technicien_ne_voit_pas_les_finances(): void
    {
        $this->connecte('technicien@soa.test');

        $this->getJson('/api/tableau-de-bord')
            ->assertOk()
            ->assertJsonMissingPath('finances');
    }

    public function test_un_responsable_voit_les_finances(): void
    {
        $this->connecte('responsable@soa.test');

        $reponse = $this->getJson('/api/tableau-de-bord')->assertOk();

        $this->assertEquals(-820000, $reponse->json('finances.marge'));
    }
}
