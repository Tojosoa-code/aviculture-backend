<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepenseRequest;
use App\Http\Resources\DepenseResource;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DepenseController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('gerer-finances');

        $filtres = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'categorie' => ['nullable', 'string', 'max:50'],
            'lot_id' => ['nullable', 'integer'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'tri' => ['nullable', Rule::in(['date', 'montant'])],
            'ordre' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $depenses = $request->user()->exploitation->depenses()
            ->when($filtres['q'] ?? null, fn ($q, $v) => $q->where('libelle', 'like', "%{$v}%"))
            ->when($filtres['categorie'] ?? null, fn ($q, $v) => $q->where('categorie', $v))
            ->when($filtres['lot_id'] ?? null, fn ($q, $v) => $q->where('lot_id', $v))
            ->when($filtres['du'] ?? null, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($filtres['au'] ?? null, fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->orderBy($filtres['tri'] ?? 'date', $filtres['ordre'] ?? 'desc')
            ->paginate(10)
            ->withQueryString();

        return DepenseResource::collection($depenses);
    }

    public function annuler(Request $request, \App\Models\Depense $depense, FinanceService $finances)
    {
        Gate::authorize('gerer-finances');
        $data = $request->validate(['motif' => ['required', 'string', 'min:5', 'max:1000']]);
        return new DepenseResource($finances->annulerDepense($depense, $request->user(), $data['motif']));
    }

    public function store(StoreDepenseRequest $request, FinanceService $finances)
    {
        $depense = $finances->enregistrerDepense($request->user(), $request->validated());

        return new DepenseResource($depense);
    }
}
