<?php

namespace App\Services;

use App\Models\Exploitation;
use App\Models\User;
use App\Models\Vaccination;
use RuntimeException;

/**
 * Registre inviolable des vaccinations réalisées.
 *
 * Chaque vaccination réalisée devient un maillon d'une chaîne propre à la ferme :
 *  - l'EMPREINTE (SHA-256) résume le contenu du maillon ET l'empreinte du maillon précédent ;
 *  - la SIGNATURE (HMAC-SHA256) est l'empreinte signée avec une clé secrète qui n'est pas en base.
 *
 * Modifier ou supprimer un maillon casse la chaîne ; recalculer les empreintes ne suffit pas
 * pour tromper la vérification, car il faudrait aussi refaire les signatures, donc connaître la clé.
 */
class RegistreService
{
    /** Empreinte « précédente » du tout premier maillon. */
    public const GENESE = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * À appeler DANS la transaction de réalisation d'une vaccination.
     */
    public function sceller(Vaccination $vaccination, User $user, float $quantite): Vaccination
    {
        $exploitationId = $vaccination->lot->batiment->exploitation_id;

        // Un seul scellement à la fois par ferme : sinon deux maillons pourraient prendre le même rang.
        Exploitation::whereKey($exploitationId)->lockForUpdate()->firstOrFail();

        $dernier = Vaccination::where('exploitation_id', $exploitationId)
            ->whereNotNull('rang')
            ->orderByDesc('rang')
            ->first();

        $vaccination->forceFill([
            'exploitation_id' => $exploitationId,
            'realisee_par' => $user->id,
            'quantite_utilisee' => round($quantite, 2),
            'rang' => ($dernier ? (int) $dernier->rang : 0) + 1,
            'empreinte_precedente' => $dernier ? $dernier->empreinte : self::GENESE,
        ]);

        $vaccination->empreinte = $this->empreinte($vaccination);
        $vaccination->signature = $this->signature($vaccination->empreinte);
        $vaccination->save();

        return $vaccination;
    }

    /**
     * Texte exact qui est résumé par l'empreinte. Le format est versionné (« v1 »).
     */
    public function charge(Vaccination $v): string
    {
        return implode('|', [
            'v1',
            (int) $v->id,
            (int) $v->lot_id,
            (int) $v->intrant_id,
            (int) $v->activite_id,
            (int) $v->age_prevu_jours,
            $v->date_limite?->toDateString(),
            $v->date_realisee?->toDateString(),
            number_format((float) $v->quantite_utilisee, 2, '.', ''),
            (int) $v->realisee_par,
            (int) $v->exploitation_id,
            (int) $v->rang,
            (string) $v->empreinte_precedente,
        ]);
    }

    public function empreinte(Vaccination $v): string
    {
        return hash('sha256', $this->charge($v));
    }

    public function signature(string $empreinte): string
    {
        return hash_hmac('sha256', $empreinte, $this->cle());
    }

    /**
     * Relit toute la chaîne d'une ferme et liste les anomalies.
     *
     * @return array{valide: bool, total: int, derniere_empreinte: ?string, anomalies: array<int, array<string, mixed>>}
     */
    public function verifier(int $exploitationId): array
    {
        $anomalies = [];
        $total = 0;
        $rangAttendu = 1;
        $empreintePrecedente = self::GENESE;
        $derniere = null;

        $maillons = Vaccination::where('exploitation_id', $exploitationId)
            ->whereNotNull('rang')
            ->orderBy('rang')
            ->cursor();

        foreach ($maillons as $v) {
            $total++;
            $rang = (int) $v->rang;

            if ($rang !== $rangAttendu) {
                $anomalies[] = $this->anomalie($v, 'rang_manquant', "Rang attendu {$rangAttendu}, trouvé {$rang} : un maillon a disparu.");
            }

            if (! hash_equals($empreintePrecedente, (string) $v->empreinte_precedente)) {
                $anomalies[] = $this->anomalie($v, 'chainage_rompu', 'Le lien avec le maillon précédent est rompu.');
            }

            if (! hash_equals($this->empreinte($v), (string) $v->empreinte)) {
                $anomalies[] = $this->anomalie($v, 'contenu_modifie', 'Le contenu ne correspond plus à son empreinte.');
            } elseif (! hash_equals($this->signature((string) $v->empreinte), (string) $v->signature)) {
                $anomalies[] = $this->anomalie($v, 'signature_invalide', 'La signature est invalide : empreinte refaite sans la clé.');
            }

            $empreintePrecedente = (string) $v->empreinte;
            $rangAttendu = $rang + 1;
            $derniere = (string) $v->empreinte;
        }

        // Une vaccination marquée « faite » mais absente de la chaîne a contourné le registre.
        $horsRegistre = Vaccination::whereNotNull('date_realisee')
            ->whereNull('rang')
            ->whereHas('lot.batiment', fn ($q) => $q->where('exploitation_id', $exploitationId))
            ->get();

        foreach ($horsRegistre as $v) {
            $anomalies[] = $this->anomalie($v, 'hors_registre', 'Vaccination réalisée mais absente du registre signé.');
        }

        return [
            'valide' => $anomalies === [],
            'total' => $total,
            'derniere_empreinte' => $derniere,
            'anomalies' => $anomalies,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function anomalie(Vaccination $v, string $type, string $message): array
    {
        return [
            'rang' => $v->rang !== null ? (int) $v->rang : null,
            'vaccination_id' => (int) $v->id,
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * Clé de signature : dérivée de APP_KEY, qui ne se trouve jamais dans la base de données.
     */
    private function cle(): string
    {
        $secret = (string) config('app.key');

        if ($secret === '') {
            throw new RuntimeException('APP_KEY est vide : impossible de signer le registre. Lancez « php artisan key:generate ».');
        }

        return hash_hmac('sha256', 'registre-vaccinations', $secret, true);
    }
}
