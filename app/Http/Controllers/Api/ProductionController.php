<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductionRequest;
use App\Http\Resources\ProductionResource;
use App\Models\Lot;
use App\Services\ProductionService;
use Illuminate\Support\Facades\Gate;

class ProductionController extends Controller
{
    public function index(Lot $lot)
    {
        Gate::authorize('view', $lot);

        $productions = $lot->productions()->latest('date')->latest('id')->paginate(10);

        return ProductionResource::collection($productions);
    }

    public function store(StoreProductionRequest $request, Lot $lot, ProductionService $service)
    {
        return new ProductionResource($service->enregistrer($lot, $request->validated()));
    }
}
