<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OperationFinanciereRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()
            && $this->user()->exploitation_id !== null
            && in_array($this->user()->role, ['admin', 'responsable'], true);
    }

    public function rules()
    {
        return [
            'type_operation' => ['required', Rule::in(['depense', 'recette'])],
            'categorie' => ['required', 'string', 'max:60'],
            'libelle' => ['required', 'string', 'max:180'],
            'montant' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'date_operation' => ['required', 'date'],
            'campagne_id' => ['nullable', 'integer', Rule::exists('campagnes', 'id')],
            'reference' => ['nullable', 'string', 'max:100'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
