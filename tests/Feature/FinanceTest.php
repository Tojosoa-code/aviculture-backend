<?php

namespace Tests\Feature;

use App\Models\Lot;

class FinanceTest extends ApiTestCase
{
    private function donneesDepense(array $surcharge = []): array
    {
        return array_merge([
            'date' => '2026-12-10',
            'libelle' => 'Achat de désinfectant',
            'montant' => 25000,
            'categorie' => 'soins',
        ], $surcharge);
    }

    public function test_un_technicien_n_a_pas_acces_aux_finances(): void
    {
        $this->connecte('technicien@soa.test');

        $this->getJson('/api/depenses')->assertForbidden();
        $this->getJson('/api/recettes')->assertForbidden();
        $this->postJson('/api/depenses', $this->donneesDepense())->assertForbidden();
    }

    public function test_les_depenses_se_filtrent_par_categorie_et_se_recherchent(): void
    {
        $this->connecte('responsable@soa.test');

        $this->getJson('/api/depenses?categorie=achat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.libelle', 'Achat de poussins');

        $this->getJson('/api/depenses?q=toiture')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.categorie', 'entretien');
    }

    public function test_les_depenses_se_trient_par_montant(): void
    {
        $this->connecte('responsable@soa.test');

        $reponse = $this->getJson('/api/depenses?tri=montant&ordre=desc')->assertOk();

        $this->assertEquals(750000, $reponse->json('data.0.montant'));
        $this->assertEquals(120000, $reponse->json('data.1.montant'));
    }

    public function test_une_depense_met_a_jour_le_tableau_de_bord(): void
    {
        $this->connecte('responsable@soa.test');

        $avant = $this->getJson('/api/tableau-de-bord')->json('finances.marge');
        $this->assertEquals(-820000, $avant);

        $this->postJson('/api/depenses', $this->donneesDepense())->assertCreated();

        $apres = $this->getJson('/api/tableau-de-bord')->json('finances.marge');
        $this->assertEquals(-845000, $apres);
    }

    public function test_une_depense_ne_peut_pas_etre_imputee_au_lot_d_une_autre_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $lotTiana = Lot::where('nom', 'Lot Tiana 01')->firstOrFail();

        $this->postJson('/api/depenses', $this->donneesDepense(['lot_id' => $lotTiana->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lot_id');
    }

    public function test_une_recette_est_enregistree_pour_un_lot_de_la_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $lot = Lot::where('nom', 'Lot Soa 01')->firstOrFail();

        $this->postJson('/api/recettes', [
            'lot_id' => $lot->id,
            'date' => '2026-12-10',
            'libelle' => 'Vente de poulets',
            'montant' => 300000,
            'source' => 'vente_poulets',
        ])->assertCreated();

        $this->getJson('/api/recettes')->assertOk()->assertJsonCount(2, 'data');
    }
}
