<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActiviteRequest;
use App\Http\Resources\ActiviteResource;
use App\Models\Lot;
use App\Services\ActiviteService;
use Illuminate\Support\Facades\Gate;

class ActiviteController extends Controller
{
    public function index(Lot $lot)
    {
        Gate::authorize('view', $lot);

        $activites = $lot->activites()
            ->with('user:id,name')
            ->latest('date')
            ->latest('id')
            ->paginate(10);

        return ActiviteResource::collection($activites);
    }

    public function store(StoreActiviteRequest $request, Lot $lot, ActiviteService $service)
    {
        $activite = $service->enregistrer($lot, $request->user(), $request->validated());

        return new ActiviteResource($activite->load('user:id,name'));
    }
}
