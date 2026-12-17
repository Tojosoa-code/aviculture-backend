<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBatimentRequest;
use App\Http\Requests\UpdateBatimentRequest;
use App\Http\Resources\BatimentResource;
use App\Models\Batiment;
use App\Services\BatimentService;
use Illuminate\Http\Request;

class BatimentController extends Controller
{
    public function index(Request $request)
    {
        $batiments = $request->user()->exploitation->batiments()
            ->with(['lots' => fn ($q) => $q->where('statut', 'en_cours')])
            ->orderBy('code')
            ->get();

        return BatimentResource::collection($batiments);
    }

    public function store(StoreBatimentRequest $request, BatimentService $service)
    {
        return new BatimentResource($service->creer($request->user(), $request->validated()));
    }

    public function destroy(Batiment $batiment, BatimentService $service)
    {
        \Illuminate\Support\Facades\Gate::authorize('delete', $batiment);
        $service->supprimer($batiment);
        return response()->json(['message' => 'Bâtiment supprimé.']);
    }

    public function update(UpdateBatimentRequest $request, Batiment $batiment, BatimentService $service)
    {
        return new BatimentResource($service->modifier($batiment, $request->validated()));
    }
}
