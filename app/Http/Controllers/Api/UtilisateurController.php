<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUtilisateurRequest;
use App\Http\Requests\UpdateUtilisateurRequest;
use App\Http\Resources\UtilisateurResource;
use App\Models\User;
use App\Services\UtilisateurService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UtilisateurController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $utilisateurs = $request->user()->exploitation->users()->orderBy('name')->get();

        return UtilisateurResource::collection($utilisateurs);
    }

    public function store(StoreUtilisateurRequest $request, UtilisateurService $service)
    {
        return new UtilisateurResource($service->creer($request->user(), $request->validated()));
    }

    public function update(UpdateUtilisateurRequest $request, User $user, UtilisateurService $service)
    {
        return new UtilisateurResource($service->modifier($user, $request->validated()));
    }
}
