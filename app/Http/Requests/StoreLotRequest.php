<?php

namespace App\Http\Requests;

use App\Models\Lot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Lot::class);
    }

    public function rules(): array
    {
        return [
            'batiment_id' => [
                'required',
                Rule::exists('batiments', 'id')
                    ->where('exploitation_id', $this->user()->exploitation_id),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'date_debut' => ['required', 'date'],
            'date_fin_prevue' => ['required', 'date', 'after:date_debut'],
            'effectif_initial' => ['required', 'integer', 'min:1'],
            'type_production' => ['required', Rule::in(['chair', 'ponte'])],
        ];
    }
}
