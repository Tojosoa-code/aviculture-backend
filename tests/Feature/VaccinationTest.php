<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Intrant;
use App\Models\Lot;
use App\Models\Vaccination;

class VaccinationTest extends ApiTestCase
{
    private function vaccination(int $age): Vaccination
    {
        return Vaccination::where('age_prevu_jours', $age)->firstOrFail();
    }

    private function vaccin(): Intrant
    {
        return Intrant::where('nom', 'Vaccin exemple')->firstOrFail();
    }

    public function test_l_etat_est_calcule_selon_la_date_limite(): void
    {
        $this->connecte('responsable@soa.test');
        $lot = Lot::where('nom', 'Lot Soa 01')->firstOrFail();

        $donnees = $this->getJson("/api/lots/{$lot->id}/vaccinations")->assertOk()->json('data');
        $etats = collect($donnees)->pluck('etat', 'age_prevu_jours');

        $this->assertSame('en_retard', $etats[3]);
        $this->assertSame('fait', $etats[14]);
        $this->assertSame('a_venir', $etats[30]);
    }

    public function test_realiser_une_vaccination_cree_l_activite_et_consomme_le_stock(): void
    {
        $this->connecte('technicien@soa.test');
        $vaccination = $this->vaccination(30);
        $activitesAvant = Activite::count();

        $this->postJson("/api/vaccinations/{$vaccination->id}/realiser", ['quantite' => 30])
            ->assertOk()
            ->assertJsonPath('data.statut', 'fait')
            ->assertJsonPath('data.etat', 'fait');

        $this->assertSame($activitesAvant + 1, Activite::count());
        $this->assertEquals(170, $this->vaccin()->quantite_disponible);
        $this->assertNotNull($vaccination->fresh()->activite_id);
    }

    public function test_un_stock_insuffisant_annule_toute_l_operation(): void
    {
        $this->connecte('technicien@soa.test');
        $vaccination = $this->vaccination(30);
        $activitesAvant = Activite::count();

        $this->postJson("/api/vaccinations/{$vaccination->id}/realiser", ['quantite' => 500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite');

        $this->assertSame($activitesAvant, Activite::count());
        $this->assertNull($vaccination->fresh()->date_realisee);
        $this->assertEquals(200, $this->vaccin()->quantite_disponible);
    }

    public function test_une_vaccination_deja_faite_ne_peut_pas_etre_refaite(): void
    {
        $this->connecte('technicien@soa.test');
        $vaccination = $this->vaccination(14);

        $this->postJson("/api/vaccinations/{$vaccination->id}/realiser", ['quantite' => 5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('vaccination');
    }
}
