<?php

namespace App\Http\Requests;

use App\Models\Batiment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gerer-finances');
    }

    public function rules(): array
    {
        $batimentsDeLaFerme = Batiment::where('exploitation_id', $this->user()->exploitation_id)->select('id');

        return [
            'lot_id' => [
                'nullable',
                Rule::exists('lots', 'id')->where(fn ($q) => $q->whereIn('batiment_id', $batimentsDeLaFerme)),
            ],
            'date' => ['required', 'date'],
            'libelle' => ['required', 'string', 'max:255'],
            'montant' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'categorie' => ['required', Rule::in([
                'achat', 'aliment', 'soins', 'main_oeuvre', 'energie', 'entretien', 'transport', 'autre',
            ])],
        ];
    }
}
