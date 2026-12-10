<?php

namespace App\Http\Controllers\Api;

use App\Enums\TypeMouvement;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMouvementStockRequest;
use App\Http\Resources\MouvementStockResource;
use App\Models\Intrant;
use App\Services\StockService;

class MouvementStockController extends Controller
{
    public function store(StoreMouvementStockRequest $request, Intrant $intrant, StockService $stock)
    {
        $mouvement = $stock->enregistrer(
            $intrant,
            TypeMouvement::from($request->validated('type')),
            (float) $request->validated('quantite'),
        );

        return new MouvementStockResource($mouvement);
    }
}
