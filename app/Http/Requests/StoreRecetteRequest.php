<?php

namespace App\Http\Requests;

use App\Models\Batiment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecetteRequest extends FormRequest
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
                'required',
                Rule::exists('lots', 'id')->where(fn ($q) => $q->whereIn('batiment_id', $batimentsDeLaFerme)),
            ],
            'date' => ['required', 'date'],
            'libelle' => ['required', 'string', 'max:255'],
            'montant' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'source' => ['required', Rule::in(['vente_poulets', 'vente_oeufs', 'fumier', 'autre'])],
        ];
    }
}
