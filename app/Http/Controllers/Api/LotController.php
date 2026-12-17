<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLotRequest;
use App\Http\Resources\LotResource;
use App\Models\Lot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Services\LotService;

class LotController extends Controller
{
    public function index(Request $request)
    {
        $lots = $request->user()
            ->exploitation
            ->lots()
            ->with('batiment')
            ->latest('date_debut')
            ->paginate(10);

        return LotResource::collection($lots);
    }

    public function show(Lot $lot)
    {
        Gate::authorize('view', $lot);

        return new LotResource($lot->load('batiment'));
    }

    public function cloturer(Request $request, Lot $lot, LotService $service)
    {
        Gate::authorize('cloturer', $lot);
        return new LotResource($service->cloturer($lot->load('batiment'))->load('batiment'));
    }

    public function store(StoreLotRequest $request, LotService $service)
    {
        $lot = $service->creer($request->validated());

        return new LotResource($lot->load('batiment'));
    }
}
