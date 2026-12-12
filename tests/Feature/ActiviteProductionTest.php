<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Intrant;
use App\Models\Lot;

class ActiviteProductionTest extends ApiTestCase
{
    private function lotSoa(): Lot
    {
        return Lot::where('nom', 'Lot Soa 01')->firstOrFail();
    }

    private function aliment(): Intrant
    {
        return Intrant::where('nom', 'Aliment démarrage')->firstOrFail();
    }

    public function test_une_activite_d_alimentation_consomme_du_stock(): void
    {
        $this->connecte('technicien@soa.test');
        $lot = $this->lotSoa();

        $this->postJson("/api/lots/{$lot->id}/activites", [
            'type' => 'alimentation',
            'intrant_id' => $this->aliment()->id,
            'quantite' => 40,
        ])->assertCreated()->assertJsonPath('data.type', 'alimentation');

        $this->assertEquals(260, $this->aliment()->quantite_disponible);
    }

    public function test_un_stock_insuffisant_annule_l_activite(): void
    {
        $this->connecte('technicien@soa.test');
        $lot = $this->lotSoa();
        $activitesAvant = Activite::count();

        $this->postJson("/api/lots/{$lot->id}/activites", [
            'type' => 'alimentation',
            'intrant_id' => $this->aliment()->id,
            'quantite' => 1000,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantite');

        $this->assertSame($activitesAvant, Activite::count());
        $this->assertEquals(300, $this->aliment()->quantite_disponible);
    }

    public function test_on_ne_peut_pas_enregistrer_une_activite_sur_le_lot_d_une_autre_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $lotTiana = Lot::where('nom', 'Lot Tiana 01')->firstOrFail();

        $this->postJson("/api/lots/{$lotTiana->id}/activites", ['type' => 'nettoyage'])
            ->assertForbidden();
    }

    public function test_une_unite_incoherente_avec_la_nature_est_refusee(): void
    {
        $this->connecte('technicien@soa.test');
        $lot = $this->lotSoa();

        $this->postJson("/api/lots/{$lot->id}/productions", [
            'date' => '2026-12-10',
            'nature' => 'poids_vif',
            'quantite' => 1200,
            'unite' => 'pieces',
        ])->assertUnprocessable()->assertJsonValidationErrors('unite');
    }

    public function test_les_oeufs_sont_refuses_pour_un_lot_de_chair(): void
    {
        $this->connecte('technicien@soa.test');
        $lot = $this->lotSoa();

        $this->postJson("/api/lots/{$lot->id}/productions", [
            'date' => '2026-12-10',
            'nature' => 'oeufs',
            'quantite' => 100,
            'unite' => 'pieces',
        ])->assertUnprocessable()->assertJsonValidationErrors('nature');
    }

    public function test_une_production_valide_est_enregistree(): void
    {
        $this->connecte('technicien@soa.test');
        $lot = $this->lotSoa();

        $this->postJson("/api/lots/{$lot->id}/productions", [
            'date' => '2026-12-10',
            'nature' => 'poulets',
            'quantite' => 480,
            'unite' => 'pieces',
        ])->assertCreated();

        $this->getJson("/api/lots/{$lot->id}/productions")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
