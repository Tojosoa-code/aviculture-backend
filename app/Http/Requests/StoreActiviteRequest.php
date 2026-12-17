<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActiviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('lot'))
            && $this->route('lot')->statut === 'en_cours';
    }

    public function rules(): array
    {
        $intrantsAutorises = fn ($q) => $q
            ->where('exploitation_id', $this->user()->exploitation_id)
            ->where('categorie', '!=', 'vaccin')
            ->where('actif', true);

        return [
            'type' => ['required', Rule::in(['alimentation', 'nettoyage', 'pesee', 'soins', 'entretien', 'autre'])],
            'date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cout' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'intrant_id' => ['nullable', Rule::exists('intrants', 'id')->where($intrantsAutorises)],
            'quantite' => ['required_with:intrant_id', 'nullable', 'numeric', 'gt:0', 'max:99999999'],
        ];
    }
}
