<?php

namespace Tests\Feature;

use App\Models\Vaccination;
use App\Services\RegistreService;
use Illuminate\Support\Facades\DB;

class RegistreTest extends ApiTestCase
{
    private function vaccination(int $age): Vaccination
    {
        return Vaccination::where('age_prevu_jours', $age)->firstOrFail();
    }

    private function realiser(int $age, float $quantite = 10): void
    {
        $this->connecte('technicien@soa.test');
        $this->postJson("/api/vaccinations/{$this->vaccination($age)->id}/realiser", ['quantite' => $quantite])
            ->assertOk();
    }

    private function verification(): array
    {
        $this->connecte('responsable@soa.test');

        return $this->getJson('/api/registre-vaccinations/verification')->assertOk()->json();
    }

    public function test_la_vaccination_du_seeder_est_le_premier_maillon(): void
    {
        $premier = $this->vaccination(14);

        $this->assertSame(1, (int) $premier->rang);
        $this->assertSame(RegistreService::GENESE, $premier->empreinte_precedente);
        $this->assertSame(64, strlen($premier->empreinte));
        $this->assertSame(64, strlen($premier->signature));
        $this->assertEquals(20, $premier->quantite_utilisee);
    }

    public function test_chaque_nouvelle_realisation_s_accroche_au_maillon_precedent(): void
    {
        $this->realiser(30, 30);

        $premier = $this->vaccination(14);
        $second = $this->vaccination(30);

        $this->assertSame(2, (int) $second->rang);
        $this->assertSame($premier->empreinte, $second->empreinte_precedente);
        $this->assertEquals(30, $second->quantite_utilisee);
        $this->assertNotNull($second->realisee_par);
    }

    public function test_un_registre_intact_est_valide(): void
    {
        $this->realiser(30);

        $resultat = $this->verification();

        $this->assertTrue($resultat['valide']);
        $this->assertSame(2, $resultat['total']);
        $this->assertSame([], $resultat['anomalies']);
        $this->assertSame($this->vaccination(30)->empreinte, $resultat['derniere_empreinte']);
    }

    public function test_une_realisation_refusee_ne_consomme_pas_de_rang(): void
    {
        $this->connecte('technicien@soa.test');

        $this->postJson("/api/vaccinations/{$this->vaccination(30)->id}/realiser", ['quantite' => 500])
            ->assertUnprocessable();

        $this->assertSame(1, Vaccination::whereNotNull('rang')->count());
        $this->assertNull($this->vaccination(30)->rang);
    }

    public function test_modifier_une_quantite_en_base_est_detecte(): void
    {
        DB::table('vaccinations')->where('id', $this->vaccination(14)->id)->update(['quantite_utilisee' => 1]);

        $resultat = $this->verification();

        $this->assertFalse($resultat['valide']);
        $this->assertSame('contenu_modifie', $resultat['anomalies'][0]['type']);
        $this->assertSame(1, $resultat['anomalies'][0]['rang']);
    }

    public function test_refaire_l_empreinte_sans_la_cle_ne_suffit_pas(): void
    {
        $this->realiser(30);

        // Le fraudeur modifie la quantité puis recalcule proprement l'empreinte du maillon 1.
        $id = $this->vaccination(14)->id;
        DB::table('vaccinations')->where('id', $id)->update(['quantite_utilisee' => 1]);
        $modifie = Vaccination::findOrFail($id);
        DB::table('vaccinations')->where('id', $id)->update([
            'empreinte' => app(RegistreService::class)->empreinte($modifie),
        ]);

        $types = collect($this->verification()['anomalies'])->pluck('type', 'rang');

        $this->assertSame('signature_invalide', $types[1]);
        $this->assertSame('chainage_rompu', $types[2]);
    }

    public function test_supprimer_un_maillon_du_milieu_est_detecte(): void
    {
        $this->realiser(3);
        $this->realiser(30);

        DB::table('vaccinations')->where('rang', 2)->delete();

        $types = collect($this->verification()['anomalies'])->pluck('type')->all();

        $this->assertContains('rang_manquant', $types);
        $this->assertContains('chainage_rompu', $types);
    }

    public function test_une_vaccination_validee_hors_registre_est_signalee(): void
    {
        DB::table('vaccinations')->where('id', $this->vaccination(30)->id)->update([
            'date_realisee' => '2026-12-10',
            'statut' => 'fait',
        ]);

        $resultat = $this->verification();

        $this->assertFalse($resultat['valide']);
        $this->assertSame('hors_registre', $resultat['anomalies'][0]['type']);
    }

    public function test_la_liste_du_registre_affiche_les_maillons_les_plus_recents_d_abord(): void
    {
        $this->realiser(30);
        $this->connecte('responsable@soa.test');

        $donnees = $this->getJson('/api/registre-vaccinations')->assertOk()->json('data');

        $this->assertSame([2, 1], array_column($donnees, 'rang'));
        $this->assertSame('Vaccin exemple', $donnees[0]['vaccin']);
        $this->assertSame('Technicien Soa', $donnees[0]['realisee_par']);
    }

    public function test_le_technicien_n_a_pas_acces_au_registre(): void
    {
        $this->connecte('technicien@soa.test');

        $this->getJson('/api/registre-vaccinations')->assertForbidden();
        $this->getJson('/api/registre-vaccinations/verification')->assertForbidden();
    }

    public function test_une_ferme_ne_voit_jamais_la_chaine_d_une_autre(): void
    {
        $this->connecte('responsable@tiana.test');

        $this->getJson('/api/registre-vaccinations')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/registre-vaccinations/verification')
            ->assertOk()
            ->assertJsonPath('valide', true)
            ->assertJsonPath('total', 0);
    }
}
