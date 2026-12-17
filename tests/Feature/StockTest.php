<?php

namespace Tests\Feature;

use App\Events\StockCritique;
use App\Models\Intrant;
use App\Models\MouvementStock;
use Illuminate\Support\Facades\Event;

class StockTest extends ApiTestCase
{
    private function vaccin(): Intrant
    {
        return Intrant::where('nom', 'Vaccin exemple')->firstOrFail();
    }

    public function test_une_sortie_superieure_au_stock_est_refusee_sans_rien_modifier(): void
    {
        $this->connecte('responsable@soa.test');
        $vaccin = $this->vaccin();
        $mouvementsAvant = MouvementStock::count();

        $this->postJson("/api/intrants/{$vaccin->id}/mouvements", ['type' => 'sortie', 'quantite' => 500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantite');

        $this->assertEquals(200, $vaccin->fresh()->quantite_disponible);
        $this->assertSame($mouvementsAvant, MouvementStock::count());
    }

    public function test_le_stock_est_toujours_egal_a_la_somme_de_ses_mouvements(): void
    {
        $this->connecte('responsable@soa.test');
        $vaccin = $this->vaccin();

        $this->postJson("/api/intrants/{$vaccin->id}/mouvements", ['type' => 'entree', 'quantite' => 50])
            ->assertCreated();
        $this->postJson("/api/intrants/{$vaccin->id}/mouvements", ['type' => 'sortie', 'quantite' => 30])
            ->assertCreated();

        $somme = MouvementStock::where('intrant_id', $vaccin->id)
            ->get()
            ->sum(fn($m) => $m->type->signe() * (float) $m->quantite);

        $this->assertEquals($somme, $vaccin->fresh()->quantite_disponible);
    }

    public function test_le_franchissement_du_seuil_declenche_l_evenement_stock_critique(): void
    {
        Event::fake([StockCritique::class]);
        $this->connecte('responsable@soa.test');
        $vaccin = $this->vaccin();

        $this->postJson("/api/intrants/{$vaccin->id}/mouvements", ['type' => 'sortie', 'quantite' => 10])
            ->assertCreated();
        Event::assertNotDispatched(StockCritique::class);

        $this->postJson("/api/intrants/{$vaccin->id}/mouvements", ['type' => 'sortie', 'quantite' => 150])
            ->assertCreated();
        Event::assertDispatched(StockCritique::class);
    }

    public function test_un_utilisateur_peut_consulter_l_historique_des_mouvements_de_son_intrant(): void
    {
        $this->connecte('responsable@soa.test');
        $vaccin = $this->vaccin();

        $reponse = $this->getJson("/api/intrants/{$vaccin->id}/mouvements")
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id', 'intrant_id', 'type', 'quantite', 'date', 'activite',
                ]],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $this->assertGreaterThanOrEqual(2, count($reponse->json('data')));
        $this->assertSame('consommation', $reponse->json('data.0.type'));
        $this->assertSame('Lot Soa 01', $reponse->json('data.0.activite.lot'));
    }

    public function test_un_utilisateur_ne_peut_pas_consulter_l_historique_d_un_intrant_d_une_autre_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $fermeTiana = \App\Models\Exploitation::where('nom', 'Ferme Tiana')->firstOrFail();
        $intrantTiana = $fermeTiana->intrants()->create([
            'nom' => 'Aliment Tiana',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_disponible' => 100,
            'seuil_minimum' => 20,
        ]);

        $this->getJson("/api/intrants/{$intrantTiana->id}/mouvements")
            ->assertForbidden();
    }
}
