<?php

namespace Database\Seeders;

use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $fermeA = Exploitation::create([
            'nom' => 'Ferme Soa',
            'localisation' => 'Antsirabe',
            'capacite' => 2000,
        ]);

        $fermeB = Exploitation::create([
            'nom' => 'Ferme Tiana',
            'localisation' => 'Mahajanga',
            'capacite' => 1500,
        ]);

        $batimentA = $fermeA->batiments()->create([
            'code' => 'B1',
            'nom' => 'Poulailler A',
            'capacite' => 600,
        ]);

        $batimentB = $fermeB->batiments()->create([
            'code' => 'B1',
            'nom' => 'Poulailler 1',
            'capacite' => 500,
        ]);

        $batimentA->lots()->create([
            'nom' => 'Lot Soa 01',
            'date_debut' => '2026-12-01',
            'date_fin_prevue' => '2027-01-15',
            'effectif_initial' => 500,
        ]);

        $batimentB->lots()->create([
            'nom' => 'Lot Tiana 01',
            'date_debut' => '2026-12-03',
            'date_fin_prevue' => '2027-01-20',
            'effectif_initial' => 400,
        ]);

        $fermeA->batiments()->create([
            'code' => 'B2',
            'nom' => 'Poulailler B',
            'capacite' => 100,
        ]);

        $fermeA->intrants()->create([
            'nom' => 'Aliment démarrage',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'quantite_disponible' => 0,
            'seuil_minimum' => 50,
        ]);

        $fermeA->intrants()->create([
            'nom' => 'Vaccin exemple',
            'categorie' => 'vaccin',
            'unite' => 'dose',
            'quantite_disponible' => 0,
            'seuil_minimum' => 100,
        ]);

        User::create([
            'name' => 'Admin Soa',
            'email' => 'admin@soa.test',
            'password' => 'password',
            'role' => 'administrateur',
            'exploitation_id' => $fermeA->id,
        ]);

        User::create([
            'name' => 'Responsable Soa',
            'email' => 'responsable@soa.test',
            'password' => 'password',
            'role' => 'responsable',
            'exploitation_id' => $fermeA->id,
        ]);

        User::create([
            'name' => 'Technicien Soa',
            'email' => 'technicien@soa.test',
            'password' => 'password',
            'role' => 'technicien',
            'exploitation_id' => $fermeA->id,
        ]);

        User::create([
            'name' => 'Responsable Tiana',
            'email' => 'responsable@tiana.test',
            'password' => 'password',
            'role' => 'responsable',
            'exploitation_id' => $fermeB->id,
        ]);
    }
}
