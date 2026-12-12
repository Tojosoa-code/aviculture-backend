<?php

namespace App\Http\Requests;

use App\Models\Batiment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBatimentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Batiment::class);
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required', 'string', 'max:20',
                Rule::unique('batiments', 'code')
                    ->where('exploitation_id', $this->user()->exploitation_id),
            ],
            'nom' => ['required', 'string', 'max:255'],
            'capacite' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}
