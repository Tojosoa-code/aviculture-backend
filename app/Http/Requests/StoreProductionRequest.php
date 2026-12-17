<?php

namespace App\Http\Requests;

use App\Services\ProductionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('lot'))
            && $this->route('lot')->statut === 'en_cours';
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'nature' => ['required', Rule::in(array_keys(ProductionService::UNITES))],
            'quantite' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'unite' => ['required', function ($attribute, $value, $fail) {
                $nature = $this->string('nature')->toString();
                $attendues = ProductionService::UNITES[$nature] ?? [];

                if (! in_array($value, $attendues, true)) {
                    $fail('Unité incohérente avec la nature (attendu : ' . implode(' ou ', $attendues) . ').');
                }
            }],
        ];
    }
}
