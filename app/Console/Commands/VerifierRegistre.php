<?php

namespace App\Console\Commands;

use App\Models\Exploitation;
use App\Services\RegistreService;
use Illuminate\Console\Command;

class VerifierRegistre extends Command
{
    protected $signature = 'registre:verifier {exploitation? : Identifiant d\'une ferme (toutes par défaut)}';

    protected $description = 'Vérifie l\'intégrité du registre signé des vaccinations';

    public function handle(RegistreService $registre): int
    {
        $fermes = Exploitation::query()
            ->when($this->argument('exploitation'), fn ($q, $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get();

        if ($fermes->isEmpty()) {
            $this->warn('Aucune exploitation trouvée.');

            return self::SUCCESS;
        }

        $toutEstValide = true;

        foreach ($fermes as $ferme) {
            $resultat = $registre->verifier($ferme->id);

            if ($resultat['valide']) {
                $this->info("{$ferme->nom} : chaîne intacte ({$resultat['total']} maillon(s)).");

                continue;
            }

            $toutEstValide = false;
            $this->error("{$ferme->nom} : chaîne ALTÉRÉE.");

            foreach ($resultat['anomalies'] as $anomalie) {
                $this->line("  - rang {$anomalie['rang']} (vaccination {$anomalie['vaccination_id']}) : {$anomalie['message']}");
            }
        }

        return $toutEstValide ? self::SUCCESS : self::FAILURE;
    }
}
