<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVaccinationRequest;
use App\Http\Resources\VaccinationResource;
use App\Models\Lot;
use App\Services\VaccinationService;
use Illuminate\Support\Facades\Gate;

class VaccinationController extends Controller
{
    public function index(Lot $lot)
    {
        Gate::authorize('view', $lot);

        $vaccinations = $lot->vaccinations()
            ->with('intrant')
            ->orderBy('date_limite')
            ->get();

        return VaccinationResource::collection($vaccinations);
    }

    public function store(StoreVaccinationRequest $request, Lot $lot, VaccinationService $service)
    {
        $vaccination = $service->programmer(
            $lot,
            (int) $request->validated('intrant_id'),
            (int) $request->validated('age_prevu_jours'),
        );

        return new VaccinationResource($vaccination->load('intrant'));
    }
}
