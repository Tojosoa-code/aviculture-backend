<?php

namespace Database\Seeders;

use App\Enums\TypeMouvement;
use App\Models\Exploitation;
use App\Models\User;
use App\Services\StockService;
use App\Services\VaccinationService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(StockService $stock, VaccinationService $vaccinations): void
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
        $fermeA->batiments()->create([
            'code' => 'B2',
            'nom' => 'Poulailler B',
            'capacite' => 100,
        ]);

        $lotSoa = $batimentA->lots()->create([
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
        $technicien = User::create([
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

        $aliment = $fermeA->intrants()->create([
            'nom' => 'Aliment démarrage',
            'categorie' => 'aliment',
            'unite' => 'kg',
            'seuil_minimum' => 50,
        ]);
        $vaccin = $fermeA->intrants()->create([
            'nom' => 'Vaccin exemple',
            'categorie' => 'vaccin',
            'unite' => 'dose',
            'seuil_minimum' => 100,
        ]);

        $stock->enregistrer($aliment, TypeMouvement::StockInitial, 300);
        $stock->enregistrer($vaccin, TypeMouvement::StockInitial, 220);

        $vaccinations->programmer($lotSoa, $vaccin->id, 3);
        $vaccinationFaite = $vaccinations->programmer($lotSoa, $vaccin->id, 14);
        $vaccinations->programmer($lotSoa, $vaccin->id, 30);

        $vaccinations->realiser($vaccinationFaite, $technicien, 20);

        $fermeA->depenses()->create([
            'lot_id' => $lotSoa->id,
            'date' => '2026-12-01',
            'libelle' => 'Achat de poussins',
            'montant' => 750000,
            'categorie' => 'achat',
        ]);
        $fermeA->depenses()->create([
            'date' => '2026-12-05',
            'libelle' => 'Réparation de la toiture',
            'montant' => 120000,
            'categorie' => 'entretien',
        ]);
        $lotSoa->recettes()->create([
            'date' => '2026-12-08',
            'libelle' => 'Vente de fumier',
            'montant' => 50000,
            'source' => 'autre',
        ]);
    }
}
