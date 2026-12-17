<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVaccinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('programmerVaccination', $this->route('lot'))
            && $this->route('lot')->statut === 'en_cours';
    }

    public function rules(): array
    {
        $lot = $this->route('lot');

        return [
            'intrant_id' => [
                'required',
                Rule::exists('intrants', 'id')
                    ->where('exploitation_id', $this->user()->exploitation_id)
                    ->where('categorie', 'vaccin')
                    ->where('actif', true),
            ],
            'age_prevu_jours' => [
                'required',
                'integer',
                'min:0',
                'max:365',
                Rule::unique('vaccinations')
                    ->where('lot_id', $lot->id)
                    ->where('intrant_id', $this->input('intrant_id')),
            ],
        ];
    }
}
