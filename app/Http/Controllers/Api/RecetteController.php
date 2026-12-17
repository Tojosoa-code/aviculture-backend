<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecetteRequest;
use App\Http\Resources\RecetteResource;
use App\Models\Recette;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RecetteController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('gerer-finances');

        $exploitationId = $request->user()->exploitation_id;

        $recettes = Recette::whereHas('lot.batiment', fn ($q) => $q->where('exploitation_id', $exploitationId))
            ->when($request->integer('lot_id'), fn ($q, $v) => $q->where('lot_id', $v))
            ->latest('date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return RecetteResource::collection($recettes);
    }

    public function annuler(Request $request, Recette $recette, FinanceService $finances)
    {
        Gate::authorize('gerer-finances');
        $data = $request->validate(['motif' => ['required', 'string', 'min:5', 'max:1000']]);
        return new RecetteResource($finances->annulerRecette($recette, $request->user(), $data['motif']));
    }

    public function store(StoreRecetteRequest $request, FinanceService $finances)
    {
        $recette = $finances->enregistrerRecette($request->user(), $request->validated());

        return new RecetteResource($recette);
    }
}
