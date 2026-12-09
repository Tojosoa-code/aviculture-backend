<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LotResource;
use App\Models\Lot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
}
