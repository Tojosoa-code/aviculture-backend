<?php

namespace Tests\Feature;

use App\Models\Batiment;
use App\Models\Exploitation;
use App\Models\User;

class BatimentUtilisateurTest extends ApiTestCase
{
    private function batiment(string $nom): Batiment
    {
        return Batiment::where('nom', $nom)->firstOrFail();
    }

    public function test_un_technicien_ne_peut_pas_creer_un_batiment(): void
    {
        $this->connecte('technicien@soa.test');

        $this->postJson('/api/batiments', ['code' => 'B3', 'nom' => 'Poulailler C', 'capacite' => 200])
            ->assertForbidden();
    }

    public function test_un_responsable_cree_un_batiment(): void
    {
        $this->connecte('responsable@soa.test');

        $this->postJson('/api/batiments', ['code' => 'B3', 'nom' => 'Poulailler C', 'capacite' => 200])
            ->assertCreated()
            ->assertJsonPath('data.code', 'B3');
    }

    public function test_le_code_d_un_batiment_est_unique_dans_la_ferme(): void
    {
        $this->connecte('responsable@soa.test');

        $this->postJson('/api/batiments', ['code' => 'B1', 'nom' => 'Doublon', 'capacite' => 100])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_la_capacite_totale_ne_peut_pas_depasser_celle_de_l_exploitation(): void
    {
        $this->connecte('responsable@soa.test');

        $this->postJson('/api/batiments', ['code' => 'B3', 'nom' => 'Trop grand', 'capacite' => 1500])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('capacite');
    }

    public function test_la_capacite_ne_peut_pas_descendre_sous_l_effectif_du_lot_en_cours(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = $this->batiment('Poulailler A');

        $this->patchJson("/api/batiments/{$batiment->id}", ['capacite' => 400])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('capacite');
    }

    public function test_un_batiment_avec_un_lot_en_cours_ne_peut_pas_etre_mis_hors_service(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = $this->batiment('Poulailler A');

        $this->patchJson("/api/batiments/{$batiment->id}", ['etat' => 'hors_service'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('etat');
    }

    public function test_un_batiment_hors_service_refuse_un_nouveau_lot(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = $this->batiment('Poulailler B');

        $this->patchJson("/api/batiments/{$batiment->id}", ['etat' => 'hors_service'])->assertOk();

        $this->postJson('/api/lots', $this->donneesLot($batiment->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('batiment_id');
    }

    public function test_on_ne_peut_pas_modifier_le_batiment_d_une_autre_ferme(): void
    {
        $this->connecte('responsable@soa.test');
        $batiment = $this->batiment('Poulailler 1');

        $this->patchJson("/api/batiments/{$batiment->id}", ['nom' => 'Piraté'])->assertForbidden();
    }

    public function test_un_administrateur_cree_un_compte_dans_sa_propre_ferme(): void
    {
        $this->connecte('admin@soa.test');
        $soa = Exploitation::where('nom', 'Ferme Soa')->firstOrFail();
        $tiana = Exploitation::where('nom', 'Ferme Tiana')->firstOrFail();

        $this->postJson('/api/utilisateurs', [
            'name' => 'Nouveau technicien',
            'email' => 'nouveau@soa.test',
            'password' => 'motdepasse1',
            'role' => 'technicien',
            'exploitation_id' => $tiana->id,
        ])->assertCreated();

        $nouveau = User::where('email', 'nouveau@soa.test')->firstOrFail();
        $this->assertSame($soa->id, $nouveau->exploitation_id);
    }

    public function test_un_responsable_ne_peut_pas_creer_de_compte(): void
    {
        $this->connecte('responsable@soa.test');

        $this->postJson('/api/utilisateurs', [
            'name' => 'Intrus',
            'email' => 'intrus@soa.test',
            'password' => 'motdepasse1',
            'role' => 'technicien',
        ])->assertForbidden();
    }

    public function test_le_dernier_administrateur_ne_peut_pas_etre_retrograde(): void
    {
        $admin = $this->connecte('admin@soa.test');

        $this->patchJson("/api/utilisateurs/{$admin->id}", ['role' => 'technicien'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_un_administrateur_ne_peut_pas_modifier_un_utilisateur_d_une_autre_ferme(): void
    {
        $this->connecte('admin@soa.test');
        $cible = User::where('email', 'responsable@tiana.test')->firstOrFail();

        $this->patchJson("/api/utilisateurs/{$cible->id}", ['role' => 'technicien'])->assertForbidden();
    }

    public function test_un_administrateur_change_le_role_d_un_technicien(): void
    {
        $this->connecte('admin@soa.test');
        $technicien = User::where('email', 'technicien@soa.test')->firstOrFail();

        $this->patchJson("/api/utilisateurs/{$technicien->id}", ['role' => 'responsable'])
            ->assertOk()
            ->assertJsonPath('data.role', 'responsable');

        $this->assertSame('responsable', $technicien->fresh()->role->value);
    }
}
