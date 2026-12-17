<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Lot;
use App\Models\Vaccination;
use App\Services\RegistreService;
use Database\Seeders\DonneesDemoSeeder;

class DonneesDemoTest extends ApiTestCase
{
    private Exploitation $ferme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DonneesDemoSeeder::class);
        $this->ferme = Exploitation::where('nom', 'Ferme Mirana')->firstOrFail();
    }

    public function test_la_ferme_de_demonstration_est_complete(): void
    {
        $this->assertSame(4, $this->ferme->batiments()->count());
        $this->assertSame(4, $this->ferme->users()->count());
        $this->assertSame(4, $this->ferme->lots()->count());
        $this->assertSame(3, $this->ferme->lots()->where('lots.statut', 'en_cours')->count());
        $this->assertSame(7, $this->ferme->intrants()->count());
        $this->assertGreaterThan(0, $this->ferme->depenses()->count());
    }

    public function test_les_stocks_ne_sont_jamais_negatifs_et_un_intrant_est_critique(): void
    {
        $intrants = $this->ferme->intrants()->get();

        $this->assertTrue($intrants->every(fn ($i) => (float) $i->quantite_disponible >= 0));

        $desinfectant = Intrant::where('nom', 'Désinfectant')->firstOrFail();
        $this->assertLessThanOrEqual((float) $desinfectant->seuil_minimum, (float) $desinfectant->quantite_disponible);
    }

    public function test_les_vaccinations_couvrent_tous_les_etats(): void
    {
        $etats = Vaccination::whereHas('lot.batiment', fn ($q) => $q->where('exploitation_id', $this->ferme->id))
            ->get()
            ->pluck('etat')
            ->unique()
            ->all();

        foreach (['a_venir', 'en_retard', 'fait', 'fait_en_retard'] as $etat) {
            $this->assertContains($etat, $etats);
        }
    }

    public function test_le_registre_signe_de_la_ferme_est_intact(): void
    {
        $resultat = app(RegistreService::class)->verifier($this->ferme->id);

        $this->assertTrue($resultat['valide'], json_encode($resultat['anomalies']));
        $this->assertGreaterThan(10, $resultat['total']);
    }

    public function test_le_seeder_peut_etre_relance_sans_doublon(): void
    {
        $this->seed(DonneesDemoSeeder::class);

        $this->assertSame(1, Exploitation::where('nom', 'Ferme Mirana')->count());
        $this->assertSame(4, Lot::whereHas('batiment', fn ($q) => $q->where('exploitation_id', $this->ferme->id))->count());
    }

    public function test_les_comptes_de_demonstration_se_connectent(): void
    {
        $this->postJson('/api/login', ['email' => 'responsable@mirana.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.exploitation', 'Ferme Mirana');
    }
}
