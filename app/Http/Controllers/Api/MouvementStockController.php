<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMouvementStockRequest;
use App\Http\Resources\MouvementStockResource;
use App\Models\Intrant;
use App\Services\StockService;
use Illuminate\Support\Facades\Gate;

class MouvementStockController extends Controller
{
    public function index(Intrant $intrant)
    {
        Gate::authorize('view', $intrant);

        $mouvements = $intrant->mouvementStocks()
            ->with('activite.lot')
            ->latest('date')
            ->latest('id')
            ->paginate(15);

        return MouvementStockResource::collection($mouvements);
    }

    public function store(StoreMouvementStockRequest $request, Intrant $intrant, StockService $stock)
    {
        $mouvement = $stock->enregistrer(
            $intrant,
            \App\Enums\TypeMouvement::from($request->validated('type')),
            (float) $request->validated('quantite'),
        );

        return new MouvementStockResource($mouvement->load('activite.lot'));
    }
}
