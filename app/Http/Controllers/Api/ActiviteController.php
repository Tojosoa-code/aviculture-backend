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

    public function annuler(\Illuminate\Http\Request $request, \App\Models\Activite $activite, ActiviteService $service)
    {
        \Illuminate\Support\Facades\Gate::authorize('gerer-lots');
        abort_unless($activite->lot->batiment->exploitation_id === $request->user()->exploitation_id, 404);
        $data = $request->validate(['motif' => ['required', 'string', 'min:5', 'max:1000']]);
        return new ActiviteResource($service->annuler($activite, $request->user(), $data['motif'])->load('user:id,name'));
    }

    public function store(StoreActiviteRequest $request, Lot $lot, ActiviteService $service)
    {
        $activite = $service->enregistrer($lot, $request->user(), $request->validated());

        return new ActiviteResource($activite->load('user:id,name'));
    }
}
