<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IntrantResource;
use App\Models\Intrant;
use App\Services\IntrantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class IntrantController extends Controller
{
    public function index(Request $request)
    {
        $intrants = $request->user()->exploitation->intrants()->orderBy('nom')->get();
        return IntrantResource::collection($intrants);
    }

    public function update(Request $request, Intrant $intrant, IntrantService $service)
    {
        Gate::authorize('update', $intrant);
        $data = $request->validate(['actif' => ['required', 'boolean']]);
        return new IntrantResource($service->changerEtat($intrant, $request->user(), (bool) $data['actif']));
    }

    public function destroy(Request $request, Intrant $intrant, IntrantService $service)
    {
        Gate::authorize('delete', $intrant);
        $service->supprimer($intrant, $request->user());
        return response()->json(['message' => 'Intrant supprimé.']);
    }
}
