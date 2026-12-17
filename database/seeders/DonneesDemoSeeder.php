<?php

namespace Database\Seeders;

use App\Enums\TypeMouvement;
use App\Models\Batiment;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\Lot;
use App\Models\User;
use App\Services\ActiviteService;
use App\Services\DashboardService;
use App\Services\LotService;
use App\Services\ProductionService;
use App\Services\StockService;
use App\Services\VaccinationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Jeu de données de démonstration réaliste : une ferme avec 4 mois d'historique.
 *
 *   php artisan db:seed --class=DonneesDemoSeeder
 *
 * Tout passe par les services (mêmes règles que l'application) et le temps est « rejoué » :
 * chaque opération est exécutée à sa vraie date, dans l'ordre. Le registre signé des
 * vaccinations se construit donc dans le bon ordre.
 *
 * Ce seeder n'est PAS appelé par DatabaseSeeder : les tests ne le voient jamais.
 */
class DonneesDemoSeeder extends Seeder
{
    /** @var array<int, array{0: Carbon, 1: int, 2: callable}> */
    private array $evenements = [];

    private Carbon $aujourdhui;

    private StockService $stock;

    public function run(
        StockService $stock,
        VaccinationService $vaccinations,
        ActiviteService $activites,
        ProductionService $productions,
        LotService $lots,
        DashboardService $dashboard,
    ): void {
        if (Exploitation::where('nom', 'Ferme Mirana')->exists()) {
            $this->command?->warn('Ferme Mirana existe déjà : rien à faire.');

            return;
        }

        $this->stock = $stock;
        $this->aujourdhui = now()->startOfDay();

        /* ---------- Ferme, bâtiments, équipe ---------- */

        $ferme = Exploitation::create([
            'nom' => 'Ferme Mirana', 'localisation' => 'Ambositra', 'capacite' => 4000,
        ]);

        $b1 = $ferme->batiments()->create(['code' => 'B1', 'nom' => 'Poulailler Nord', 'capacite' => 800]);
        $b2 = $ferme->batiments()->create(['code' => 'B2', 'nom' => 'Poulailler Sud', 'capacite' => 600]);
        $b3 = $ferme->batiments()->create(['code' => 'B3', 'nom' => 'Pondoir', 'capacite' => 500]);
        $ferme->batiments()->create(['code' => 'B4', 'nom' => 'Poulailler Est', 'capacite' => 400, 'etat' => 'hors_service']);

        $equipe = [
            ['Mirana Admin', 'admin@mirana.test', 'administrateur'],
            ['Hery Responsable', 'responsable@mirana.test', 'responsable'],
            ['Tahina Technicien', 'technicien@mirana.test', 'technicien'],
            ['Fanja Technicienne', 'technicien2@mirana.test', 'technicien'],
        ];
        foreach ($equipe as [$nom, $email, $role]) {
            User::create([
                'name' => $nom, 'email' => $email, 'password' => 'password',
                'role' => $role, 'exploitation_id' => $ferme->id,
            ]);
        }
        $tahina = User::where('email', 'technicien@mirana.test')->firstOrFail();
        $fanja = User::where('email', 'technicien2@mirana.test')->firstOrFail();

        /* ---------- Intrants ---------- */

        $nouvelIntrant = fn (string $nom, string $categorie, string $unite, int $seuil): Intrant => $ferme->intrants()->create([
            'nom' => $nom, 'categorie' => $categorie, 'unite' => $unite, 'seuil_minimum' => $seuil,
        ]);

        $alimentDemarrage = $nouvelIntrant('Aliment démarrage', 'aliment', 'kg', 150);
        $alimentCroissance = $nouvelIntrant('Aliment croissance', 'aliment', 'kg', 300);
        $alimentPonte = $nouvelIntrant('Aliment ponte', 'aliment', 'kg', 300);
        $newcastle = $nouvelIntrant('Vaccin Newcastle', 'vaccin', 'dose', 300);
        $gumboro = $nouvelIntrant('Vaccin Gumboro', 'vaccin', 'dose', 300);
        $bronchite = $nouvelIntrant('Vaccin Bronchite infectieuse', 'vaccin', 'dose', 300);
        $desinfectant = $nouvelIntrant('Désinfectant', 'hygiene', 'litre', 10);

        $this->planifier(-125, fn () => $this->entrer($alimentDemarrage, 1500, TypeMouvement::StockInitial));
        $this->planifier(-125, fn () => $this->entrer($alimentCroissance, 5000, TypeMouvement::StockInitial));
        $this->planifier(-125, fn () => $this->entrer($alimentPonte, 4000, TypeMouvement::StockInitial));
        $this->planifier(-125, fn () => $this->entrer($newcastle, 3000, TypeMouvement::StockInitial));
        $this->planifier(-125, fn () => $this->entrer($gumboro, 3000, TypeMouvement::StockInitial));
        $this->planifier(-125, fn () => $this->entrer($bronchite, 3000, TypeMouvement::StockInitial));
        $this->planifier(-125, fn () => $this->entrer($desinfectant, 60, TypeMouvement::StockInitial));
        $this->planifier(-50, fn () => $this->entrer($alimentCroissance, 3000, TypeMouvement::Entree));
        $this->planifier(-40, fn () => $this->entrer($alimentPonte, 2500, TypeMouvement::Entree));

        /* ---------- Lots ---------- */

        // Lot terminé : créé directement (le service ne crée que des lots « en cours »).
        $lotTermine = $b1->lots()->create([
            'nom' => 'Lot Chair Septembre',
            'date_debut' => $this->jour(-110)->toDateString(),
            'date_fin_prevue' => $this->jour(-60)->toDateString(),
            'effectif_initial' => 760,
            'type_production' => 'chair',
            'statut' => 'termine',
        ]);

        $lotChair = $lots->creer($this->donneesLot($b1, 'Lot Chair Novembre', -26, 24, 750, 'chair'));
        $lotPonte = $lots->creer($this->donneesLot($b3, 'Lot Ponte Août', -120, 245, 450, 'ponte'));
        $lotRecent = $lots->creer($this->donneesLot($b2, 'Lot Chair Décembre', -5, 45, 500, 'chair'));

        /* ---------- Vaccinations ---------- */
        // [vaccin, âge en jours, doses, réalisée ?, jours de retard à la réalisation]

        $this->vacciner($vaccinations, $lotTermine, -110, $tahina, [
            [$bronchite, 1, 760, true, 0], [$newcastle, 7, 760, true, 0],
            [$gumboro, 14, 760, true, 1], [$newcastle, 21, 760, true, 0],
        ]);
        $this->vacciner($vaccinations, $lotChair, -26, $tahina, [
            [$bronchite, 1, 750, true, 0], [$newcastle, 7, 750, true, 0],
            [$gumboro, 14, 750, true, 2],            // faite en retard
            [$newcastle, 21, 750, false, 0],         // EN RETARD : jamais faite
            [$gumboro, 28, 750, false, 0],           // à venir
        ]);
        $this->vacciner($vaccinations, $lotPonte, -120, $fanja, [
            [$bronchite, 1, 450, true, 0], [$newcastle, 7, 450, true, 0],
            [$gumboro, 14, 450, true, 0], [$newcastle, 28, 450, true, 0],
            [$newcastle, 90, 450, true, 2], [$bronchite, 126, 450, false, 0],
        ]);
        $this->vacciner($vaccinations, $lotRecent, -5, $fanja, [
            [$bronchite, 1, 500, true, 0], [$newcastle, 7, 500, false, 0], [$gumboro, 14, 500, false, 0],
        ]);

        /* ---------- Activités quotidiennes ---------- */

        $nourrir = function (Lot $lot, User $qui, Intrant $aliment, int $effectif, int $debutLot, int $age, int $jours, string $texte) use ($activites): void {
            $quantite = $this->ration($effectif, $age, $jours);
            $this->planifier($debutLot + $age + $jours - 1, function () use ($activites, $lot, $qui, $aliment, $quantite, $texte) {
                $this->approvisionner($aliment, $quantite);
                $activites->enregistrer($lot, $qui, [
                    'type' => 'alimentation', 'description' => $texte,
                    'intrant_id' => $aliment->id, 'quantite' => $quantite,
                ]);
            });
        };

        // Lot terminé : une saisie par semaine (7 semaines).
        for ($semaine = 0; $semaine < 7; $semaine++) {
            $aliment = $semaine < 2 ? $alimentDemarrage : $alimentCroissance;
            $nourrir($lotTermine, $tahina, $aliment, 760, -110, 7 * $semaine, 7, 'Distribution de la semaine ' . ($semaine + 1));
        }

        // Lot en cours (26 jours) : une saisie par jour.
        for ($age = 0; $age < 26; $age++) {
            $aliment = $age < 14 ? $alimentDemarrage : $alimentCroissance;
            $nourrir($lotChair, $age % 2 === 0 ? $tahina : $fanja, $aliment, 750, -26, $age, 1, 'Distribution du jour ' . ($age + 1));
        }

        // Lot récent (5 jours) : une saisie par jour.
        for ($age = 0; $age < 5; $age++) {
            $nourrir($lotRecent, $fanja, $alimentDemarrage, 500, -5, $age, 1, 'Distribution du jour ' . ($age + 1));
        }

        // Lot de ponte : une saisie par semaine sur les 8 dernières semaines.
        for ($semaine = 8; $semaine >= 1; $semaine--) {
            $quantite = 362.0;
            $this->planifier(-7 * $semaine, function () use ($activites, $lotPonte, $fanja, $alimentPonte, $quantite) {
                $this->approvisionner($alimentPonte, $quantite);
                $activites->enregistrer($lotPonte, $fanja, [
                    'type' => 'alimentation', 'description' => 'Distribution hebdomadaire',
                    'intrant_id' => $alimentPonte->id, 'quantite' => $quantite,
                ]);
            });
        }

        // Pesées, nettoyages, soins, entretien.
        $simple = function (int $decalage, Lot $lot, User $qui, string $type, string $description, float $cout = 0, ?Intrant $intrant = null, float $quantite = 0) use ($activites): void {
            $this->planifier($decalage, function () use ($activites, $lot, $qui, $type, $description, $cout, $intrant, $quantite) {
                $donnees = ['type' => $type, 'description' => $description, 'cout' => $cout];
                if ($intrant) {
                    $this->approvisionner($intrant, $quantite);
                    $donnees += ['intrant_id' => $intrant->id, 'quantite' => $quantite];
                }
                $activites->enregistrer($lot, $qui, $donnees);
            });
        };

        foreach ([-103, -96, -89, -82, -75, -68] as $i => $jourPesee) {
            $simple($jourPesee, $lotTermine, $tahina, 'pesee', 'Pesée de 30 sujets : moyenne ' . number_format(0.2 + 0.32 * ($i + 1), 2, ',', '') . ' kg');
        }
        foreach ([-100, -85, -70] as $jourNettoyage) {
            $simple($jourNettoyage, $lotTermine, $tahina, 'nettoyage', 'Nettoyage et désinfection du bâtiment', 12000, $desinfectant, 4);
        }
        $simple(-19, $lotChair, $fanja, 'pesee', 'Pesée de 30 sujets : moyenne 0,45 kg');
        $simple(-12, $lotChair, $tahina, 'pesee', 'Pesée de 30 sujets : moyenne 0,92 kg');
        $simple(-5, $lotChair, $fanja, 'pesee', 'Pesée de 30 sujets : moyenne 1,38 kg');
        $simple(-24, $lotChair, $tahina, 'nettoyage', 'Désinfection avant l\'arrivée du lot', 9000, $desinfectant, 4);
        $simple(-9, $lotChair, $tahina, 'soins', 'Vitamines dans l\'eau de boisson', 18000);
        $simple(-3, $lotChair, $fanja, 'entretien', 'Réglage des abreuvoirs', 5000);
        foreach ([-110, -80, -50, -20] as $jourPondoir) {
            $simple($jourPondoir, $lotPonte, $fanja, 'nettoyage', 'Nettoyage des pondoirs', 15000, $desinfectant, 5);
        }
        $simple(-60, $lotPonte, $tahina, 'soins', 'Vermifugation', 22000);
        $simple(-14, $lotPonte, $tahina, 'pesee', 'Pesée de 30 poules : moyenne 1,85 kg');
        $simple(-6, $lotRecent, $fanja, 'nettoyage', 'Désinfection avant l\'arrivée du lot', 8000, $desinfectant, 3);

        /* ---------- Productions ---------- */

        $produire = function (int $decalage, Lot $lot, string $nature, float $quantite, string $unite) use ($productions): void {
            $this->planifier($decalage, fn () => $productions->enregistrer($lot, [
                'date' => now()->toDateString(), 'nature' => $nature, 'quantite' => $quantite, 'unite' => $unite,
            ]));
        };

        $produire(-62, $lotTermine, 'poulets', 712, 'pieces');     // 48 pertes sur 760 : 6,3 %
        $produire(-62, $lotTermine, 'poids_vif', 1424, 'kg');
        $produire(-60, $lotTermine, 'fumier', 900, 'kg');

        for ($i = 0; $i <= 15; $i++) {
            $quantite = 700 + (($i * 37) % 50) - 20;
            $produire(-30 + 2 * $i, $lotPonte, 'oeufs', $quantite, 'pieces');
        }
        $produire(-10, $lotPonte, 'fumier', 350, 'kg');

        /* ---------- Finances ---------- */

        $depense = fn (int $decalage, ?Lot $lot, string $libelle, float $montant, string $categorie) => $ferme->depenses()->create([
            'lot_id' => $lot?->id, 'date' => $this->jour($decalage)->toDateString(),
            'libelle' => $libelle, 'montant' => $montant, 'categorie' => $categorie,
        ]);
        $recette = fn (int $decalage, Lot $lot, string $libelle, float $montant, string $source) => $lot->recettes()->create([
            'date' => $this->jour($decalage)->toDateString(),
            'libelle' => $libelle, 'montant' => $montant, 'source' => $source,
        ]);

        // Lot terminé : rentable.
        $depense(-110, $lotTermine, 'Achat de 760 poussins', 2432000, 'achat');
        $depense(-109, $lotTermine, 'Vaccins du lot', 380000, 'soins');
        $depense(-108, $lotTermine, 'Aliment démarrage', 1850000, 'aliment');
        $depense(-95, $lotTermine, 'Aliment croissance', 4300000, 'aliment');
        $depense(-80, $lotTermine, 'Main-d\'œuvre du lot', 600000, 'main_oeuvre');
        $depense(-70, $lotTermine, 'Électricité et chauffage', 310000, 'energie');
        $depense(-60, $lotTermine, 'Transport des poulets', 150000, 'transport');
        $recette(-62, $lotTermine, 'Vente de 250 poulets (grossiste)', 4500000, 'vente_poulets');
        $recette(-60, $lotTermine, 'Vente de 280 poulets (marché)', 5040000, 'vente_poulets');
        $recette(-58, $lotTermine, 'Vente de 182 poulets (restaurants)', 3276000, 'vente_poulets');
        $recette(-58, $lotTermine, 'Vente du fumier', 120000, 'fumier');

        // Lot en cours : les dépenses ont démarré, pas encore de vente.
        $depense(-26, $lotChair, 'Achat de 750 poussins', 2400000, 'achat');
        $depense(-25, $lotChair, 'Vaccins du lot', 420000, 'soins');
        $depense(-20, $lotChair, 'Aliment démarrage et croissance', 1650000, 'aliment');
        $depense(-10, $lotChair, 'Main-d\'œuvre du lot', 450000, 'main_oeuvre');
        $depense(-8, $lotChair, 'Électricité et chauffage', 220000, 'energie');

        // Lot de ponte : les ventes d'œufs ont commencé.
        $depense(-120, $lotPonte, 'Achat de 450 poulettes', 6750000, 'achat');
        $depense(-120, $lotPonte, 'Aliment ponte', 3900000, 'aliment');
        $depense(-60, $lotPonte, 'Aliment ponte', 2800000, 'aliment');
        for ($semaine = 8; $semaine >= 1; $semaine--) {
            $recette(-7 * $semaine, $lotPonte, 'Vente d\'œufs de la semaine', 940000 + (($semaine * 41000) % 120000), 'vente_oeufs');
        }

        // Lot récent.
        $depense(-5, $lotRecent, 'Achat de 500 poussins', 1600000, 'achat');
        $depense(-4, $lotRecent, 'Vaccin bronchite', 150000, 'soins');

        // Dépenses générales de la ferme.
        $depense(-45, null, 'Réparation de la toiture du pondoir', 320000, 'entretien');
        $depense(-60, null, 'Salaire des techniciens', 700000, 'main_oeuvre');
        $depense(-30, null, 'Salaire des techniciens', 700000, 'main_oeuvre');
        $depense(-1, null, 'Salaire des techniciens', 700000, 'main_oeuvre');
        $depense(-30, null, 'Électricité de la ferme', 180000, 'energie');
        $depense(-15, null, 'Transport des intrants', 90000, 'transport');

        /* ---------- Rejouer le temps ---------- */

        // Dernier événement : une fuite de désinfectant fait passer le stock sous son seuil.
        $this->planifier(-1, function () use ($desinfectant) {
            $disponible = (float) Intrant::whereKey($desinfectant->id)->value('quantite_disponible');
            $cible = $desinfectant->seuil_minimum - 2;
            if ($disponible > $cible) {
                $this->stock->enregistrer($desinfectant, TypeMouvement::Sortie, round($disponible - $cible, 2));
            }
        });

        $this->rejouer();

        $dashboard->invalider($ferme->id);

        $this->command?->info('Ferme Mirana prête : admin@mirana.test / responsable@mirana.test / technicien@mirana.test (mot de passe : password).');
    }

    /* ======================= Outils ======================= */

    private function jour(int $decalage): Carbon
    {
        return $this->aujourdhui->copy()->addDays($decalage);
    }

    /**
     * Ajoute une opération à rejouer « le jour J + décalage ».
     */
    private function planifier(int $decalage, callable $action): void
    {
        $this->evenements[] = [$this->jour($decalage)->setTime(8, 30), count($this->evenements), $action];
    }

    /**
     * Exécute les opérations dans l'ordre chronologique, en faisant croire à l'application
     * que « maintenant » est la date de l'opération.
     */
    private function rejouer(): void
    {
        usort($this->evenements, fn ($a, $b) => [$a[0]->getTimestamp(), $a[1]] <=> [$b[0]->getTimestamp(), $b[1]]);

        // On remet l'horloge comme on l'a trouvée (utile si un test l'a déjà figée).
        $horlogeInitiale = Carbon::hasTestNow() ? Carbon::getTestNow() : null;

        try {
            foreach ($this->evenements as [$quand, , $action]) {
                Carbon::setTestNow($quand);
                $action();
            }
        } finally {
            Carbon::setTestNow($horlogeInitiale);
        }
    }

    private function entrer(Intrant $intrant, float $quantite, TypeMouvement $type): void
    {
        $this->stock->enregistrer($intrant, $type, $quantite);
    }

    /**
     * Ajoute une entrée de stock si la quantité nécessaire n'est pas disponible :
     * le seeder ne doit jamais échouer à cause d'un stock insuffisant.
     */
    private function approvisionner(Intrant $intrant, float $besoin): void
    {
        $disponible = (float) Intrant::whereKey($intrant->id)->value('quantite_disponible');

        if ($disponible < $besoin) {
            $this->stock->enregistrer($intrant, TypeMouvement::Entree, ceil($besoin - $disponible) + 100);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesLot(Batiment $batiment, string $nom, int $debut, int $fin, int $effectif, string $type): array
    {
        return [
            'batiment_id' => $batiment->id,
            'nom' => $nom,
            'date_debut' => $this->jour($debut)->toDateString(),
            'date_fin_prevue' => $this->jour($fin)->toDateString(),
            'effectif_initial' => $effectif,
            'type_production' => $type,
        ];
    }

    /**
     * Ration d'aliment (kg) d'un lot pour $jours jours à partir de l'âge $age.
     * Un poulet de chair mange 20 g le premier jour, puis un peu plus chaque jour.
     */
    private function ration(int $effectif, int $age, int $jours): float
    {
        $total = 0.0;
        for ($j = 0; $j < $jours; $j++) {
            $total += 0.02 + 0.0038 * ($age + $j);
        }

        return round($effectif * $total, 1);
    }

    /**
     * Programme les vaccinations d'un lot et réalise celles qui doivent l'être.
     *
     * $debutLot est le décalage (en jours, négatif) du jour d'arrivée du lot par rapport à aujourd'hui.
     *
     * @param  array<int, array{0: Intrant, 1: int, 2: int, 3: bool, 4: int}>  $plan
     */
    private function vacciner(VaccinationService $service, Lot $lot, int $debutLot, User $operateur, array $plan): void
    {
        foreach ($plan as [$vaccin, $age, $doses, $realisee, $retard]) {
            $vaccination = $service->programmer($lot, $vaccin->id, $age);
            $decalage = $debutLot + $age + $retard;

            if (! $realisee || $decalage > 0) {
                continue;
            }

            $this->planifier($decalage, function () use ($service, $vaccination, $operateur, $vaccin, $doses) {
                $this->approvisionner($vaccin, $doses);
                $service->realiser($vaccination, $operateur, $doses);
            });
        }
    }
}
