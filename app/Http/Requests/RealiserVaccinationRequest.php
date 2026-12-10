<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RealiserVaccinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('realiser', $this->route('vaccination'));
    }

    public function rules(): array
    {
        return [
            'quantite' => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ];
    }
}
