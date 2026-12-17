<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Services\RegistreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistreVaccinationController extends Controller
{
    /**
     * Liste des maillons de la chaîne, du plus récent au plus ancien.
     */
    public function index(Request $request): JsonResponse
    {
        $this->autoriser($request);

        $page = DB::table('vaccinations as v')
            ->join('lots as l', 'l.id', '=', 'v.lot_id')
            ->join('intrants as i', 'i.id', '=', 'v.intrant_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.realisee_par')
            ->where('v.exploitation_id', $request->user()->exploitation_id)
            ->whereNotNull('v.rang')
            ->orderByDesc('v.rang')
            ->select(
                'v.rang',
                'v.id as vaccination_id',
                'l.nom as lot',
                'i.nom as vaccin',
                'v.date_realisee',
                'v.quantite_utilisee',
                'u.name as realisee_par',
                'v.empreinte_precedente',
                'v.empreinte',
                'v.signature',
            )
            ->paginate(15);

        $lignes = collect($page->items())->map(fn ($m) => [
            'rang' => (int) $m->rang,
            'vaccination_id' => (int) $m->vaccination_id,
            'lot' => $m->lot,
            'vaccin' => $m->vaccin,
            'date_realisee' => $m->date_realisee,
            'quantite' => (float) $m->quantite_utilisee,
            'realisee_par' => $m->realisee_par,
            'empreinte_precedente' => $m->empreinte_precedente,
            'empreinte' => $m->empreinte,
            'signature' => $m->signature,
        ])->values();

        return response()->json([
            'data' => $lignes,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'per_page' => $page->perPage(),
            ],
        ]);
    }

    /**
     * Relit toute la chaîne et dit si elle est intacte.
     */
    public function verification(Request $request, RegistreService $registre): JsonResponse
    {
        $this->autoriser($request);

        return response()->json($registre->verifier($request->user()->exploitation_id));
    }

    private function autoriser(Request $request): void
    {
        abort_unless(
            $request->user()->hasRole(Role::Administrateur, Role::Responsable),
            403,
            'Le registre est réservé aux administrateurs et aux responsables.',
        );
    }
}
