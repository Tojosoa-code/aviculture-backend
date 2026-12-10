<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMouvementStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gererStock', $this->route('intrant'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['stock_initial', 'entree', 'sortie'])],
            'quantite' => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ];
    }
}
